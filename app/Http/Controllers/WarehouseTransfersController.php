<?php

namespace App\Http\Controllers;

use App\Http\Transformers\WarehouseTransferInventoryTransformer;
use App\Models\Accessory;
use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\CompanyableChildScope;
use App\Models\CompanyableScope;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\CustomField;
use App\Models\License;
use App\Models\LicenseSeat;
use App\Models\Location;
use App\Models\WarehouseTransfer;
use App\Models\WarehouseTransferItem;
use App\Notifications\AccountUpdate;
use App\Notifications\WarehouseTransferRequested;
use App\Policies\WarehouseTransferPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WarehouseTransfersController extends Controller
{
    public function index(): View
    {
        $this->authorize('warehouse_transfers.view');
        $user = auth()->user();
        $canViewAll = $user->can('warehouse_transfers.view_all');
        $warehouseIds = app(WarehouseTransferPolicy::class)->warehouseIds($user);
        $incoming = WarehouseTransfer::with(['sourceLocation', 'destinationLocation', 'requester', 'approver'])
            ->when(! $canViewAll, fn ($query) => $query->whereIn('destination_location_id', $warehouseIds))
            ->latest()->get();
        $outgoing = WarehouseTransfer::with(['sourceLocation', 'destinationLocation', 'requester', 'approver'])
            ->when(! $canViewAll, fn ($query) => $query->whereIn('source_location_id', $warehouseIds))
            ->latest()->get();

        return view('warehouse-transfers.index', compact('incoming', 'outgoing'));
    }

    public function create(): View
    {
        $this->authorize('warehouse_transfers.create');
        $user = auth()->user();
        $sourceWarehouses = Location::withoutGlobalScope(new CompanyableScope)
            ->where('is_warehouse', true)
            ->when(! $user->hasAccess('admin'), fn ($query) => $query->whereIn('id', app(WarehouseTransferPolicy::class)->warehouseIds($user)))
            ->orderBy('name')
            ->get()->filter(fn (Location $warehouse): bool => $user->can('warehouse_transfers.create', $warehouse));
        $warehouses = Location::withoutGlobalScope(new CompanyableScope)
            ->where('is_warehouse', true)
            ->orderBy('name')
            ->get();
        $selectedItems = [];
        $source = $sourceWarehouses->firstWhere('id', old('source_location_id'));
        if ($source) {
            foreach ($this->inventoryTypes() as $type => $definition) {
                $oldItems = (array) old($definition['field'], []);
                $ids = $type === 'assets' ? array_values($oldItems) : array_keys(array_filter($oldItems, fn ($quantity) => is_numeric($quantity) && $quantity > 0));
                if ($ids === []) {
                    continue;
                }
                foreach ($this->inventoryQuery($source, $type)->whereKey($ids)->get() as $item) {
                    $row = (new WarehouseTransferInventoryTransformer)->transformItem($item, $type);
                    $row['quantity'] = $type === 'assets' ? 1 : (int) $oldItems[$item->id];
                    $selectedItems[] = $row;
                }
            }
        }

        return view('warehouse-transfers.create', compact('sourceWarehouses', 'warehouses', 'selectedItems'));
    }

    public function inventory(Request $request): JsonResponse
    {
        $this->authorize('warehouse_transfers.create');
        $data = $request->validate([
            'source_location_id' => ['required', 'integer'],
            'type' => ['required', Rule::in(array_keys($this->inventoryTypes()))],
            'q' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $source = Location::withoutGlobalScope(new CompanyableScope)->findOrFail($data['source_location_id']);
        $this->authorize('warehouse_transfers.create', $source);
        abort_unless($source->is_warehouse, 422, trans('general.warehouse_transfer_location_must_be_warehouse'));
        $type = $data['type'];
        $query = $this->inventoryQuery($source, $type);
        $search = trim($data['q'] ?? '');
        if ($search !== '') {
            $locatorFields = $type === 'assets'
                ? CustomField::where('field_encrypted', false)->where('name', 'like', '%locator%')->get()
                : collect();
            $query->where(function (Builder $items) use ($type, $search, $locatorFields): void {
                $items->where('name', 'like', '%'.$search.'%');
                if ($type === 'assets') {
                    $items->orWhere('asset_tag', 'like', '%'.$search.'%')
                        ->orWhere('serial', 'like', '%'.$search.'%')
                        ->orWhereHas('model', fn (Builder $models) => $models->where('name', 'like', '%'.$search.'%'));
                    foreach ($locatorFields as $field) {
                        $items->orWhere('assets.'.$field->db_column, 'like', '%'.$search.'%');
                    }
                } elseif ($type !== 'licenses') {
                    $items->orWhere('model_number', 'like', '%'.$search.'%');
                }
            });
        }

        return response()->json((new WarehouseTransferInventoryTransformer)->transform(
            $query->orderBy('name')->orderBy('id')->paginate(50), $type
        ));
    }

    /** @return array<string, array{model: class-string<Model>, field: string}> */
    private function inventoryTypes(): array
    {
        return [
            'assets' => ['model' => Asset::class, 'field' => 'asset_ids'],
            'accessories' => ['model' => Accessory::class, 'field' => 'accessory_quantities'],
            'consumables' => ['model' => Consumable::class, 'field' => 'consumable_quantities'],
            'components' => ['model' => Component::class, 'field' => 'component_quantities'],
            'licenses' => ['model' => License::class, 'field' => 'license_quantities'],
        ];
    }

    private function inventoryQuery(Location $source, string $type): Builder
    {
        $model = $this->inventoryTypes()[$type]['model'];
        $query = $model::withoutGlobalScope(new CompanyableScope);
        $table = $query->getModel()->getTable();
        $locationIds = $this->warehouseLocationIds($source);
        $pendingItems = WarehouseTransferItem::query()
            ->whereHas('transfer', fn (Builder $transfers) => $transfers
                ->where('status', WarehouseTransfer::STATUS_PENDING));

        if ($type === 'licenses') {
            return $query->with('category')->withCount([
                'licenseseats as available_seats_count' => fn (Builder $seats) => $seats
                    ->withoutGlobalScope(new CompanyableChildScope)
                    ->whereNull('assigned_to')->whereNull('asset_id')->where('unreassignable_seat', false)->whereIn('location_id', $locationIds)
                    ->whereNotIn('id', (clone $pendingItems)->where('item_type', LicenseSeat::class)->select('item_id')),
            ])->groupBy('licenses.id')->having('available_seats_count', '>', 0);
        }

        $query->whereIn($table.'.location_id', $locationIds);
        if ($type === 'assets') {
            return $query->RTD()->with(['model.category', 'model.fieldset.fields'])
                ->whereNotIn('assets.id', (clone $pendingItems)->where('item_type', Asset::class)->select('item_id'));
        }

        $query->select($table.'.*')->selectSub(
            (clone $pendingItems)->where('item_type', $model)->whereColumn('item_id', $table.'.id')->selectRaw('COALESCE(SUM(quantity), 0)'),
            'transfer_reserved_quantity'
        )->with('category');
        if ($type === 'accessories') {
            $query->withCount('checkouts as checkouts_count');
            $checkedOutColumn = 'checkouts_count';
        } elseif ($type === 'consumables') {
            $query->withCount('users as consumables_users_count');
            $checkedOutColumn = 'consumables_users_count';
        } else {
            $query->withSum('unconstrainedAssets as sum_unconstrained_assets', 'components_assets.assigned_qty');
            $checkedOutColumn = 'sum_unconstrained_assets';
        }

        return $query->groupBy($table.'.id')->havingRaw('(CAST(qty AS SIGNED) - CAST(COALESCE('.$checkedOutColumn.', 0) AS SIGNED) - CAST(transfer_reserved_quantity AS SIGNED)) > 0');
    }

    public function show(WarehouseTransfer $warehouseTransfer): View
    {
        $this->authorize('warehouse_transfers.view', $warehouseTransfer);
        $warehouseTransfer->load(['sourceLocation', 'destinationLocation', 'requester', 'approver', 'rejecter', 'canceller', 'items']);
        foreach ($warehouseTransfer->items as $transferItem) {
            $itemType = $transferItem->item_type;

            if ($itemType === LicenseSeat::class) {
                $item = LicenseSeat::withoutGlobalScope(new CompanyableChildScope)
                    ->withTrashed()
                    ->find($transferItem->item_id);

                if ($item) {
                    $item->setRelation('license', License::withoutGlobalScope(new CompanyableScope)
                        ->withTrashed()->with('category')
                        ->find($item->license_id));
                }
            } elseif (in_array($itemType, [Asset::class, Accessory::class, Consumable::class, Component::class], true)) {
                $item = $itemType::withoutGlobalScope(new CompanyableScope)
                    ->withTrashed()
                    ->find($transferItem->item_id);

                if ($item instanceof Asset) {
                    $item->setRelation('model', $item->model()->withTrashed()->with(['category', 'fieldset.fields'])->first());
                } elseif ($item) {
                    $item->load('category');
                }
            } else {
                $item = null;
            }

            $transferItem->setRelation('item', $item);
        }
        $itemsByType = $warehouseTransfer->items->groupBy('item_type');
        $itemGroups = [
            ['type' => Asset::class, 'label' => trans('general.assets')],
            ['type' => Accessory::class, 'label' => trans('general.accessories')],
            ['type' => Consumable::class, 'label' => trans('general.consumables')],
            ['type' => LicenseSeat::class, 'label' => trans('general.licenses')],
            ['type' => Component::class, 'label' => trans('general.components')],
        ];

        return view('warehouse-transfers.show', compact('warehouseTransfer', 'itemGroups', 'itemsByType'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('warehouse_transfers.create');
        $data = $request->validate([
            'source_location_id' => ['required', 'integer', 'exists:locations,id'], 'destination_location_id' => ['required', 'integer', 'exists:locations,id', 'different:source_location_id'],
            'asset_ids' => ['nullable', 'array'], 'asset_ids.*' => ['integer', 'distinct'], 'accessory_quantities' => ['nullable', 'array'], 'accessory_quantities.*' => ['nullable', 'integer', 'min:0'], 'consumable_quantities' => ['nullable', 'array'], 'consumable_quantities.*' => ['nullable', 'integer', 'min:0'], 'component_quantities' => ['nullable', 'array'], 'component_quantities.*' => ['nullable', 'integer', 'min:0'], 'accessory_ids' => ['nullable', 'array'], 'accessory_ids.*' => ['integer', 'distinct'], 'consumable_ids' => ['nullable', 'array'], 'consumable_ids.*' => ['integer', 'distinct'], 'component_ids' => ['nullable', 'array'], 'component_ids.*' => ['integer', 'distinct'], 'license_quantities' => ['nullable', 'array'], 'license_quantities.*' => ['nullable', 'integer', 'min:0'], 'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $source = Location::withoutGlobalScope(new CompanyableScope)->findOrFail($data['source_location_id']);
        $destination = Location::withoutGlobalScope(new CompanyableScope)->findOrFail($data['destination_location_id']);
        $this->authorize('warehouse_transfers.create', $source);
        abort_unless($source->is_warehouse && $destination->is_warehouse, 422, trans('general.warehouse_transfer_location_must_be_warehouse'));
        $autoApprove = $destination->manager_id !== null
            && (int) $destination->manager_id === (int) $source->manager_id
            && (auth()->user()->hasAccess('admin') || (int) $destination->manager_id === (int) auth()->id());
        $transfer = DB::transaction(function () use ($source, $destination, $data, $autoApprove): WarehouseTransfer {
            $items = $this->validatedItems($data, $source, $destination);
            abort_if($items === [], 422, trans('general.warehouse_transfer_no_items'));
            $transfer = WarehouseTransfer::create(['source_location_id' => $source->id, 'destination_location_id' => $destination->id, 'requested_by' => auth()->id(), 'status' => $autoApprove ? WarehouseTransfer::STATUS_APPROVED : WarehouseTransfer::STATUS_PENDING, 'note' => $data['note'] ?? null, 'approved_by' => $autoApprove ? auth()->id() : null, 'approved_at' => $autoApprove ? now() : null]);
            $transfer->items()->createMany($items);
            if ($autoApprove) {
                $this->applyTransfer($transfer->fresh(['items', 'sourceLocation', 'destinationLocation']));
            }
            $this->logTransferActivity($transfer, null);

            return $transfer;
        }, 3);
        if ($transfer->status === WarehouseTransfer::STATUS_PENDING && $destination->manager) {
            $destination->manager->notify(new WarehouseTransferRequested($transfer->load(['sourceLocation', 'destinationLocation'])));
        }

        return redirect()->route('warehouse-transfers.index')->with('success', trans('general.warehouse_transfer_created'));
    }

    public function approve(WarehouseTransfer $warehouseTransfer): RedirectResponse
    {
        $this->authorize('warehouse_transfers.approve', $warehouseTransfer);
        DB::transaction(function () use ($warehouseTransfer): void {
            $transfer = WarehouseTransfer::with(['items', 'sourceLocation', 'destinationLocation'])->lockForUpdate()->findOrFail($warehouseTransfer->id);
            $this->authorize('warehouse_transfers.approve', $transfer);
            abort_if($transfer->status !== WarehouseTransfer::STATUS_PENDING, 422, trans('general.warehouse_transfer_already_reviewed'));
            $transfer->update(['status' => WarehouseTransfer::STATUS_APPROVED, 'approved_by' => auth()->id(), 'approved_at' => now()]);
            $this->applyTransfer($transfer);
            $this->logTransferActivity($transfer, WarehouseTransfer::STATUS_PENDING);
        }, 3);

        return redirect()->route('warehouse-transfers.index')->with('success', trans('general.warehouse_transfer_approved'));
    }

    public function reject(Request $request, WarehouseTransfer $warehouseTransfer): RedirectResponse
    {
        $this->authorize('warehouse_transfers.reject', $warehouseTransfer);
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($warehouseTransfer, $data): void {
            $transfer = WarehouseTransfer::lockForUpdate()->findOrFail($warehouseTransfer->id);
            $this->authorize('warehouse_transfers.reject', $transfer);
            abort_if($transfer->status !== WarehouseTransfer::STATUS_PENDING, 422, trans('general.warehouse_transfer_already_reviewed'));
            $transfer->update(['status' => WarehouseTransfer::STATUS_REJECTED, 'rejected_by' => auth()->id(), 'rejected_at' => now(), 'review_note' => $data['review_note'] ?? null]);
            $this->logTransferActivity($transfer, WarehouseTransfer::STATUS_PENDING);
        }, 3);

        return redirect()->route('warehouse-transfers.index')->with('success', trans('general.warehouse_transfer_rejected'));
    }

    public function cancel(Request $request, WarehouseTransfer $warehouseTransfer): RedirectResponse
    {
        $this->authorize('warehouse_transfers.cancel', $warehouseTransfer);
        $data = $request->validate(['cancellation_note' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($warehouseTransfer, $data): void {
            $transfer = WarehouseTransfer::lockForUpdate()->findOrFail($warehouseTransfer->id);
            $this->authorize('warehouse_transfers.cancel', $transfer);
            abort_if($transfer->status !== WarehouseTransfer::STATUS_PENDING, 422, trans('general.warehouse_transfer_already_reviewed'));
            $transfer->update([
                'status' => WarehouseTransfer::STATUS_CANCELLED,
                'cancelled_by' => auth()->id(), 'cancelled_at' => now(),
                'cancellation_note' => $data['cancellation_note'],
            ]);
            $this->logTransferActivity($transfer, WarehouseTransfer::STATUS_PENDING);
        }, 3);

        return redirect()->route('warehouse-transfers.show', $warehouseTransfer)->with('success', trans('general.warehouse_transfer_cancelled_success'));
    }

    private function logTransferActivity(WarehouseTransfer $transfer, ?string $previousStatus): void
    {
        $log = new Actionlog;
        $log->item_type = Location::class;
        $log->item_id = $transfer->source_location_id;
        $log->target_type = Location::class;
        $log->target_id = $transfer->destination_location_id;
        $log->created_by = auth()->id();
        $log->note = trans('general.warehouse_transfer_details').' #'.$transfer->id;
        $log->log_meta = json_encode([
            'warehouse_transfer_id' => $transfer->id,
            'status' => ['old' => $previousStatus, 'new' => $transfer->status],
        ]);
        $log->logaction('update');
        if ($previousStatus === WarehouseTransfer::STATUS_PENDING && $transfer->requested_by !== auth()->id()) {
            $transfer->requester?->notify(new AccountUpdate('transfer', $transfer->id, $transfer->status));
        }
    }

    /** @return list<array{item_type: class-string<Model>, item_id: int, quantity: int}> */
    private function validatedItems(array $data, Location $source, Location $destination): array
    {
        $locationIds = $this->warehouseLocationIds($source);
        $items = [];
        foreach ([
            ['field' => 'accessory_quantities', 'legacy_field' => 'accessory_ids', 'type' => Accessory::class],
            ['field' => 'consumable_quantities', 'legacy_field' => 'consumable_ids', 'type' => Consumable::class],
            ['field' => 'component_quantities', 'legacy_field' => 'component_ids', 'type' => Component::class],
        ] as $definition) {
            $quantities = (array) ($data[$definition['field']] ?? []);
            foreach ((array) ($data[$definition['legacy_field']] ?? []) as $id) {
                $quantities[$id] = max(1, (int) ($quantities[$id] ?? 0));
            }
            ksort($quantities, SORT_NUMERIC);
            foreach ($quantities as $id => $quantity) {
                $quantity = (int) $quantity;
                if ($quantity < 1) {
                    continue;
                }
                $type = $definition['type'];
                $query = $type::withoutGlobalScope(new CompanyableScope)->whereKey($id)->whereIn('location_id', $locationIds);
                if ($type === Accessory::class) {
                    $query->withCount('checkouts as checkouts_count');
                } elseif ($type === Consumable::class) {
                    $query->withCount('users as consumables_users_count');
                } else {
                    $query->withSum('unconstrainedAssets as sum_unconstrained_assets', 'components_assets.assigned_qty');
                }
                $model = $query->lockForUpdate()->first();
                $available = $model ? (int) $model->numRemaining() : 0;
                if (! $model || $quantity > $available || ! $model->canCheckoutTo($destination)) {
                    throw ValidationException::withMessages([$definition['field'] => trans('general.warehouse_transfer_item_not_available')]);
                }
                $items[] = ['item_type' => $type, 'item_id' => $model->id, 'quantity' => $quantity];
            }
        }
        $assetIds = (array) ($data['asset_ids'] ?? []);
        sort($assetIds, SORT_NUMERIC);
        foreach ($assetIds as $id) {
            $query = Asset::withoutGlobalScope(new CompanyableScope)->whereKey($id)->whereIn('location_id', $locationIds);
            $query->RTD();
            $model = $query->lockForUpdate()->first();
            $alreadyRequested = $model && $model->transferReservedQuantity() > 0;
            if (! $model || $alreadyRequested || ! $model->canCheckoutTo($destination)) {
                throw ValidationException::withMessages(['asset_ids' => trans('general.warehouse_transfer_item_not_available')]);
            }
            $items[] = ['item_type' => Asset::class, 'item_id' => $model->id, 'quantity' => 1];
        }
        $licenseQuantities = (array) ($data['license_quantities'] ?? []);
        ksort($licenseQuantities, SORT_NUMERIC);
        foreach ($licenseQuantities as $licenseId => $quantity) {
            $quantity = (int) $quantity;
            if ($quantity < 1) {
                continue;
            }
            $license = License::withoutGlobalScope(new CompanyableScope)->whereKey($licenseId)->lockForUpdate()->first();
            if (! $license) {
                throw ValidationException::withMessages(['license_quantities' => trans('general.warehouse_transfer_item_not_available')]);
            }
            $seats = LicenseSeat::withoutGlobalScope(new CompanyableChildScope)->where('license_id', $license->id)->where('unreassignable_seat', false)->whereNull('assigned_to')->whereNull('asset_id')->whereIn('location_id', $locationIds)->whereNotExists(function ($query) {
                $query->selectRaw('1')->from('warehouse_transfer_items')->join('warehouse_transfers', 'warehouse_transfers.id', '=', 'warehouse_transfer_items.warehouse_transfer_id')->whereColumn('warehouse_transfer_items.item_id', 'license_seats.id')->where('warehouse_transfer_items.item_type', LicenseSeat::class)->where('warehouse_transfers.status', WarehouseTransfer::STATUS_PENDING);
            })->orderBy('id')->limit($quantity)->lockForUpdate()->get();
            if ($seats->count() !== $quantity || ! $license->canCheckoutTo($destination)) {
                throw ValidationException::withMessages(['license_quantities' => trans('general.warehouse_transfer_item_not_available')]);
            }
            foreach ($seats as $seat) {
                if ($seat->transferReservedQuantity() > 0) {
                    throw ValidationException::withMessages(['license_quantities' => trans('general.warehouse_transfer_item_not_available')]);
                }
                $items[] = ['item_type' => LicenseSeat::class, 'item_id' => $seat->id, 'quantity' => 1];
            }
        }

        return $items;
    }

    /** @return list<int> */
    private function warehouseLocationIds(Location $warehouse): array
    {
        $locations = Location::withoutGlobalScope(new CompanyableScope)->get(['id', 'parent_id', 'is_warehouse']);
        $ids = [(int) $warehouse->id];

        for ($index = 0; $index < count($ids); $index++) {
            foreach ($locations->where('parent_id', $ids[$index]) as $child) {
                if (! $child->is_warehouse && ! in_array((int) $child->id, $ids, true)) {
                    $ids[] = (int) $child->id;
                }
            }
        }

        return $ids;
    }

    private function applyTransfer(WarehouseTransfer $transfer): void
    {
        abort_unless($transfer->destinationLocation?->is_warehouse, 422, trans('general.warehouse_transfer_stock_changed'));

        foreach ($transfer->items as $transferItem) {
            if ($transferItem->item_type === LicenseSeat::class) {
                $seat = LicenseSeat::withoutGlobalScope(new CompanyableChildScope)
                    ->whereKey($transferItem->item_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                abort_if($seat->assigned_to !== null || $seat->asset_id !== null || $transferItem->quantity !== 1, 422, trans('general.warehouse_transfer_stock_changed'));
                abort_unless(in_array((int) $seat->location_id, $this->warehouseLocationIds($transfer->sourceLocation), true), 422, trans('general.warehouse_transfer_stock_changed'));
                $license = License::withoutGlobalScope(new CompanyableScope)->findOrFail($seat->license_id);
                abort_unless($license->canCheckoutTo($transfer->destinationLocation), 422, trans('general.warehouse_transfer_stock_changed'));
                $seat->location_id = $transfer->destination_location_id;
                abort_unless($seat->save(), 422, trans('general.warehouse_transfer_stock_changed'));

                continue;
            }
            abort_unless(in_array($transferItem->item_type, [Asset::class, Accessory::class, Consumable::class, Component::class], true), 422, trans('general.warehouse_transfer_stock_changed'));
            $query = $transferItem->item_type::withoutGlobalScope(new CompanyableScope)
                ->whereKey($transferItem->item_id);
            if ($transferItem->item_type === Asset::class) {
                $query->RTD();
            }
            $item = $query->lockForUpdate()->first();
            abort_if($item === null, 422, trans('general.warehouse_transfer_stock_changed'));
            $availableQuantity = $item instanceof Asset ? 1 : (int) $item->numRemaining();
            abort_if($transferItem->quantity < 1 || $transferItem->quantity > $availableQuantity, 422, trans('general.warehouse_transfer_stock_changed'));
            abort_unless(in_array((int) $item->location_id, $this->warehouseLocationIds($transfer->sourceLocation), true), 422, trans('general.warehouse_transfer_stock_changed'));
            abort_unless($item->canCheckoutTo($transfer->destinationLocation), 422, trans('general.warehouse_transfer_stock_changed'));

            if ($item instanceof Asset || $transferItem->quantity === (int) $item->qty) {
                abort_unless($item->update(['location_id' => $transfer->destination_location_id]), 422, trans('general.warehouse_transfer_stock_changed'));

                continue;
            }

            $destinationItem = $item->replicate();
            $destinationItem->location_id = $transfer->destination_location_id;
            $destinationItem->qty = $transferItem->quantity;
            abort_unless($destinationItem->save(), 422, trans('general.warehouse_transfer_stock_changed'));
            $item->qty = (int) $item->qty - $transferItem->quantity;
            abort_unless($item->save(), 422, trans('general.warehouse_transfer_stock_changed'));
        }
    }
}
