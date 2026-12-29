<?php

namespace App\Actions\Cmdb;

use App\Models\Accessory;
use App\Models\AccessoryCheckout;
use App\Models\Asset;
use App\Models\CmdbObject;
use App\Models\Component;
use App\Models\ComponentAssignment;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class QueryRackDevicesAction
{
    /** For accessories and components each device ID identifies a checkout, not the stock record. */
    public static function run(string $kind, int $site, bool $available = false, string $search = '', ?int $parentAsset = null): Builder
    {
        $assets = Asset::forCmdb()->whereRaw('COALESCE(NULLIF(assets.location_id, 0), assets.rtd_location_id) = ?', [$site]);
        $checked = (clone $assets)->where('assigned_to', '>', 0)->whereIn('assigned_type', [User::class, Asset::class, Location::class]);
        if ($available && $kind === 'asset') {
            $checked->whereNotIn('assets.id', DB::table('cmdb_rack_mounts')->whereNotNull('physical_asset_id')->select('physical_asset_id'));
        }
        $like = '%'.$search.'%';
        if ($kind === 'asset') {
            return ($available ? $checked : $assets)->select(['assets.id', 'name', 'asset_tag', 'status_id', 'model_id', 'serial', 'location_id', 'rtd_location_id', 'assigned_type', 'assigned_to', 'company_id'])
                ->with(['model:id,name', 'status', 'assignedTo'])
                ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('asset_tag', 'like', $like)->orWhere('serial', 'like', $like)));
        }
        $occupied = DB::table('cmdb_rack_mounts')->where('kind', $kind)->select('device_id');
        if ($kind === 'object') {
            $ids = $checked->when($parentAsset !== null, fn (Builder $q) => $q->whereKey($parentAsset))->select('assets.id');

            return CmdbObject::whereRaw('COALESCE(sublocation_id, location_id) = ?', [$site])
                ->whereHas('type', fn (Builder $q) => $q->where('is_service', false))
                ->with(['type:id,name', 'assets' => fn ($relation) => $relation->whereIn('assets.id', $ids)->select(['assets.id', 'asset_tag', 'serial', 'name'])])
                ->when($available, fn (Builder $q) => $q->whereNotIn('id', $occupied)->whereHas('assets', fn (Builder $a) => $a->whereIn('assets.id', $ids)))
                ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('name', 'like', $like)
                    ->orWhereHas('assets', fn (Builder $a) => $a->whereIn('assets.id', $ids)->where(fn (Builder $a) => $a->where('asset_tag', 'like', $like)->orWhere('serial', 'like', $like)))));
        }
        if ($kind === 'component') {
            $count = DB::table('cmdb_rack_mounts')->where('kind', 'component')->whereColumn('device_id', 'components_assets.id')->selectRaw('COUNT(*)');

            return ComponentAssignment::query()
                ->joinSub(Component::select(['id', 'name', 'model_number', 'serial']), 'stock', 'stock.id', '=', 'components_assets.component_id')
                ->joinSub($assets->select(['id', 'asset_tag']), 'host', 'host.id', '=', 'components_assets.asset_id')
                ->select(['components_assets.*', 'stock.name', 'stock.model_number', 'stock.serial', 'host.asset_tag'])
                ->selectSub($count, 'mounted_count')->where('components_assets.assigned_qty', '>', 0)
                ->when($parentAsset !== null, fn (Builder $q) => $q->where('components_assets.asset_id', $parentAsset))
                ->when($available, fn (Builder $q) => $q->whereRaw('components_assets.assigned_qty > ('.$count->toSql().')', $count->getBindings()))
                ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('stock.name', 'like', $like)->orWhere('stock.model_number', 'like', $like)
                    ->orWhere('stock.serial', 'like', $like)->orWhere('host.asset_tag', 'like', $like)));
        }

        return AccessoryCheckout::query()
            ->joinSub(Accessory::select(['id', 'name', 'model_number']), 'stock', 'stock.id', '=', 'accessories_checkout.accessory_id')
            ->select(['accessories_checkout.*', 'stock.name', 'stock.model_number'])
            ->where(function (Builder $q) use ($site, $assets): void {
                $q->where(['assigned_type' => Location::class, 'assigned_to' => $site])
                    ->orWhere(fn (Builder $q) => $q->where('assigned_type', Asset::class)->whereIn('assigned_to', $assets->select('assets.id')))
                    ->orWhere(fn (Builder $q) => $q->where('assigned_type', User::class)->whereIn('assigned_to', User::where('location_id', $site)->select('users.id')));
            })
            ->when($available, fn (Builder $q) => $q->whereNotIn('accessories_checkout.id', $occupied))
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('stock.name', 'like', $like)->orWhere('stock.model_number', 'like', $like)));
    }
}
