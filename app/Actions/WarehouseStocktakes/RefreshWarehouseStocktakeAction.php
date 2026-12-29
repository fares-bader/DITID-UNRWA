<?php

namespace App\Actions\WarehouseStocktakes;

use App\Models\WarehouseStocktake;

class RefreshWarehouseStocktakeAction
{
    public static function run(WarehouseStocktake $stocktake): void
    {
        $current = collect(SnapshotWarehouseStockAction::run($stocktake->warehouse))->keyBy('item_key');
        $stocktake->items()->orderBy('id')->chunkById(250, function ($items) use (&$current): void {
            foreach ($items as $item) {
                if ($item->item_id === null) {
                    continue;
                }
                $row = $current->pull($item->item_key);
                $fingerprint = $row['initial_fingerprint'] ?? null;
                $item->update([
                    'current_quantity' => $row['expected_quantity'] ?? 0,
                    'closing_snapshot' => $row['snapshot'] ?? ['unavailable_in_warehouse' => true],
                    'stock_changed' => $item->stock_changed || $fingerprint !== $item->initial_fingerprint,
                ]);
            }
        });
        foreach ($current as $row) {
            $stocktake->items()->create(array_merge($row, [
                'expected_quantity' => 0, 'current_quantity' => $row['expected_quantity'],
                'counted_quantity' => null, 'stock_changed' => true, 'initial_fingerprint' => null,
                'closing_snapshot' => $row['snapshot'],
            ]));
        }
    }
}
