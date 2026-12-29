<?php

namespace App\Actions\WarehouseStocktakes;

use App\Models\Accessory;
use App\Models\Actionlog;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Location;
use App\Models\User;
use App\Models\WarehouseStocktake;
use App\Models\WarehouseStocktakeItem;
use DomainException;
use Illuminate\Validation\ValidationException;

class ReconcileWarehouseStocktakeAction
{
    private const MODELS = [
        'accessories' => Accessory::class,
        'consumables' => Consumable::class,
        'components' => Component::class,
    ];

    /**
     * The controller locks the approved report before applying a preview.
     *
     * @return array{rows: array, eligible: int, preview: string, event: ?\App\Models\WarehouseStocktakeEvent}
     */
    public static function run(WarehouseStocktake $stocktake, ?User $actor = null, ?string $reason = null, ?string $preview = null): array
    {
        $apply = $actor !== null;
        $event = $stocktake->events()->where('event_type', 'reconciled')->with('actor')->first();
        if ($apply && $event) {
            throw ValidationException::withMessages(['preview' => trans('stocktakes.already_applied')]);
        }

        $lines = $stocktake->items()->whereNotNull('counted_quantity')
            ->whereColumn('counted_quantity', '!=', 'expected_quantity')->orderBy('id')->get();
        $rows = [];
        $eligible = [];
        $decisions = $event?->metadata ?? [];
        $locations = [];
        foreach ($lines as $line) {
            $delta = $line->counted_quantity - $line->expected_quantity;
            $model = self::MODELS[$line->item_type] ?? null;
            if (! $event) {
                $decision = match (true) {
                    ! $line->item_id => 'unregistered',
                    ! $model => 'individual',
                    $line->stock_changed || $line->expected_quantity !== $line->current_quantity => 'movement',
                    default => 'eligible',
                };
                if ($decision === 'eligible') {
                    $query = $model::whereKey($line->item_id);
                    $item = ($apply ? $query->lockForUpdate() : $query)->first();
                    if (! $item || ! self::unchanged($item, $line, $stocktake, $locations, $apply)) {
                        $decision = 'movement';
                    } elseif ($line->counted_quantity < $item->transferReservedQuantity()) {
                        $decision = 'reserved';
                    } else {
                        $eligible[$line->id] = $item;
                    }
                }
                $decisions[$line->id] = $decision;
            }
            $rows[] = ['line' => $line, 'delta' => $delta, 'decision' => $decisions[$line->id]];
        }

        $token = hash('sha256', json_encode([$stocktake->id, $decisions], JSON_THROW_ON_ERROR));
        if ($apply) {
            if (! $eligible || ! hash_equals($token, (string) $preview)) {
                throw ValidationException::withMessages(['preview' => trans('stocktakes.review_again')]);
            }

            $event = $stocktake->events()->create([
                'event_type' => 'reconciled', 'actor_id' => $actor->id, 'note' => $reason, 'metadata' => $decisions,
            ]);
            $note = trans('stocktakes.movement_note', ['id' => $stocktake->id, 'event' => $event->id]).' — '.$reason;
            foreach ($rows as $row) {
                $line = $row['line'];
                if (isset($eligible[$line->id])) {
                    try {
                        $eligible[$line->id]->adjustQuantity($row['delta'], $note);
                    } catch (DomainException) {
                        throw ValidationException::withMessages(['preview' => $line->name.' — '.trans('stocktakes.review_again')]);
                    }
                }
            }
        }

        return ['rows' => $rows, 'eligible' => count($eligible), 'preview' => $token, 'event' => $event];
    }

    /** @param array<int, Location|null> $locations */
    private static function unchanged(Accessory|Consumable|Component $item, WarehouseStocktakeItem $line, WarehouseStocktake $stocktake, array &$locations, bool $apply): bool
    {
        $snapshot = $line->snapshot;
        $id = (int) $item->location_id;
        if (! $id || $id !== (int) ($snapshot['location_id'] ?? 0) || (int) $item->qty !== (int) ($snapshot['qty'] ?? -1)) {
            return false;
        }
        $visited = [];
        while ($id && ! isset($visited[$id])) {
            $visited[$id] = true;
            $query = Location::whereKey($id);
            $location = $locations[$id] ??= ($apply ? $query->lockForUpdate() : $query)->first();
            if (! $location || $location->is_warehouse) {
                break;
            }
            $id = (int) $location->parent_id;
        }
        if ($id !== $stocktake->location_id || ! $location?->is_warehouse) {
            return false;
        }

        $logs = Actionlog::where('item_type', $item::class)->where('item_id', $item->id)->latest('id');
        $latest = ($apply ? $logs->lockForUpdate() : $logs)->value('id');

        return (int) $latest === (int) ($snapshot['last_activity_id'] ?? 0)
            && $item->numRemaining() + $item->transferReservedQuantity() === $line->expected_quantity;
    }
}
