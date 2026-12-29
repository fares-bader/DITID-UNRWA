<?php

namespace App\Policies;

use App\Models\Location;
use App\Models\User;
use App\Models\WarehouseStocktake;
use Illuminate\Database\Eloquent\Builder;

class WarehouseStocktakePolicy
{
    public function warehouses(User $user, string $permission = 'view'): Builder
    {
        return Location::query()->where('is_warehouse', true)
            ->when(! $user->hasAccess('admin'), function (Builder $query) use ($user, $permission): void {
                $query->where(function (Builder $warehouses) use ($user, $permission): void {
                    $warehouses->where('manager_id', $user->id);
                    $hasPermission = $permission === 'view'
                        ? collect(['view', 'create', 'count', 'approve', 'reconcile'])->contains(fn (string $action): bool => $user->hasAccess('warehouse_stocktakes.'.$action))
                        : $user->hasAccess('warehouse_stocktakes.'.$permission);
                    if ($hasPermission) {
                        $warehouses->orWhereIn('id', $user->inventoryDashboardWarehouseGrants()->select('locations.id'));
                    }
                });
            });
    }

    public function view(User $user, ?WarehouseStocktake $stocktake = null): bool
    {
        $query = $this->warehouses($user);
        if ($stocktake) {
            return $user->hasAccess('admin') || $query->whereKey($stocktake->location_id)->exists();
        }

        return $user->hasAccess('admin') || $query->exists();
    }

    public function create(User $user, ?Location $warehouse = null): bool
    {
        $query = $this->warehouses($user, 'create');

        return $warehouse ? $warehouse->is_warehouse && $query->whereKey($warehouse->id)->exists()
            : ($user->hasAccess('admin') || $query->exists());
    }

    public function count(User $user, WarehouseStocktake $stocktake): bool
    {
        return $this->view($user, $stocktake)
            && $this->warehouses($user, 'count')->whereKey($stocktake->location_id)->exists();
    }

    public function approve(User $user, WarehouseStocktake $stocktake): bool
    {
        return $this->view($user, $stocktake)
            && $this->warehouses($user, 'approve')->whereKey($stocktake->location_id)->exists();
    }

    public function reconcile(User $user, WarehouseStocktake $stocktake): bool
    {
        return ($user->hasAccess('admin') || $user->hasAccess('warehouse_stocktakes.reconcile'))
            && $this->warehouses($user, 'reconcile')->whereKey($stocktake->location_id)->exists();
    }

    public function cancel(User $user, WarehouseStocktake $stocktake): bool
    {
        return $this->approve($user, $stocktake)
            || ($stocktake->created_by === (int) $user->id && $this->view($user, $stocktake)
                && $this->warehouses($user, 'create')->whereKey($stocktake->location_id)->exists());
    }
}
