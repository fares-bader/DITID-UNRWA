<?php

namespace App\Models\Traits;

use App\Models\WarehouseTransfer;
use App\Models\WarehouseTransferItem;
use Illuminate\Database\Eloquent\Builder;

trait HasTransferReservations
{
    public function transferReservedQuantity(): int
    {
        if (! $this->exists) {
            return 0;
        }

        return (int) WarehouseTransferItem::query()
            ->join('warehouse_transfers', 'warehouse_transfers.id', '=', 'warehouse_transfer_items.warehouse_transfer_id')
            ->where('warehouse_transfers.status', WarehouseTransfer::STATUS_PENDING)
            ->where('item_type', static::class)->where('item_id', $this->getKey())
            ->when($this->getConnection()->transactionLevel() > 0, fn (Builder $query) => $query->lockForUpdate())
            ->get(['warehouse_transfer_items.quantity'])->sum('quantity');
    }

    public function scopeWithoutTransferReservations(Builder $query): Builder
    {
        return $query->whereNotExists(function ($reservations): void {
            $reservations->selectRaw('1')->from('warehouse_transfer_items')
                ->join('warehouse_transfers', 'warehouse_transfers.id', '=', 'warehouse_transfer_items.warehouse_transfer_id')
                ->whereColumn('warehouse_transfer_items.item_id', $this->qualifyColumn('id'))
                ->where('warehouse_transfer_items.item_type', static::class)
                ->where('warehouse_transfers.status', WarehouseTransfer::STATUS_PENDING);
        });
    }
}
