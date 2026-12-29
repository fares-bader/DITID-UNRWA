<?php

namespace App\Http\Controllers;

use App\Actions\WarehouseStocktakes\CreateWarehouseStocktakeAction;
use App\Actions\WarehouseStocktakes\LogWarehouseStocktakeAction;
use App\Actions\WarehouseStocktakes\ReconcileWarehouseStocktakeAction;
use App\Actions\WarehouseStocktakes\RecordStocktakeCountAction;
use App\Actions\WarehouseStocktakes\RefreshWarehouseStocktakeAction;
use App\Http\Requests\AddWarehouseStocktakeExtraRequest;
use App\Http\Requests\BulkCountWarehouseStocktakeRequest;
use App\Http\Requests\CancelWarehouseStocktakeRequest;
use App\Http\Requests\CountWarehouseStocktakeItemRequest;
use App\Http\Requests\ReconcileWarehouseStocktakeRequest;
use App\Http\Requests\ScanWarehouseStocktakeRequest;
use App\Http\Requests\StoreWarehouseStocktakeRequest;
use App\Http\Requests\WarehouseStocktakeFilterRequest;
use App\Models\CompanyableScope;
use App\Models\Location;
use App\Models\User;
use App\Models\WarehouseStocktake;
use App\Models\WarehouseStocktakeItem;
use App\Policies\WarehouseStocktakePolicy;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WarehouseStocktakesController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('warehouse_stocktakes.view');
        $stocktakes = WarehouseStocktake::with(['warehouse', 'creator', 'approver'])
            ->when(! $request->user()->hasAccess('admin'), fn (Builder $query) => $query->whereIn('location_id', app(WarehouseStocktakePolicy::class)->warehouses($request->user())->select('locations.id')))
            ->latest('id')->paginate(25);

        return view('warehouse-stocktakes.index', compact('stocktakes'));
    }

    public function create(Request $request): View
    {
        $this->authorize('warehouse_stocktakes.create');
        $warehouses = app(WarehouseStocktakePolicy::class)->warehouses($request->user(), 'create')->orderBy('name')->get(['id', 'name']);

        return view('warehouse-stocktakes.create', compact('warehouses'));
    }

    public function store(StoreWarehouseStocktakeRequest $request): RedirectResponse
    {
        $warehouse = Location::withoutGlobalScope(new CompanyableScope)->findOrFail($request->integer('location_id'));
        $this->authorize('warehouse_stocktakes.create', $warehouse);
        $stocktake = CreateWarehouseStocktakeAction::run($warehouse, $request->user(), $request->string('title')->toString(), $request->input('note'));

        return redirect()->route('warehouse-stocktakes.show', $stocktake)->with('success', trans('stocktakes.created_success'));
    }

    public function show(WarehouseStocktakeFilterRequest $request, WarehouseStocktake $stocktake): View
    {
        $this->authorize('warehouse_stocktakes.view', $stocktake);
        $stocktake->load(['warehouse', 'creator', 'submitter', 'approver', 'canceller']);
        $filter = in_array($request->query('filter'), ['uncounted', 'differences', 'changed'], true) ? $request->query('filter') : 'all';
        $type = in_array($request->query('type'), WarehouseStocktake::TYPES, true) ? $request->query('type') : null;
        $search = trim((string) $request->query('q', ''));
        $items = $stocktake->items()->when($type, fn (Builder $query) => $query->where('item_type', $type))
            ->when($filter === 'uncounted', fn (Builder $query) => $query->whereNull('counted_quantity')->where('countable', true))
            ->when($filter === 'differences', fn (Builder $query) => $query->whereNotNull('counted_quantity')->whereColumn('counted_quantity', '!=', 'expected_quantity'))
            ->when($filter === 'changed', fn (Builder $query) => $query->where('stock_changed', true))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $items) use ($search): void {
                $items->where('name', 'like', '%'.$search.'%')->orWhere('asset_tag', 'like', '%'.$search.'%')->orWhere('serial', 'like', '%'.$search.'%');
            }))->orderBy('item_type')->orderBy('name')->orderBy('id')->paginate(40)->withQueryString();
        $summary = $this->countSummary($stocktake) + [
            'changed' => $stocktake->items()->where('stock_changed', true)->count(),
        ];

        $events = $stocktake->events()->with(['actor', 'item'])->limit(50)->get();
        $photos = $stocktake->events()->whereNotNull('photo_path')
            ->whereIn('warehouse_stocktake_item_id', $items->pluck('id'))
            ->get(['id', 'warehouse_stocktake_item_id', 'created_at'])->groupBy('warehouse_stocktake_item_id');

        return view('warehouse-stocktakes.show', compact('stocktake', 'items', 'summary', 'filter', 'type', 'search', 'events', 'photos'));
    }

    public function scan(ScanWarehouseStocktakeRequest $request, WarehouseStocktake $stocktake): JsonResponse
    {
        $this->authorize('warehouse_stocktakes.count', $stocktake);
        $key = $request->string('key')->trim()->toString();
        $matches = $stocktake->items()->where('item_type', 'assets')->where('countable', true)
            ->where($request->string('field')->toString() === 'serial' ? 'serial' : 'asset_tag', $key)->limit(2)->get();
        abort_if($matches->isEmpty(), 404, trans('stocktakes.asset_not_found'));
        abort_if($matches->count() > 1, 422, trans('stocktakes.ambiguous_serial'));
        $item = $matches->first();
        $duplicate = $this->countStocktakeItem($stocktake, $item, 1, $request->user(), null, null, true);

        return response()->json($this->countSummary($stocktake) + [
            'status' => 'success', 'duplicate' => $duplicate, 'id' => $item->id,
            'version' => $item->version, 'note' => $item->note, 'difference' => 1 - $item->expected_quantity,
            'messages' => trans($duplicate ? 'stocktakes.already_scanned' : 'stocktakes.count_saved'),
        ]);
    }

    public function countItem(CountWarehouseStocktakeItemRequest $request, WarehouseStocktake $stocktake, WarehouseStocktakeItem $item): RedirectResponse
    {
        $this->authorize('warehouse_stocktakes.count', $stocktake);
        abort_unless($item->warehouse_stocktake_id === $stocktake->id, 404);
        $this->countStocktakeItem($stocktake, $item, $request->integer('quantity'), $request->user(), $request->input('note'), $request->integer('version'));

        return back()->with('success', trans('stocktakes.count_saved'));
    }

    public function bulkCount(BulkCountWarehouseStocktakeRequest $request, WarehouseStocktake $stocktake): JsonResponse
    {
        $lines = collect($request->validated('lines'))->keyBy('id');
        $this->mutate($stocktake, $request->user(), 'count', [WarehouseStocktake::OPEN], function (WarehouseStocktake $locked) use ($lines, $request): void {
            $items = $locked->items()->whereKey($lines->keys()->all())->orderBy('id')->lockForUpdate()->get();
            abort_unless($items->count() === $lines->count(), 404);
            foreach ($items as $item) {
                $line = $lines[$item->id];
                $quantity = filled($line['quantity'] ?? null) ? (int) $line['quantity'] : null;
                $note = array_key_exists('note', $line) ? $line['note'] : $item->note;
                if ($quantity === null && ($item->note === $note || ($note === null && $item->counted_quantity !== null))) {
                    continue;
                }
                $error = match (true) {
                    ! $item->countable => 'not_countable',
                    $item->version !== (int) $line['version'] => 'batch_conflict',
                    $item->item_type === 'assets' && $quantity > 1 => 'asset_quantity',
                    default => null,
                };
                if ($error) {
                    throw ValidationException::withMessages(['conflict.'.$item->id => $item->name.' — '.trans('stocktakes.'.$error)]);
                }
                if ($quantity !== null && $item->counted_quantity !== $quantity) {
                    RecordStocktakeCountAction::run($locked, $item, $request->user(), $quantity, $note);
                } elseif ($item->note !== $note) {
                    $item->update(['note' => $note, 'version' => $item->version + 1]);
                    LogWarehouseStocktakeAction::run($locked, $request->user(), 'note_updated', $item, $item->counted_quantity, $note);
                }
            }
        });

        $request->session()->flash('success', trans('stocktakes.batch_saved'));

        return response()->json(['status' => 'success']);
    }

    public function reconciliation(WarehouseStocktake $stocktake): View
    {
        $this->authorize('warehouse_stocktakes.reconcile', $stocktake);
        abort_unless($stocktake->status === WarehouseStocktake::APPROVED, 422, trans('stocktakes.invalid_state'));
        $plan = ReconcileWarehouseStocktakeAction::run($stocktake);

        return view('warehouse-stocktakes.reconcile', compact('stocktake', 'plan'));
    }

    public function reconcile(ReconcileWarehouseStocktakeRequest $request, WarehouseStocktake $stocktake): RedirectResponse
    {
        $this->mutate($stocktake, $request->user(), 'reconcile', [WarehouseStocktake::APPROVED], function (WarehouseStocktake $locked) use ($request): void {
            ReconcileWarehouseStocktakeAction::run($locked, $request->user(), $request->validated('reason'), $request->validated('preview'));
        });

        return redirect()->route('warehouse-stocktakes.reconciliation', $stocktake)->with('success', trans('stocktakes.reconciled'));
    }

    public function extra(AddWarehouseStocktakeExtraRequest $request, WarehouseStocktake $stocktake): RedirectResponse
    {
        $this->authorize('warehouse_stocktakes.count', $stocktake);
        $key = 'extra:'.strtolower($request->string('type')->toString()).':'.sha1(strtolower(trim($request->string('name')->toString())).'|'.strtolower(trim((string) $request->input('asset_tag'))).'|'.strtolower(trim((string) $request->input('serial'))));
        $this->mutate($stocktake, $request->user(), 'count', [WarehouseStocktake::OPEN], function (WarehouseStocktake $locked) use ($request, $key): void {
            abort_if($request->input('type') === 'assets' && $request->integer('quantity') !== 1, 422, trans('stocktakes.asset_quantity'));
            abort_if($locked->items()->where('item_key', $key)->exists(), 422, trans('stocktakes.extra_duplicate'));
            if ($request->input('type') === 'assets') {
                abort_if(! $request->filled('asset_tag') && ! $request->filled('serial'), 422, trans('stocktakes.extra_identifier'));
                $existing = $locked->items()->where('item_type', 'assets')->where(function (Builder $query) use ($request): void {
                    if ($request->filled('asset_tag')) {
                        $query->where('asset_tag', $request->input('asset_tag'));
                    }
                    if ($request->filled('serial')) {
                        $query->orWhere('serial', $request->input('serial'));
                    }
                })->exists();
                abort_if($existing, 422, trans('stocktakes.extra_duplicate'));
            }
            $item = $locked->items()->create([
                'item_key' => $key, 'item_type' => $request->string('type')->toString(), 'item_id' => null,
                'name' => $request->string('name')->trim()->toString(), 'asset_tag' => $request->input('asset_tag'),
                'serial' => $request->input('serial'), 'expected_quantity' => 0, 'counted_quantity' => $request->integer('quantity'),
                'current_quantity' => 0, 'countable' => true, 'snapshot' => ['extra' => true],
                'counted_by' => $request->user()->id, 'counted_at' => now(), 'note' => $request->input('note'),
            ]);
            LogWarehouseStocktakeAction::run($locked, $request->user(), 'extra', $item, null, $request->input('note'));
        });

        return back()->with('success', trans('stocktakes.extra_saved'));
    }

    public function refresh(Request $request, WarehouseStocktake $stocktake): RedirectResponse
    {
        $ability = $stocktake->status === WarehouseStocktake::SUBMITTED ? 'approve' : 'count';
        $this->mutate($stocktake, $request->user(), $ability, [WarehouseStocktake::OPEN, WarehouseStocktake::SUBMITTED], function (WarehouseStocktake $locked) use ($request): void {
            if ($locked->status === WarehouseStocktake::SUBMITTED) {
                $this->authorize('warehouse_stocktakes.approve', $locked);
            }
            RefreshWarehouseStocktakeAction::run($locked);
            LogWarehouseStocktakeAction::run($locked, $request->user(), 'refreshed');
        });

        return back()->with('success', trans('stocktakes.refreshed_success'));
    }

    public function submit(Request $request, WarehouseStocktake $stocktake): RedirectResponse
    {
        $this->mutate($stocktake, $request->user(), 'count', [WarehouseStocktake::OPEN], function (WarehouseStocktake $locked) use ($request): void {
            abort_if($locked->items()->where('countable', true)->whereNull('counted_quantity')->exists(), 422, trans('stocktakes.uncompleted'));
            $locked->update(['status' => WarehouseStocktake::SUBMITTED, 'submitted_by' => $request->user()->id, 'submitted_at' => now()]);
            LogWarehouseStocktakeAction::run($locked, $request->user(), 'submitted');
        });

        return back()->with('success', trans('stocktakes.submitted_success'));
    }

    public function reopen(Request $request, WarehouseStocktake $stocktake): RedirectResponse
    {
        $this->mutate($stocktake, $request->user(), 'approve', [WarehouseStocktake::SUBMITTED], function (WarehouseStocktake $locked) use ($request): void {
            $locked->update(['status' => WarehouseStocktake::OPEN, 'submitted_by' => null, 'submitted_at' => null]);
            LogWarehouseStocktakeAction::run($locked, $request->user(), 'reopened');
        });

        return back()->with('success', trans('stocktakes.reopened_success'));
    }

    public function approve(Request $request, WarehouseStocktake $stocktake): RedirectResponse
    {
        $complete = $this->mutate($stocktake, $request->user(), 'approve', [WarehouseStocktake::SUBMITTED], function (WarehouseStocktake $locked) use ($request): bool {
            RefreshWarehouseStocktakeAction::run($locked);
            if ($locked->items()->where('countable', true)->whereNull('counted_quantity')->exists()) {
                return false;
            }
            $locked->update(['status' => WarehouseStocktake::APPROVED, 'approved_by' => $request->user()->id, 'approved_at' => now()]);
            LogWarehouseStocktakeAction::run($locked, $request->user(), 'approved');

            return true;
        });

        return back()->with($complete ? 'success' : 'error', trans($complete ? 'stocktakes.approved_success' : 'stocktakes.new_items_reopen'));
    }

    public function cancel(CancelWarehouseStocktakeRequest $request, WarehouseStocktake $stocktake): RedirectResponse
    {
        $this->mutate($stocktake, $request->user(), 'cancel', [WarehouseStocktake::OPEN, WarehouseStocktake::SUBMITTED], function (WarehouseStocktake $locked) use ($request): void {
            $locked->update(['status' => WarehouseStocktake::CANCELLED, 'cancelled_by' => $request->user()->id, 'cancelled_at' => now(), 'cancellation_note' => $request->string('reason')->toString()]);
            LogWarehouseStocktakeAction::run($locked, $request->user(), 'cancelled', null, null, $request->string('reason')->toString());
        });

        return back()->with('success', trans('stocktakes.cancelled_success'));
    }

    public function export(Request $request, WarehouseStocktake $stocktake): StreamedResponse
    {
        $this->authorize('warehouse_stocktakes.view', $stocktake);

        return response()->streamDownload(function () use ($stocktake): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Type', 'Name', 'Asset Tag', 'Serial', 'Expected', 'Counted', 'Difference', 'Stock changed']);
            $stocktake->items()->orderBy('item_type')->orderBy('name')->chunk(250, function ($items) use ($handle): void {
                foreach ($items as $item) {
                    fputcsv($handle, [$item->item_type, $item->name, $item->asset_tag, $item->serial, $item->expected_quantity, $item->counted_quantity, $item->counted_quantity === null ? null : $item->counted_quantity - $item->expected_quantity, $item->stock_changed ? 'yes' : 'no']);
                }
            });
            fclose($handle);
        }, 'warehouse-stocktake-'.$stocktake->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{total: int, counted: int, differences: int} */
    private function countSummary(WarehouseStocktake $stocktake): array
    {
        $total = $stocktake->items()->count();
        $pending = $stocktake->items()->where('countable', true)->whereNull('counted_quantity')->count();

        return [
            'total' => $total,
            'counted' => $total - $pending,
            'differences' => $stocktake->items()->whereNotNull('counted_quantity')->whereColumn('counted_quantity', '!=', 'expected_quantity')->count(),
        ];
    }

    private function countStocktakeItem(WarehouseStocktake $stocktake, WarehouseStocktakeItem $item, int $quantity, User $actor, ?string $note, ?int $version = null, bool $scan = false): bool
    {
        return $this->mutate($stocktake, $actor, 'count', [WarehouseStocktake::OPEN], function (WarehouseStocktake $session) use ($item, $quantity, $actor, $note, $version, $scan): bool {
            $locked = $session->items()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->countable, 422, trans('stocktakes.not_countable'));
            abort_if($locked->item_type === 'assets' && $quantity > 1, 422, trans('stocktakes.asset_quantity'));
            if ($scan && $locked->counted_quantity === 1) {
                $item->version = $locked->version;
                $item->note = $locked->note;

                return true;
            }
            abort_if($version !== null && $version !== $locked->version, 409, trans('stocktakes.stale_count'));
            RecordStocktakeCountAction::run($session, $locked, $actor, $quantity, $scan ? $locked->note : $note);
            $item->version = $locked->version;
            $item->note = $locked->note;

            return false;
        });
    }

    /** @param list<string> $statuses */
    private function mutate(WarehouseStocktake $stocktake, User $actor, string $ability, array $statuses, Closure $callback): mixed
    {
        $this->authorize('warehouse_stocktakes.'.$ability, $stocktake);

        return DB::transaction(function () use ($stocktake, $ability, $statuses, $callback): mixed {
            $locked = WarehouseStocktake::whereKey($stocktake->id)->lockForUpdate()->firstOrFail();
            $this->authorize('warehouse_stocktakes.'.$ability, $locked);
            abort_unless(in_array($locked->status, $statuses, true), 422, trans('stocktakes.invalid_state'));

            return $callback($locked);
        }, 3);
    }
}
