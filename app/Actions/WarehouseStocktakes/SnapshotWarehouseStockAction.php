<?php

namespace App\Actions\WarehouseStocktakes;

use App\Models\Accessory;
use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\CompanyableChildScope;
use App\Models\CompanyableScope;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\License;
use App\Models\LicenseSeat;
use App\Models\Location;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SnapshotWarehouseStockAction
{
    /** @return list<array<string, mixed>> */
    public static function run(Location $warehouse): array
    {
        $locationIds = self::locationIds($warehouse);
        $lines = [];

        $assets = Asset::withoutGlobalScope(new CompanyableScope)->whereIn('location_id', $locationIds)->whereNull('assigned_to')
            ->addSelect(['last_activity_id' => Actionlog::selectRaw('MAX(id)')->where('item_type', Asset::class)->whereColumn('item_id', 'assets.id')])
            ->with(['model.category', 'model.fieldset.fields', 'status'])->get();
        foreach ($assets as $asset) {
            $locators = [];
            foreach ($asset->model?->fieldset?->fields ?? [] as $field) {
                if (! $field->field_encrypted && str_contains(strtolower($field->name), 'locator')) {
                    $locators[strtolower($field->name)] = $asset->{$field->db_column};
                }
            }
            $lines[] = self::line('assets', $asset->id, $asset->name ?: $asset->model?->name ?: '—', 1, [
                'asset_tag' => $asset->asset_tag, 'serial' => $asset->serial, 'model' => $asset->model?->name,
                'category' => $asset->model?->category?->name, 'status' => $asset->status?->name,
                'assigned_to' => $asset->assigned_to, 'assigned_type' => $asset->assigned_type,
                'location_id' => $asset->location_id, 'locators' => $locators, 'last_activity_id' => $asset->last_activity_id,
            ]);
        }

        foreach ([
            'accessories' => [Accessory::class, 'checkouts as checkouts_count'],
            'consumables' => [Consumable::class, 'users as users_count'],
            'components' => [Component::class, 'unconstrainedAssets as assigned_assets_count'],
        ] as $type => [$modelClass, $countRelation]) {
            $query = $modelClass::withoutGlobalScope(new CompanyableScope)->whereIn('location_id', $locationIds)->with('category');
            $query->addSelect(['last_activity_id' => Actionlog::selectRaw('MAX(id)')->where('item_type', $modelClass)->whereColumn('item_id', $query->getModel()->qualifyColumn('id'))]);
            $type === 'components'
                ? $query->withSum('unconstrainedAssets as assigned_quantity', 'components_assets.assigned_qty')
                : $query->withCount($countRelation);
            foreach ($query->orderBy('name')->orderBy('id')->get() as $item) {
                $issued = match ($type) {
                    'accessories' => (int) $item->checkouts_count,
                    'consumables' => (int) $item->users_count,
                    default => (int) $item->assigned_quantity,
                };
                $remaining = max(0, (int) $item->qty - $issued);
                if ($remaining < 1) {
                    continue;
                }
                $lines[] = self::line($type, $item->id, $item->name, $remaining, [
                    'name' => $item->name, 'model_number' => $item->model_number, 'category' => $item->category?->name,
                    'qty' => (int) $item->qty, 'issued' => $issued, 'location_id' => $item->location_id, 'last_activity_id' => $item->last_activity_id,
                ]);
            }
        }

        $seats = LicenseSeat::withoutGlobalScope(new CompanyableChildScope)
            ->whereNull('assigned_to')->whereNull('asset_id')->where('unreassignable_seat', false)
            ->whereIn('location_id', $locationIds)
            ->with(['license' => function (BelongsTo $license): void {
                $license->withoutGlobalScope(new CompanyableScope)->with('category');
            }])
            ->orderBy('license_id')->orderBy('id')->get();
        $licenseActivity = Actionlog::where('item_type', License::class)->whereIn('item_id', $seats->pluck('license_id')->unique())->groupBy('item_id')->selectRaw('item_id, MAX(id) as activity_id')->pluck('activity_id', 'item_id');
        foreach ($seats->groupBy('license_id') as $licenseId => $licenseSeats) {
            $license = $licenseSeats->first()->license;
            if (! $license) {
                continue;
            }
            $lines[] = self::line('licenses', (int) $licenseId, $license->name,
                $licenseSeats->count(), ['name' => $license->name, 'category' => $license->category?->name,
                    'seat_ids' => $licenseSeats->pluck('id')->all(), 'last_activity_id' => $licenseActivity[$licenseId] ?? null,
                    'expiration_date' => $license->expiration_date?->toDateString()]);
        }

        return $lines;
    }

    /** @param array<string, mixed> $snapshot
     * @return array<string, mixed>
     */
    private static function line(string $type, int $id, string $name, int $quantity, array $snapshot): array
    {
        return [
            'item_type' => $type, 'item_id' => $id, 'item_key' => $type.':'.$id, 'name' => $name,
            'asset_tag' => $snapshot['asset_tag'] ?? null, 'serial' => $snapshot['serial'] ?? null,
            'expected_quantity' => $quantity, 'current_quantity' => $quantity, 'counted_quantity' => null, 'countable' => true,
            'initial_fingerprint' => hash('sha256', json_encode($snapshot) ?: ''), 'snapshot' => $snapshot,
        ];
    }

    /** @return list<int> */
    private static function locationIds(Location $warehouse): array
    {
        $locations = Location::withoutGlobalScope(new CompanyableScope)->get(['id', 'parent_id', 'is_warehouse']);
        $ids = [(int) $warehouse->id];
        for ($index = 0; $index < count($ids); $index++) {
            foreach ($locations->where('parent_id', $ids[$index]) as $child) {
                if (! $child->is_warehouse && ! in_array((int) $child->id, $ids, true)) {
                    $ids[] = (int) $child->id;
                }
            }
        }

        return $ids;
    }
}
