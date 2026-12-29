<?php

namespace App\Actions\WarehouseStocktakes;

use App\Models\User;
use App\Models\WarehouseStocktake;
use App\Models\WarehouseStocktakeItem;

class RecordStocktakeCountAction
{
    /**
     * The caller holds the session and item locks and checks the submitted version.
     *
     * @param  array{operation_id: string, photo_path: ?string, metadata: array{fingerprint: string, version: int}}|array{}  $mobile
     */
    public static function run(WarehouseStocktake $stocktake, WarehouseStocktakeItem $item, User $actor, int $quantity, ?string $note, array $mobile = []): void
    {
        $old = $item->counted_quantity;
        $item->update([
            'counted_quantity' => $quantity, 'counted_by' => $actor->id,
            'counted_at' => now(), 'note' => $note, 'version' => $item->version + 1,
        ]);

        LogWarehouseStocktakeAction::run($stocktake, $actor, 'counted', $item, $old, $note, $mobile);
    }
}
