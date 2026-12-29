<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\Category;
use App\Models\CmdbObject;
use App\Models\CmdbObjectType;
use App\Models\CompanyableChildScope;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\License;
use App\Models\Location;
use App\Models\Manufacturer;
use App\Models\Statuslabel;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class InventoryDashboardController extends Controller
{
    private ?Collection $locationsForWarehouseChecks = null;

    /** @var list<int>|null Null means the administrator's complete inventory. */
    private ?array $dashboardLocationIds = null;

    /** @var list<int> */
    private array $allowedWarehouseIds = [];

    private bool $canViewAllInventory = false;

    private const TYPES = ['assets', 'cmdb', 'licenses', 'accessories', 'consumables', 'components'];

    private const GROUPS = ['category', 'model', 'supplier', 'manufacturer'];

    public function index(Request $request): View
    {
        $this->authorize('inventory_dashboard.view');
        $this->locationsForWarehouseChecks = null;
        $this->canViewAllInventory = $request->user()->hasAccess('admin');
        $warehouses = $request->user()->inventoryDashboardWarehouses()->orderBy('name')->get(['id', 'name']);
        $this->allowedWarehouseIds = $warehouses->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $requestedWarehouse = $request->query('warehouse', '');
        abort_unless(is_string($requestedWarehouse) && ($requestedWarehouse === '' || ctype_digit($requestedWarehouse)), 422);
        abort_if($requestedWarehouse !== '' && ! in_array((int) $requestedWarehouse, $this->allowedWarehouseIds, true), 403);
        $selectedWarehouse = $requestedWarehouse !== '' ? (int) $requestedWarehouse : null;
        if (! $this->canViewAllInventory && $selectedWarehouse === null && $warehouses->count() === 1) {
            $selectedWarehouse = (int) $warehouses->first()->id;
        }
        $this->dashboardLocationIds = $this->canViewAllInventory && $selectedWarehouse === null
            ? null : $this->warehouseLocationIds($selectedWarehouse);
        $canViewAllInventory = $this->canViewAllInventory;
        $availableTypes = $this->availableTypes();
        abort_if($availableTypes === [], 403);

        $type = in_array($request->query('type'), $availableTypes, true) ? $request->query('type') : $availableTypes[0];
        $groupBy = in_array($request->query('group_by'), self::GROUPS, true) ? $request->query('group_by') : 'model';
        $groupValue = $request->query('group');
        $filters = [
            'category' => $request->string('category')->toString(),
            'model' => $request->string('model')->toString(),
            'supplier' => $request->string('supplier')->toString(),
            'manufacturer' => $request->string('manufacturer')->toString(),
            'status' => $request->string('status')->toString(),
            'warehouse' => $selectedWarehouse === null ? '' : (string) $selectedWarehouse,
            'group' => is_string($groupValue) && preg_match('/^-?\d+$/', $groupValue) === 1 ? $groupValue : null,
        ];
        $summary = $this->summary($availableTypes);
        $filterOptions = $this->filterOptions($type);
        $groups = $this->groupRows($type, $groupBy, $filters)->withQueryString();
        $selectedGroup = $filters['group'] !== null ? $groups->getCollection()->firstWhere('group_key', $filters['group']) : null;
        $items = $filters['group'] !== null
            ? $this->inventoryRows($type, $groupBy, $filters)->withQueryString()
            : null;

        return view('inventory.dashboard', compact('availableTypes', 'summary', 'type', 'groupBy', 'filters', 'filterOptions', 'groups', 'items', 'selectedGroup', 'warehouses', 'selectedWarehouse', 'canViewAllInventory'));
    }

    /** @return array<string> */
    private function availableTypes(): array
    {
        if (! $this->canViewAllInventory) {
            return Gate::allows('cmdb.view') ? self::TYPES : array_values(array_diff(self::TYPES, ['cmdb']));
        }

        return array_values(array_filter(self::TYPES, fn (string $type): bool => match ($type) {
            'assets' => Gate::allows('index', Asset::class),
            'cmdb' => Gate::allows('cmdb.view'),
            'licenses' => Gate::allows('view', License::class),
            'accessories' => Gate::allows('index', Accessory::class),
            'consumables' => Gate::allows('view', Consumable::class),
            'components' => Gate::allows('view', Component::class),
        }));
    }

    /** @param array<string> $types
     * @return array<string, array{total: int, issued: int, remaining: int, unavailable: int, warehouse: int|null}>
     */
    private function summary(array $types): array
    {
        $summary = [];
        $filters = ['category' => '', 'model' => '', 'supplier' => '', 'manufacturer' => '', 'status' => '', 'warehouse' => '', 'group' => null];
        foreach ($types as $type) {
            [, , $query, $total, $issued, $remaining, $unavailable, $warehouse] = $this->aggregateBase($type, 'model', $filters);
            $totals = $query->selectRaw("COALESCE(SUM({$total}), 0) as total, COALESCE(SUM({$issued}), 0) as issued, COALESCE(SUM({$remaining}), 0) as remaining, COALESCE(SUM({$unavailable}), 0) as unavailable, SUM({$warehouse}) as warehouse")->first();
            $summary[$type] = [
                'total' => (int) $totals->total, 'issued' => (int) $totals->issued,
                'remaining' => (int) $totals->remaining, 'unavailable' => (int) $totals->unavailable,
                'warehouse' => in_array($type, ['cmdb', 'licenses'], true) ? null : (int) $totals->warehouse,
            ];
        }

        return $summary;
    }

    private function inventoryQuery(string $type): Builder
    {
        $model = match ($type) {
            'assets' => Asset::class, 'cmdb' => CmdbObject::class, 'licenses' => License::class,
            'accessories' => Accessory::class, 'consumables' => Consumable::class, default => Component::class,
        };
        $query = $model::query();
        $this->applyInventoryScope($query, $type);

        return $query;
    }

    /** @return array<string, Collection<int, mixed>> */
    private function filterOptions(string $type): array
    {
        $items = $this->inventoryQuery($type);
        $table = $items->getModel()->getTable();
        $assetModels = AssetModel::whereIn('id', (clone $items)->select('assets.model_id'));
        $categories = match ($type) {
            'cmdb' => collect(),
            'assets' => Category::whereIn('id', (clone $assetModels)->select('category_id'))->orderBy('name')->get(['id', 'name']),
            default => Category::whereIn('id', (clone $items)->select($table.'.category_id'))->orderBy('name')->get(['id', 'name']),
        };
        $models = match ($type) {
            'assets' => $assetModels->orderBy('name')->get(['id', 'name']),
            'cmdb' => CmdbObjectType::whereIn('id', (clone $items)->select('cmdb_objects.type_id'))->orderBy('name')->get(['id', 'name']),
            default => $items->orderBy('name')->get([$table.'.id', $table.'.name']),
        };
        $supplierColumn = in_array($type, ['accessories', 'consumables', 'components'], true) ? 'default_supplier_id' : 'supplier_id';

        return [
            'categories' => $categories,
            'models' => $models,
            'suppliers' => $type === 'cmdb' ? collect() : Supplier::whereIn('id', $this->inventoryQuery($type)->select($table.'.'.$supplierColumn))->orderBy('name')->get(['id', 'name']),
            'manufacturers' => $type === 'cmdb' ? collect() : Manufacturer::whereIn('id', $type === 'assets'
                ? AssetModel::whereIn('id', $this->inventoryQuery('assets')->select('assets.model_id'))->select('manufacturer_id')
                : $this->inventoryQuery($type)->select($table.'.manufacturer_id'))->orderBy('name')->get(['id', 'name']),
            'statuses' => match ($type) {
                'assets' => Statuslabel::whereIn('id', $this->inventoryQuery('assets')->select('assets.status_id'))->orderBy('name')->get(['id', 'name']),
                'cmdb' => collect(['linked' => trans('general.inventory_linked'), 'unlinked' => trans('general.inventory_unlinked')]),
                'licenses' => collect(['available' => trans('general.inventory_available_status'), 'empty' => trans('general.inventory_no_stock')]),
                default => collect(['available' => trans('general.inventory_available_status'), 'low' => trans('general.inventory_low_stock'), 'empty' => trans('general.inventory_no_stock')]),
            },
        ];
    }

    private function groupRows(string $type, string $groupBy, array $filters): LengthAwarePaginator
    {
        [$groupId, $groupName, $base, $total, $issued, $remaining, $unavailable, $warehouse] = $this->aggregateBase($type, $groupBy, $filters);
        if ($filters['group'] !== null) {
            $filters['group'] === '-1'
                ? $base->whereRaw($groupId.' IS NULL')
                : $base->whereRaw($groupId.' = ?', [$filters['group']]);
        }

        return $base->selectRaw("COALESCE({$groupId}, -1) as group_key, COALESCE({$groupName}, ?) as group_name, COALESCE(SUM({$total}), 0) as total_count, COALESCE(SUM({$issued}), 0) as issued_count, COALESCE(SUM({$remaining}), 0) as remaining_count, COALESCE(SUM({$unavailable}), 0) as unavailable_count, SUM({$warehouse}) as warehouse_count, COUNT(*) as item_count", [trans('general.inventory_not_set')])
            ->groupByRaw("{$groupId}, {$groupName}")
            ->orderBy('group_name')
            ->paginate(30);
    }

    /** @return array{string, string, Builder, string, string, string, string, string} */
    private function aggregateBase(string $type, string $groupBy, array $filters): array
    {
        if ($type === 'assets') {
            $query = Asset::query()->join('models as inventory_models', 'inventory_models.id', '=', 'assets.model_id')
                ->leftJoin('categories as inventory_categories', 'inventory_categories.id', '=', 'inventory_models.category_id')
                ->leftJoin('suppliers as inventory_suppliers', 'inventory_suppliers.id', '=', 'assets.supplier_id')
                ->leftJoin('manufacturers as inventory_manufacturers', 'inventory_manufacturers.id', '=', 'inventory_models.manufacturer_id');
            $this->applyCommonFilters($query, $type, $filters);
            if ($filters['status'] !== '') {
                $query->where('assets.status_id', $filters['status']);
            }
            $this->applyInventoryScope($query, $type);
            [$id, $name] = $this->groupColumns($groupBy, 'inventory_categories', 'inventory_models', 'inventory_suppliers', 'inventory_manufacturers', 'assets.supplier_id');
            $remaining = $this->readyAssetExpression();
            $unavailable = $this->unavailableAssetExpression();
            $warehouse = $this->warehouseCountExpression('assets.location_id');

            return [$id, $name, $query, '1', 'CASE WHEN assets.assigned_to IS NULL THEN 0 ELSE 1 END', $remaining, $unavailable, $warehouse];
        }

        if ($type === 'cmdb') {
            $query = CmdbObject::query()->leftJoin('cmdb_object_types as inventory_types', 'inventory_types.id', '=', 'cmdb_objects.type_id');
            if ($filters['model'] !== '') {
                $query->where('cmdb_objects.type_id', $filters['model']);
            }
            if ($filters['status'] === 'linked') {
                $query->has('assets');
            } elseif ($filters['status'] === 'unlinked') {
                $query->doesntHave('assets');
            }
            $this->applyInventoryScope($query, $type);
            $id = $groupBy === 'model' ? 'inventory_types.id' : 'NULL';
            $name = $groupBy === 'model' ? 'inventory_types.name' : 'NULL';

            $visibleLinks = Asset::forCmdb()->join('asset_cmdb_object', 'assets.id', '=', 'asset_cmdb_object.asset_id')
                ->whereColumn('asset_cmdb_object.cmdb_object_id', 'cmdb_objects.id')->selectRaw('1');
            $linkedAssetExists = 'EXISTS ('.$visibleLinks->toRawSql().')';

            return [$id, $name, $query, '1', 'CASE WHEN '.$linkedAssetExists.' THEN 1 ELSE 0 END', 'CASE WHEN '.$linkedAssetExists.' THEN 0 ELSE 1 END', '0', 'NULL'];
        }

        if ($type === 'licenses') {
            $query = License::query()->leftJoin('categories as inventory_categories', 'inventory_categories.id', '=', 'licenses.category_id')
                ->leftJoin('suppliers as inventory_suppliers', 'inventory_suppliers.id', '=', 'licenses.supplier_id')
                ->leftJoin('manufacturers as inventory_manufacturers', 'inventory_manufacturers.id', '=', 'licenses.manufacturer_id');
            $this->applyCommonFilters($query, $type, $filters);
            $available = $this->licenseSeatCountExpression(false);
            if ($filters['status'] === 'available') {
                $query->whereRaw($available.' > 0');
            }
            if ($filters['status'] === 'empty') {
                $query->whereRaw($available.' = 0');
            }
            $this->applyInventoryScope($query, $type);
            [$id, $name] = $this->groupColumns($groupBy, 'inventory_categories', 'licenses', 'inventory_suppliers', 'inventory_manufacturers', 'licenses.supplier_id');
            $issued = $this->licenseSeatCountExpression(true);

            return [$id, $name, $query, '('.$issued.' + '.$available.')', $issued, $available, '0', 'NULL'];
        }

        $table = $type;
        $model = match ($type) {
            'accessories' => Accessory::class,
            'consumables' => Consumable::class,
            default => Component::class,
        };
        $query = $model::query()->leftJoin('categories as inventory_categories', 'inventory_categories.id', '=', $table.'.category_id')
            ->leftJoin('suppliers as inventory_suppliers', 'inventory_suppliers.id', '=', $table.'.default_supplier_id')
            ->leftJoin('manufacturers as inventory_manufacturers', 'inventory_manufacturers.id', '=', $table.'.manufacturer_id');
        $this->applyCommonFilters($query, $type, $filters);

        if ($type === 'accessories') {
            $issued = '(SELECT COUNT(*) FROM accessories_checkout WHERE accessories_checkout.accessory_id = accessories.id)';
        } elseif ($type === 'consumables') {
            $issued = '(SELECT COUNT(*) FROM consumables_users WHERE consumables_users.consumable_id = consumables.id)';
        } else {
            $issued = '(SELECT COALESCE(SUM(components_assets.assigned_qty), 0) FROM components_assets WHERE components_assets.component_id = components.id)';
        }
        $available = '(CASE WHEN COALESCE('.$table.'.qty, 0) > '.$issued.' THEN COALESCE('.$table.'.qty, 0) - '.$issued.' ELSE 0 END)';
        if ($filters['status'] === 'available') {
            $query->whereRaw($available.' > COALESCE('.$table.'.min_amt, 0)');
        }
        if ($filters['status'] === 'low') {
            $query->whereRaw($available.' > 0 AND '.$available.' <= COALESCE('.$table.'.min_amt, 0)');
        }
        if ($filters['status'] === 'empty') {
            $query->whereRaw($available.' = 0');
        }
        $this->applyInventoryScope($query, $type);
        [$id, $name] = $this->groupColumns($groupBy, 'inventory_categories', $table, 'inventory_suppliers', 'inventory_manufacturers', $table.'.default_supplier_id');

        $issued = '(CASE WHEN '.$issued.' > COALESCE('.$table.'.qty, 0) THEN COALESCE('.$table.'.qty, 0) ELSE '.$issued.' END)';

        $warehouse = $this->warehouseCountExpression($table.'.location_id', $available);

        return [$id, $name, $query, 'COALESCE('.$table.'.qty, 0)', $issued, $available, '0', $warehouse];
    }

    /** @return array{string, string} */
    private function groupColumns(string $groupBy, string $categoryAlias, string $modelAlias, string $supplierAlias, string $manufacturerAlias, string $supplierId): array
    {
        return match ($groupBy) {
            'model' => [$modelAlias.'.id', in_array($modelAlias, ['accessories', 'consumables', 'components'], true) ? "COALESCE(NULLIF({$modelAlias}.model_number, ''), {$modelAlias}.name)" : $modelAlias.'.name'],
            'supplier' => [$supplierId, $supplierAlias.'.name'],
            'manufacturer' => [$manufacturerAlias.'.id', $manufacturerAlias.'.name'],
            default => [$categoryAlias.'.id', $categoryAlias.'.name'],
        };
    }

    /** @return list<int> */
    private function warehouseLocationIds(?int $warehouseId = null): array
    {
        $this->locationsForWarehouseChecks ??= Location::query()->get(['id', 'parent_id', 'is_warehouse']);

        $warehouseRoots = $warehouseId === null
            ? $this->locationsForWarehouseChecks->where('is_warehouse', true)->pluck('id')->map(fn ($id): int => (int) $id)->all()
            : ($this->locationsForWarehouseChecks->contains(fn (Location $location): bool => (int) $location->id === $warehouseId && $location->is_warehouse) ? [$warehouseId] : []);

        if (! $this->canViewAllInventory) {
            $warehouseRoots = array_values(array_intersect($warehouseRoots, $this->allowedWarehouseIds));
        }

        if ($warehouseRoots === []) {
            return [];
        }

        $childrenByParent = [];
        foreach ($this->locationsForWarehouseChecks as $location) {
            if ($location->parent_id !== null && ($this->canViewAllInventory || ! $location->is_warehouse || in_array((int) $location->id, $this->allowedWarehouseIds, true))) {
                $childrenByParent[(int) $location->parent_id][] = (int) $location->id;
            }
        }

        $locationIds = [];
        $queue = $warehouseRoots;
        for ($index = 0; $index < count($queue); $index++) {
            $locationId = $queue[$index];
            if (isset($locationIds[$locationId])) {
                continue;
            }

            $locationIds[$locationId] = true;
            array_push($queue, ...($childrenByParent[$locationId] ?? []));
        }

        return array_map('intval', array_keys($locationIds));
    }

    private function applyInventoryScope(Builder $query, string $type): void
    {
        if ($this->dashboardLocationIds === null) {
            return;
        }

        if ($type === 'licenses') {
            $query->whereHas('licenseseats', function (Builder $seats): void {
                $seats->withoutGlobalScope(new CompanyableChildScope);
                $this->scopeLicenseSeats($seats);
            });
        } elseif ($type === 'cmdb') {
            $query->whereIn(DB::raw('COALESCE(cmdb_objects.sublocation_id, cmdb_objects.location_id)'), $this->dashboardLocationIds);
        } else {
            $query->whereIn($type.'.location_id', $this->dashboardLocationIds);
        }
    }

    private function scopeLicenseSeats(Builder $seats): void
    {
        if ($this->dashboardLocationIds !== null) {
            $seats->where(function (Builder $locations): void {
                $locations->whereIn('license_seats.location_id', $this->dashboardLocationIds)
                    ->orWhere(function (Builder $legacy): void {
                        $legacy->whereNull('license_seats.location_id')->whereHas('license', fn (Builder $licenses) => $licenses->whereIn('licenses.location_id', $this->dashboardLocationIds));
                    });
            });
        }
    }

    private function licenseSeatCountExpression(bool $issued): string
    {
        $query = DB::table('license_seats')->whereColumn('license_seats.license_id', 'licenses.id')->whereNull('license_seats.deleted_at');
        if ($issued) {
            $query->where(fn ($seats) => $seats->whereNotNull('assigned_to')->orWhereNotNull('asset_id'));
        } else {
            $query->whereNull('assigned_to')->whereNull('asset_id')->where('unreassignable_seat', false);
        }
        if ($this->dashboardLocationIds !== null) {
            $query->whereIn(DB::raw('COALESCE(license_seats.location_id, licenses.location_id)'), $this->dashboardLocationIds);
        }

        return '('.$query->selectRaw('COUNT(*)')->toRawSql().')';
    }

    private function isWarehouseLocation(int|string|null $locationId): bool
    {
        return $locationId !== null && in_array((int) $locationId, $this->warehouseLocationIds(), true);
    }

    private function isReadyForIssue(Asset $asset): bool
    {
        return $asset->assigned_to === null
            && Statuslabel::idsFor('deployable')->contains((int) $asset->status_id);
    }

    private function readyAssetExpression(): string
    {
        $statusIds = Statuslabel::idsFor('deployable')->map(fn ($id): int => (int) $id)->all();

        return 'CASE WHEN assets.assigned_to IS NULL AND assets.status_id IN ('.implode(',', $statusIds === [] ? [0] : $statusIds).') THEN 1 ELSE 0 END';
    }

    private function unavailableAssetExpression(): string
    {
        $statusIds = Statuslabel::idsFor('deployable')->map(fn ($id): int => (int) $id)->all();
        $deployableIds = implode(',', $statusIds === [] ? [0] : $statusIds);

        return 'CASE WHEN assets.assigned_to IS NULL AND (assets.status_id IS NULL OR assets.status_id NOT IN ('.$deployableIds.')) THEN 1 ELSE 0 END';
    }

    private function warehouseCountExpression(string $locationColumn, string $quantityExpression = '1'): string
    {
        $locationIds = $this->warehouseLocationIds();
        if ($locationIds === []) {
            return '0';
        }

        $ids = implode(',', array_map('intval', $locationIds));

        return 'CASE WHEN '.$locationColumn.' IN ('.$ids.') THEN '.$quantityExpression.' ELSE 0 END';
    }

    private function applyCommonFilters(Builder $query, string $type, array $filters, bool $hasAggregateJoins = true): void
    {
        $table = match ($type) {
            'accessories' => 'accessories',
            'consumables' => 'consumables',
            'components' => 'components',
            'licenses' => 'licenses',
            default => 'assets',
        };

        if ($filters['category'] !== '') {
            if ($type === 'assets' && $hasAggregateJoins) {
                $query->where('inventory_models.category_id', $filters['category']);
            } elseif ($type === 'assets') {
                $query->whereHas('model', fn ($models) => $models->where('category_id', $filters['category']));
            } else {
                $query->where($table.'.category_id', $filters['category']);
            }
        }
        if ($filters['model'] !== '') {
            if ($type === 'assets') {
                $query->where('assets.model_id', $filters['model']);
            } elseif ($type !== 'cmdb') {
                $query->where($table.'.id', $filters['model']);
            }
        }
        if ($filters['supplier'] !== '') {
            $column = in_array($type, ['accessories', 'consumables', 'components'], true) ? 'default_supplier_id' : 'supplier_id';
            $query->where($table.'.'.$column, $filters['supplier']);
        }
        if ($filters['manufacturer'] !== '') {
            if ($type === 'assets' && ! $hasAggregateJoins) {
                $query->whereHas('model', fn ($models) => $models->where('manufacturer_id', $filters['manufacturer']));
            } else {
                $column = $type === 'assets' ? 'inventory_models.manufacturer_id' : $table.'.manufacturer_id';
                $query->where($column, $filters['manufacturer']);
            }
        }
    }

    private function inventoryRows(string $type, string $groupBy, array $filters): LengthAwarePaginator
    {
        if ($type === 'assets') {
            $query = Asset::query()->with(['model.category', 'model.manufacturer', 'supplier', 'status'])->select(['id', 'asset_tag', 'model_id', 'status_id', 'assigned_to', 'supplier_id', 'location_id']);
            $this->applyCommonFilters($query, $type, $filters, false);
            if ($filters['status'] !== '') {
                $query->where('status_id', $filters['status']);
            }
            $this->applyInventoryScope($query, $type);
            $this->applyGroupConstraint($query, $type, $groupBy, $filters['group']);

            return $query->paginate(30)->through(fn (Asset $asset): array => [
                'name' => $asset->asset_tag ?: trans('general.asset').' #'.$asset->id,
                'model' => $asset->model?->name ?? '—',
                'category' => $asset->model?->category?->name ?? '—',
                'supplier' => $asset->supplier?->name ?? trans('general.inventory_not_set'),
                'manufacturer' => $asset->model?->manufacturer?->name ?? trans('general.inventory_not_set'),
                'status' => $asset->status?->name ?? trans('general.inventory_unknown_status'),
                'total' => 1,
                'issued' => $asset->assigned_to ? 1 : 0,
                'remaining' => $this->isReadyForIssue($asset) ? 1 : 0,
                'unavailable' => ! $asset->assigned_to && ! $this->isReadyForIssue($asset) ? 1 : 0,
                'warehouse' => $this->isWarehouseLocation($asset->location_id) ? 1 : 0,
                'url' => Gate::allows('view', $asset) ? route('hardware.show', $asset->id) : null,
            ]);
        }

        if ($type === 'cmdb') {
            $query = $this->inventoryQuery('cmdb')->with('type')->withCount('assets');
            if ($filters['model'] !== '') {
                $query->where('type_id', $filters['model']);
            }
            if ($filters['status'] === 'linked') {
                $query->has('assets');
            } elseif ($filters['status'] === 'unlinked') {
                $query->doesntHave('assets');
            }
            $this->applyGroupConstraint($query, $type, $groupBy, $filters['group']);

            return $query->paginate(30)->through(fn (CmdbObject $item): array => [
                'name' => $item->name,
                'model' => $item->type?->name ?? '—',
                'category' => '—',
                'supplier' => '—',
                'manufacturer' => '—',
                'status' => $item->assets_count > 0 ? trans('general.inventory_linked') : trans('general.inventory_unlinked'),
                'total' => 1,
                'issued' => $item->assets_count > 0 ? 1 : 0,
                'remaining' => $item->assets_count > 0 ? 0 : 1,
                'unavailable' => 0,
                'warehouse' => null,
                'url' => Gate::allows('cmdb.view') ? route('cmdb.objects.show', $item) : null,
            ]);
        }

        $class = match ($type) {
            'licenses' => License::class,
            'accessories' => Accessory::class,
            'consumables' => Consumable::class,
            default => Component::class,
        };
        $query = match ($type) {
            'licenses' => $class::query()->with(['category', 'supplier', 'manufacturer'])->withCount([
                'licenseseats as issued_count' => function (Builder $seats): void {
                    $seats->withoutGlobalScope(new CompanyableChildScope)->where(fn (Builder $assigned) => $assigned->whereNotNull('assigned_to')->orWhereNotNull('asset_id'));
                    $this->scopeLicenseSeats($seats);
                },
                'licenseseats as available_count' => function (Builder $seats): void {
                    $seats->withoutGlobalScope(new CompanyableChildScope)->whereNull('assigned_to')->whereNull('asset_id')->where('unreassignable_seat', false);
                    $this->scopeLicenseSeats($seats);
                },
            ]),
            'accessories' => $class::query()->with(['category', 'defaultSupplier', 'manufacturer'])->withCount('checkouts as issued_count'),
            'consumables' => $class::query()->with(['category', 'defaultSupplier', 'manufacturer'])->withCount('users as issued_count'),
            default => $class::query()->with(['category', 'defaultSupplier', 'manufacturer'])->withSum('unconstrainedAssets as issued_count', 'components_assets.assigned_qty'),
        };
        $this->applyCommonFilters($query, $type, $filters, false);
        $this->applyStatusAndAvailability($query, $type, $filters);
        $this->applyInventoryScope($query, $type);
        $this->applyGroupConstraint($query, $type, $groupBy, $filters['group']);

        return $query->paginate(30)->through(function ($item) use ($type): array {
            if ($type === 'licenses') {
                $total = (int) $item->issued_count + (int) $item->available_count;
                $issued = (int) $item->issued_count;
                $remaining = (int) $item->available_count;
                $supplier = $item->supplier?->name;
                $warehouse = null;
            } else {
                $total = (int) $item->qty;
                $issued = min($total, (int) $item->issued_count);
                $remaining = max(0, $total - $issued);
                $supplier = $item->defaultSupplier?->name;
                $warehouse = $this->isWarehouseLocation($item->location_id) ? $remaining : 0;
            }

            return [
                'name' => $item->name,
                'model' => trim((string) ($item->model_number ?? '')) ?: $item->name,
                'category' => $item->category?->name ?? '—',
                'supplier' => $supplier ?? trans('general.inventory_not_set'),
                'manufacturer' => $item->manufacturer?->name ?? trans('general.inventory_not_set'),
                'status' => $remaining === 0 ? trans('general.inventory_no_stock') : ($remaining <= (int) ($item->min_amt ?? 0) ? trans('general.inventory_low_stock') : trans('general.inventory_available_status')),
                'total' => $total,
                'issued' => $issued,
                'remaining' => $remaining,
                'unavailable' => 0,
                'warehouse' => $warehouse,
                'url' => Gate::allows('view', $item) ? route($type.'.show', $item->id) : null,
            ];
        });
    }

    private function applyStatusAndAvailability(Builder $query, string $type, array $filters): void
    {
        if ($type === 'licenses') {
            $available = $this->licenseSeatCountExpression(false);
            if ($filters['status'] === 'available') {
                $query->whereRaw($available.' > 0');
            }
            if ($filters['status'] === 'empty') {
                $query->whereRaw($available.' = 0');
            }

            return;
        }

        $table = $type;
        if ($type === 'accessories') {
            $issued = '(SELECT COUNT(*) FROM accessories_checkout WHERE accessories_checkout.accessory_id = accessories.id)';
        } elseif ($type === 'consumables') {
            $issued = '(SELECT COUNT(*) FROM consumables_users WHERE consumables_users.consumable_id = consumables.id)';
        } else {
            $issued = '(SELECT COALESCE(SUM(components_assets.assigned_qty), 0) FROM components_assets WHERE components_assets.component_id = components.id)';
        }
        $remaining = '(CASE WHEN COALESCE('.$table.'.qty, 0) > '.$issued.' THEN COALESCE('.$table.'.qty, 0) - '.$issued.' ELSE 0 END)';

        if ($filters['status'] === 'available') {
            $query->whereRaw($remaining.' > COALESCE('.$table.'.min_amt, 0)');
        }
        if ($filters['status'] === 'low') {
            $query->whereRaw($remaining.' > 0 AND '.$remaining.' <= COALESCE('.$table.'.min_amt, 0)');
        }
        if ($filters['status'] === 'empty') {
            $query->whereRaw($remaining.' = 0');
        }
    }

    private function applyGroupConstraint(Builder $query, string $type, string $groupBy, ?string $groupValue): void
    {
        if ($groupValue === null) {
            return;
        }
        if ($type === 'cmdb') {
            if ($groupBy === 'model') {
                $groupValue === '-1' ? $query->whereNull('type_id') : $query->where('type_id', $groupValue);
            }

            return;
        }

        if ($groupValue === '-1') {
            if ($groupBy === 'category' && $type === 'assets') {
                $query->whereDoesntHave('model.category');
            } elseif ($groupBy === 'category') {
                $query->whereNull($type.'.category_id');
            } elseif ($groupBy === 'supplier') {
                $query->whereNull(in_array($type, ['accessories', 'consumables', 'components'], true) ? $type.'.default_supplier_id' : $type.'.supplier_id');
            } elseif ($groupBy === 'manufacturer' && $type === 'assets') {
                $query->whereDoesntHave('model.manufacturer');
            } elseif ($groupBy === 'manufacturer') {
                $query->whereNull($type.'.manufacturer_id');
            }

            return;
        }

        if ($groupBy === 'category') {
            $type === 'assets'
                ? $query->whereHas('model', fn ($models) => $models->where('category_id', $groupValue))
                : $query->where('category_id', $groupValue);
        } elseif ($groupBy === 'model') {
            $query->where($type === 'assets' ? 'model_id' : ($type === 'cmdb' ? 'type_id' : 'id'), $groupValue);
        } elseif ($groupBy === 'supplier') {
            $column = in_array($type, ['accessories', 'consumables', 'components'], true) ? 'default_supplier_id' : 'supplier_id';
            $query->where($column, $groupValue);
        } elseif ($groupBy === 'manufacturer') {
            $type === 'assets'
                ? $query->whereHas('model', fn ($models) => $models->where('manufacturer_id', $groupValue))
                : $query->where('manufacturer_id', $groupValue);
        }
    }
}
