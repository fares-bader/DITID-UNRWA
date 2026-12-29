<?php

namespace App\Policies;

use App\Models\Location;
use App\Models\User;
use App\Models\WarehouseTransfer;
use Illuminate\Database\Eloquent\Builder;

class WarehouseTransferPolicy
{
    public function viewAll(User $user): bool
    {
        return $user->hasAccess('admin') || $user->hasAccess('warehouse_transfers.view_all');
    }

    public function view(User $user, ?WarehouseTransfer $transfer = null): bool
    {
        if ($this->viewAll($user)) {
            return true;
        }
        if ($transfer) {
            return $this->canAccessWarehouse($user, $transfer->source_location_id)
                || $this->canAccessWarehouse($user, $transfer->destination_location_id);
        }

        return $this->warehouseIds($user) !== [];
    }

    /** @return list<int> */
    public function warehouseIds(User $user): array
    {
        $hasScopedPermission = $user->hasAccess('warehouse_transfers.view')
            || $user->hasAccess('warehouse_transfers.create')
            || $user->hasAccess('warehouse_transfers.approve')
            || $user->hasAccess('warehouse_transfers.reject');

        return Location::query()->where('is_warehouse', true)
            ->where(function ($query) use ($user, $hasScopedPermission): void {
                $query->where('manager_id', $user->id);
                if ($hasScopedPermission) {
                    $query->orWhereIn('id', $user->inventoryDashboardWarehouseGrants()->select('locations.id'));
                }
            })->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    private function canAccessWarehouse(User $user, int $id): bool
    {
        return in_array($id, $this->warehouseIds($user), true);
    }

    public function create(User $user, ?Location $source = null): bool
    {
        if ($user->hasAccess('admin')) {
            return true;
        }
        if ($source) {
            return $source->is_warehouse && $this->canAccessWarehouse($user, (int) $source->id)
                && ((int) $source->manager_id === (int) $user->id || $user->hasAccess('warehouse_transfers.create'));
        }

        return $user->managedLocations()->where('is_warehouse', true)->exists()
            || ($user->hasAccess('warehouse_transfers.create') && $this->warehouseIds($user) !== []);
    }

    public function approve(User $user, WarehouseTransfer $transfer): bool
    {
        return $this->review($user, $transfer, 'warehouse_transfers.approve');
    }

    public function reject(User $user, WarehouseTransfer $transfer): bool
    {
        return $this->review($user, $transfer, 'warehouse_transfers.reject');
    }

    public function cancel(User $user, WarehouseTransfer $transfer): bool
    {
        if ($user->hasAccess('admin')) {
            return true;
        }

        $source = $transfer->sourceLocation;

        return $source?->is_warehouse && $this->canAccessWarehouse($user, (int) $source->id)
            && ((int) $source->manager_id === (int) $user->id
                || ((int) $transfer->requested_by === (int) $user->id && $this->create($user, $source)));
    }

    public function reviewable(User $user): Builder
    {
        $query = WarehouseTransfer::query()->where('status', WarehouseTransfer::STATUS_PENDING);
        if ($user->hasAccess('admin')) {
            return $query;
        }

        $destinations = Location::query()->where('is_warehouse', true);
        if ($user->hasAccess('warehouse_transfers.approve') || $user->hasAccess('warehouse_transfers.reject')) {
            $destinations->whereIn('id', $this->warehouseIds($user));
        } else {
            $destinations->where('manager_id', $user->id);
        }

        return $query->whereIn('destination_location_id', $destinations->select('locations.id'));
    }

    private function review(User $user, WarehouseTransfer $transfer, string $permission): bool
    {
        if ($user->hasAccess('admin')) {
            return true;
        }
        $destination = $transfer->destinationLocation;

        return $destination?->is_warehouse
            && $this->canAccessWarehouse($user, (int) $destination->id)
            && ((int) $destination->manager_id === (int) $user->id || $user->hasAccess($permission));
    }
}
