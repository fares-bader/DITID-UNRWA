<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCmdbRackRequest;
use App\Models\Asset;
use App\Models\Location;
use App\Policies\CmdbPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CmdbRackController extends Controller
{
    private function locations(): Collection
    {
        $allowed = app(CmdbPolicy::class)->locationIds(auth()->user());

        return Location::when($allowed !== null, fn (Builder $q) => $q->whereKey($allowed))
            ->orderBy('name')->get(['id', 'name'])->keyBy('id');
    }

    private function kinds(): array
    {
        $kinds = ['object' => 'CMDB'];
        foreach (['asset' => Asset::class, 'component' => \App\Models\Component::class, 'accessory' => \App\Models\Accessory::class] as $kind => $model) {
            if (auth()->user()->can('index', $model)) {
                $kinds[$kind] = trans('general.'.($kind === 'accessory' ? 'accessories' : $kind.'s'));
            }
        }

        return $kinds;
    }

    private function devices(string $kind, int $site, bool $available = false, string $search = '', ?int $parentAsset = null): Builder
    {
        abort_unless(isset($this->kinds()[$kind]), 403);

        return \App\Actions\Cmdb\QueryRackDevicesAction::run($kind, $site, $available, $search, $parentAsset);
    }

    private function inventory(Collection $mounts, int $site): array
    {
        $devices = [];
        foreach (['asset', 'object', 'component', 'accessory'] as $kind) {
            $ids = $mounts->where('kind', $kind)->pluck('device_id');
            $devices[$kind] = $ids->isEmpty() || ! isset($this->kinds()[$kind]) ? collect() : $this->devices($kind, $site)->whereKey($ids->all())->get()->keyBy('id');
        }
        foreach ($mounts as $row) {
            $row->device = $devices[$row->kind]->get($row->device_id);
            $row->top = $row->start_u + $row->height_u - 1;
            $row->label = $row->device ? ($row->custom_name ?: ($row->kind === 'asset' ? $row->device->asset_tag.' · '.$row->device->name : $row->device->name)) : trans('cmdb.unavailable_device');
            $row->info = $row->device ? implode(' · ', array_filter([$row->device->name, $row->device->asset_tag, $row->device->serial, $row->device->model_number])) : '';
            if (! $row->device) {
                $row->custom_name = $row->manifest = $row->notes = null;
            }
            if ($row->device && $row->kind === 'asset') {
                $row->info .= ' · '.($row->device->model?->name ?? '');
            }
            if ($row->device && $row->kind === 'object') {
                $physical = $row->device->assets->firstWhere('id', ($mounts->firstWhere('id', $row->parent_mount_id)?->device_id ?? $row->physical_asset_id));
                $row->info .= ' · '.($physical?->asset_tag ?? '').' · '.($physical?->serial ?? '');
            }
            if ($row->device && in_array($row->kind, ['component', 'accessory'], true)) {
                $row->info .= ' · '.trans('general.checked_out').' #'.$row->device_id;
                if ($row->kind === 'component') {
                    $row->info .= ' · '.trans('general.quantity').' '.$row->device->assigned_qty.' · #'.$row->piece;
                }
            }
            $row->color = '#3088b8';
            $row->status = $row->kind === 'object' ? trans('cmdb.'.($row->device?->operational_status ?: 'unknown')) : trans('general.checked_out');
            $review = ! $row->device || match ($row->kind) {
                'asset' => ! $row->device->assigned_to || ! $row->device->assigned_type,
                'object' => ! $row->parent_mount_id || ! $row->device->assets->contains('id', $mounts->firstWhere('id', $row->parent_mount_id)?->device_id),
                'component' => ! $row->parent_mount_id || $row->device->asset_id != $mounts->firstWhere('id', $row->parent_mount_id)?->device_id || $row->device->mounted_count > $row->device->assigned_qty,
                default => false,
            };
            if ($review) {
                $row->status = trans('cmdb.review_checkout');
                $row->color = '#b55b18';
            }
        }

        foreach ($mounts as $row) {
            $row->children = $mounts->where('parent_mount_id', $row->id);
        }

        return $devices;
    }

    public function document(int $room, ?int $rack = null): \Symfony\Component\HttpFoundation\Response
    {
        $locations = $this->locations();
        $room = DB::table('cmdb_server_rooms')->whereIn('location_id', $locations->keys())->find($room) ?? abort(404);
        $room->site = $locations[$room->location_id]->name;
        $racks = DB::table('cmdb_racks')->where('room_id', $room->id)->when($rack !== null, fn ($q) => $q->where('id', $rack))->orderBy('grid_row')->orderBy('grid_col')->get()->keyBy('id');
        abort_if($rack !== null && $racks->isEmpty(), 404);
        $mounts = DB::table('cmdb_rack_mounts')->whereIn('rack_id', $racks->keys())->orderByDesc('start_u')->get();
        $this->inventory($mounts, $room->location_id);

        return \App\Actions\Cmdb\ExportRackDocumentAction::run($room, $racks, $mounts);
    }

    public function index(Request $request): View
    {
        $locations = $this->locations();
        $rooms = DB::table('cmdb_server_rooms')->whereIn('location_id', $locations->keys())->orderBy('name')->get()->keyBy('id');
        $room = $request->filled('room') ? ($rooms->get($request->integer('room')) ?? abort(404)) : $rooms->first();
        $racks = $room ? DB::table('cmdb_racks')->where('room_id', $room->id)->orderBy('grid_row')->orderBy('grid_col')->get()->keyBy('id') : collect();
        $rack = $request->filled('rack') ? ($racks->get($request->integer('rack')) ?? abort(404)) : $racks->first();
        $usage = DB::table('cmdb_rack_mounts')->whereIn('rack_id', $racks->keys())->whereNull('parent_mount_id')->whereNotIn('kind', ['object', 'component'])->groupBy('rack_id')->selectRaw('rack_id, SUM(height_u) AS used')->pluck('used', 'rack_id');
        $mounts = $rack ? DB::table('cmdb_rack_mounts')->where('rack_id', $rack->id)->orderByDesc('start_u')->get() : collect();
        $devices = $room ? $this->inventory($mounts, $room->location_id) : [];
        $canManage = $request->user()->can('cmdb.racks.manage');
        $kinds = $this->kinds();
        $canAssets = isset($kinds['asset']);
        $kind = isset($kinds[$request->query('kind', $canAssets ? 'asset' : 'object')]) ? $request->query('kind', $canAssets ? 'asset' : 'object') : 'object';
        $nested = in_array($kind, ['object', 'component'], true);
        $parents = $mounts->filter(fn (object $row): bool => $row->kind === 'asset' && ! $row->parent_mount_id && $row->device && $request->user()->can('cmdb.use_asset', $row->device))->keyBy('id');
        $parentId = $request->integer('parent_mount_id', (int) old('parent_mount_id'));
        $parentMount = $parents->get($parentId);
        abort_if($parentId && ! $parentMount, 404);
        $search = $request->string('search')->trim()->limit(150, '')->toString();
        $choices = $rack && $canManage ? $this->devices($kind, $room->location_id, true, $search, $parentMount?->device_id)->when($nested && ! $parentMount, fn (Builder $q) => $q->whereRaw('1 = 0'))->orderBy('name')->orderBy('id')->paginate(30)->withQueryString()->fragment('mount') : null;

        return view('cmdb.racks', compact('locations', 'rooms', 'room', 'racks', 'rack', 'usage', 'mounts', 'devices', 'canManage', 'canAssets', 'kinds', 'kind', 'search', 'choices', 'nested', 'parents', 'parentMount'));
    }

    private function lockRoom(int $id): object
    {
        return DB::table('cmdb_server_rooms')->whereIn('location_id', $this->locations()->keys())->lockForUpdate()->find($id) ?? abort(404);
    }

    private function ensure(bool $valid, string $message): void
    {
        if (! $valid) {
            throw ValidationException::withMessages(['rack' => trans('cmdb.'.$message)]);
        }
    }

    private function done(?int $room = null, ?int $rack = null): RedirectResponse
    {
        return redirect()->route('cmdb.racks', array_filter(compact('room', 'rack')))->with('success', trans('cmdb.saved'));
    }

    public function room(SaveCmdbRackRequest $request, ?int $room = null): RedirectResponse
    {
        return DB::transaction(function () use ($request, $room): RedirectResponse {
            $data = $request->validated();
            $site = $room ? $this->lockRoom($room)->location_id : $request->integer('location_id');
            abort_unless($this->locations()->has($site), 404);
            Location::lockForUpdate()->findOrFail($site);
            $this->ensure(! DB::table('cmdb_server_rooms')->where('location_id', $site)->where('name', $data['name'])->where('id', '!=', $room ?? 0)->lockForUpdate()->first(), 'position_taken');
            if ($room) {
                DB::table('cmdb_server_rooms')->where('id', $room)->update($data);
            } else {
                $room = DB::table('cmdb_server_rooms')->insertGetId($data);
            }

            return $this->done($room);
        });
    }

    public function deleteRoom(int $room): RedirectResponse
    {
        return DB::transaction(function () use ($room): RedirectResponse {
            $this->lockRoom($room);
            $this->ensure(! DB::table('cmdb_racks')->where('room_id', $room)->lockForUpdate()->first(), 'not_empty');
            DB::table('cmdb_server_rooms')->delete($room);

            return $this->done();
        });
    }

    public function rack(SaveCmdbRackRequest $request, int $room, ?int $rack = null): RedirectResponse
    {
        return DB::transaction(function () use ($request, $room, $rack): RedirectResponse {
            $this->lockRoom($room);
            $data = $request->validated();
            $others = DB::table('cmdb_racks')->where('room_id', $room)->where('id', '!=', $rack ?? 0);
            $this->ensure(! (clone $others)->where('name', $data['name'])->lockForUpdate()->first() && ! $others->where($request->safe()->only(['grid_row', 'grid_col']))->lockForUpdate()->first(), 'position_taken');
            if ($rack) {
                DB::table('cmdb_racks')->where('room_id', $room)->lockForUpdate()->find($rack) ?? abort(404);
                $this->ensure(! DB::table('cmdb_rack_mounts')->where('rack_id', $rack)->whereNull('parent_mount_id')->whereNotIn('kind', ['object', 'component'])->whereRaw('start_u + height_u - 1 > ?', [(int) $data['capacity']])->lockForUpdate()->first(), 'occupied_error');
                DB::table('cmdb_racks')->where('id', $rack)->update($data);
            } else {
                $rack = DB::table('cmdb_racks')->insertGetId($data + ['room_id' => $room]);
            }

            return $this->done($room, $rack);
        });
    }

    public function deleteRack(int $room, int $rack): RedirectResponse
    {
        return DB::transaction(function () use ($room, $rack): RedirectResponse {
            $this->lockRoom($room);
            DB::table('cmdb_racks')->where('room_id', $room)->lockForUpdate()->find($rack) ?? abort(404);
            $this->ensure(! DB::table('cmdb_rack_mounts')->where('rack_id', $rack)->lockForUpdate()->first(), 'not_empty');
            DB::table('cmdb_racks')->delete($rack);

            return $this->done($room);
        });
    }

    public function mount(SaveCmdbRackRequest $request, int $rack, ?int $mount = null): RedirectResponse
    {
        return DB::transaction(function () use ($request, $rack, $mount): RedirectResponse {
            $room = $this->lockRoom(DB::table('cmdb_racks')->where('id', $rack)->value('room_id') ?? abort(404));
            $sourceRack = $rack;
            if ($mount) {
                $rack = $request->integer('target_rack', $sourceRack);
            }
            $target = DB::table('cmdb_racks')->where('room_id', $room->id)->lockForUpdate()->find($rack) ?? abort(404);
            $data = $request->safe()->except(['target_rack', 'parent_mount_id']) + ['rack_id' => $rack];
            $device = $this->devices($data['kind'], $room->location_id)->lockForUpdate()->findOrFail($data['device_id']);
            $existing = $mount ? DB::table('cmdb_rack_mounts')->where('rack_id', $sourceRack)->where('kind', $data['kind'])->where('device_id', $device->id)->lockForUpdate()->find($mount) : null;
            abort_if($mount && ! $existing, 404);
            $other = DB::table('cmdb_rack_mounts')->where('id', '!=', $mount ?? 0);
            $nested = in_array($data['kind'], ['object', 'component'], true);
            $data['parent_mount_id'] = null;
            $data['physical_asset_id'] = null;
            if ($nested) {
                $parent = DB::table('cmdb_rack_mounts')->where('rack_id', $rack)->where('kind', 'asset')->whereNull('parent_mount_id')
                    ->lockForUpdate()->find($request->integer('parent_mount_id'));
                $this->ensure($parent !== null, 'parent_asset_required');
                $host = $this->devices('asset', $room->location_id)->lockForUpdate()->findOrFail($parent->device_id);
                $this->authorize('cmdb.use_asset', $host);
                $this->ensure((bool) $host->assigned_to && (bool) $host->assigned_type, 'checkout_required');
                $validHost = $data['kind'] === 'component'
                    ? (int) $device->asset_id === (int) $host->id
                    : $device->assets->contains('id', $host->id);
                $this->ensure($validHost, 'invalid_parent_asset');
                $data['parent_mount_id'] = $parent->id;
                $data['start_u'] = $parent->start_u;
                $data['height_u'] = $parent->height_u;
            } elseif ($data['kind'] === 'asset') {
                $this->authorize('cmdb.use_asset', $device);
                $this->ensure((bool) $device->assigned_to && (bool) $device->assigned_type, 'checkout_required');
                $data['physical_asset_id'] = $device->id;
                $this->ensure(! (clone $other)->where('physical_asset_id', $device->id)->lockForUpdate()->first(), 'mounted_error');
            }
            $same = (clone $other)->where('kind', $data['kind'])->where('device_id', $device->id)->lockForUpdate()->get();
            $limit = $data['kind'] === 'component' ? (int) $device->assigned_qty : 1;
            $this->ensure($same->count() < $limit, 'mounted_error');
            $piece = $existing?->piece ?? 1;
            while ($same->contains('piece', $piece)) {
                $piece++;
            }
            $data['piece'] = $piece;
            if (! $nested) {
                $last = $data['start_u'] + $data['height_u'] - 1;
                $this->ensure($last <= $target->capacity && ! (clone $other)->whereNull('parent_mount_id')->where('rack_id', $rack)->where('start_u', '<=', $last)
                    ->whereRaw('start_u + height_u > ?', [(int) $data['start_u']])->lockForUpdate()->first(), 'occupied_error');
            }
            if ($mount) {
                DB::table('cmdb_rack_mounts')->where('id', $mount)->update($data);
                if ($data['kind'] === 'asset') {
                    DB::table('cmdb_rack_mounts')->where('parent_mount_id', $mount)->update([
                        'rack_id' => $rack, 'start_u' => $data['start_u'], 'height_u' => $data['height_u'],
                    ]);
                }
            } else {
                DB::table('cmdb_rack_mounts')->insert($data);
            }

            return $this->done($room->id, $rack);
        }, 3);
    }

    public function unmount(int $rack, int $mount): RedirectResponse
    {
        return DB::transaction(function () use ($rack, $mount): RedirectResponse {
            $room = $this->lockRoom(DB::table('cmdb_racks')->where('id', $rack)->value('room_id') ?? abort(404));
            $row = DB::table('cmdb_rack_mounts')->where('rack_id', $rack)->lockForUpdate()->find($mount) ?? abort(404);
            abort_unless(isset($this->kinds()[$row->kind]), 403);
            DB::table('cmdb_rack_mounts')->where('parent_mount_id', $mount)->delete();
            DB::table('cmdb_rack_mounts')->delete($mount);

            return $this->done($room->id, $rack);
        });
    }
}
