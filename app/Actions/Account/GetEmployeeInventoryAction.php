<?php

namespace App\Actions\Account;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\Component;
use App\Models\License;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

class GetEmployeeInventoryAction
{
    /**
     * @return Collection<int, array{key:string,type:string,group:string,parent:?Asset,name:string,description:string,tag:?string,serial:?string,quantity:int,date:?string}>
     */
    public static function run(User $employee, User $viewer): Collection
    {
        $relations = [
            'assets' => fn (Relation $query) => $query->withoutTrashed()->assetsForShow(),
            'assets.model.category',
            'accessories' => fn (Relation $query) => $query->withoutTrashed(),
            'consumables' => fn (Relation $query) => $query->withoutTrashed(),
            'licenses' => fn (Relation $query) => $query->wherePivotNull('deleted_at')->wherePivotNull('asset_id'),
            'licenses.category',
            'accessories.category',
            'consumables.category',
        ];
        if (Setting::getSettings()->show_assigned_assets) {
            if ($viewer->can('view', Asset::class)) {
                $relations['assets.assignedAssets'] = fn (Relation $query) => $query->withoutTrashed()->assetsForShow();
                $relations[] = 'assets.assignedAssets.model.category';
            }
            if ($viewer->can('view', Component::class)) {
                $relations[] = 'assets.components.category';
            }
            if ($viewer->can('view', Accessory::class)) {
                $relations[] = 'assets.assignedAccessories.accessory.category';
            }
            if ($viewer->can('view', License::class)) {
                $relations[] = 'assets.licenseseats.license.category';
            }
        }
        $employee->load($relations);
        $rows = collect();
        foreach (['assets', 'accessories', 'consumables', 'licenses'] as $type) {
            foreach ($employee->{$type} as $item) {
                $rows->push(self::row($type, $item, $item->pivot->id ?? $item->id));
            }
        }
        foreach ($employee->assets as $asset) {
            foreach ($asset->getRelations()['assignedAssets'] ?? [] as $child) {
                $rows->push(self::row('assets', $child, $child->id, $asset));
            }
            foreach ($asset->getRelations()['components'] ?? [] as $component) {
                $rows->push(self::row('components', $component, $component->pivot->id, $asset));
            }
            foreach ($asset->getRelations()['assignedAccessories'] ?? [] as $checkout) {
                if ($checkout->accessory) {
                    $rows->push(self::row('accessories', $checkout->accessory, $checkout->id, $asset, $checkout->created_at));
                }
            }
            foreach ($asset->getRelations()['licenseseats'] ?? [] as $seat) {
                if ($seat->license) {
                    $rows->push(self::row('licenses', $seat->license, $seat->id, $asset));
                }
            }
        }

        return $rows;
    }

    private static function row(string $type, Model $item, int $id, ?Asset $parent = null, ?string $date = null): array
    {
        $isAsset = $item instanceof Asset;
        $name = $item->name ?: ($isAsset ? $item->model?->name : null);
        $description = $isAsset ? [$item->model?->name, $item->model?->category?->name] : [$item->model_number, $item->category?->name];

        return [
            'key' => $type.'-'.$id,
            'group' => $parent ? 'device-'.$parent->id : $type,
            'parent' => $parent,
            'type' => $type,
            'name' => $name ?: ($item->asset_tag ?: trans('portal.unavailable')),
            'description' => implode(' · ', array_diff(array_filter($description), [$name])),
            'tag' => $isAsset ? $item->asset_tag : null,
            'serial' => $isAsset || $item instanceof Component ? $item->serial : null,
            'quantity' => $item instanceof Component ? (int) $item->pivot->assigned_qty : 1,
            'date' => $item instanceof License ? null : ($date ?? ($isAsset ? $item->last_checkout : ($item->pivot->created_at ?? null))),
        ];
    }
}
