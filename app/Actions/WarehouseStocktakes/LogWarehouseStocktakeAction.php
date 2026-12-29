<?php

namespace App\Actions\WarehouseStocktakes;

use App\Models\Actionlog;
use App\Models\Location;
use App\Models\User;
use App\Models\WarehouseStocktake;
use App\Models\WarehouseStocktakeItem;

class LogWarehouseStocktakeAction
{
    /** @param array{operation_id: string, photo_path: ?string, metadata: array{fingerprint: string, version: int}}|array{} $mobile */
    public static function run(WarehouseStocktake $stocktake, User $actor, string $event, ?WarehouseStocktakeItem $item = null, ?int $oldQuantity = null, ?string $note = null, array $mobile = []): void
    {
        $stocktake->events()->create([
            'warehouse_stocktake_item_id' => $item?->id, 'actor_id' => $actor->id, 'event_type' => $event,
            'old_quantity' => $oldQuantity, 'new_quantity' => $item?->counted_quantity, 'note' => $note,
        ] + $mobile);
        if ($item === null) {
            $log = new Actionlog([
                'item_type' => Location::class, 'item_id' => $stocktake->location_id,
                'created_by' => $actor->id, 'note' => trans('stocktakes.title').' #'.$stocktake->id,
            ]);
            $log->log_meta = json_encode(['warehouse_stocktake_id' => $stocktake->id, 'stocktake_event' => $event, 'status' => $stocktake->status]);
            $log->logaction('update');
        }

    }
}
