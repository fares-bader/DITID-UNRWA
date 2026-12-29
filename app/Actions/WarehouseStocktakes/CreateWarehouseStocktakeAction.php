<?php

namespace App\Actions\WarehouseStocktakes;

use App\Models\Location;
use App\Models\User;
use App\Models\WarehouseStocktake;
use App\Models\WarehouseStocktakeItem;
use App\Policies\WarehouseStocktakePolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateWarehouseStocktakeAction
{
    public static function run(Location $warehouse, User $actor, string $title, ?string $note): WarehouseStocktake
    {
        return DB::transaction(function () use ($warehouse, $actor, $title, $note): WarehouseStocktake {
            $warehouse = Location::whereKey($warehouse->id)->lockForUpdate()->firstOrFail();
            abort_unless(app(WarehouseStocktakePolicy::class)->create($actor, $warehouse), 403);
            if (WarehouseStocktake::where('location_id', $warehouse->id)->whereIn('status', [WarehouseStocktake::OPEN, WarehouseStocktake::SUBMITTED])->exists()) {
                throw ValidationException::withMessages(['location_id' => trans('stocktakes.active_exists')]);
            }
            $stocktake = WarehouseStocktake::create([
                'location_id' => $warehouse->id, 'warehouse_name' => $warehouse->name, 'title' => $title,
                'status' => WarehouseStocktake::OPEN, 'created_by' => $actor->id, 'note' => $note,
            ]);
            $now = now();
            $rows = array_map(function (array $row) use ($stocktake, $now): array {
                $row['snapshot'] = json_encode($row['snapshot']);

                return $row + ['warehouse_stocktake_id' => $stocktake->id, 'created_at' => $now, 'updated_at' => $now];
            }, SnapshotWarehouseStockAction::run($warehouse));
            foreach (array_chunk($rows, 250) as $chunk) {
                WarehouseStocktakeItem::insert($chunk);
            }
            LogWarehouseStocktakeAction::run($stocktake, $actor, 'created');

            return $stocktake;
        }, 3);
    }
}
