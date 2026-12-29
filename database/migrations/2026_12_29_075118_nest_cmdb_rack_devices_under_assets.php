<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cmdb_rack_mounts', function (Blueprint $table): void {
            $table->unsignedBigInteger('parent_mount_id')->nullable()->index();
        });
        $rows = DB::table('cmdb_rack_mounts')->whereIn('kind', ['object', 'component'])->orderByRaw('physical_asset_id IS NULL')->orderBy('kind', 'desc')->orderBy('id')->get();
        DB::table('cmdb_rack_mounts')->whereIn('kind', ['object', 'component'])->update(['physical_asset_id' => null]);
        foreach ($rows as $row) {
            $asset = $row->kind === 'component'
                ? DB::table('components_assets')->where('id', $row->device_id)->value('asset_id')
                : $row->physical_asset_id;
            if (! $asset && $row->kind === 'object') {
                $linked = DB::table('asset_cmdb_object')->where('cmdb_object_id', $row->device_id)->pluck('asset_id');
                $asset = $linked->count() === 1 ? $linked->first() : null;
            }
            if (! $asset || ! DB::table('assets')->where('id', $asset)->exists()) {
                DB::table('cmdb_rack_mounts')->where('id', $row->id)->update(['physical_asset_id' => $row->physical_asset_id]);

                continue;
            }
            $parent = DB::table('cmdb_rack_mounts')->where('kind', 'asset')->where('device_id', $asset)->first();
            if (! $parent && $row->kind === 'component') {
                continue;
            }
            if (! $parent) {
                $id = DB::table('cmdb_rack_mounts')->insertGetId([
                    'rack_id' => $row->rack_id, 'kind' => 'asset', 'device_id' => $asset,
                    'physical_asset_id' => $asset, 'start_u' => $row->start_u, 'height_u' => $row->height_u,
                ]);
                $parent = DB::table('cmdb_rack_mounts')->find($id);
            }
            DB::table('cmdb_rack_mounts')->where('id', $row->id)->update([
                'parent_mount_id' => $parent->id, 'rack_id' => $parent->rack_id,
                'start_u' => $parent->start_u, 'height_u' => $parent->height_u,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('cmdb_rack_mounts', function (Blueprint $table): void {
            $table->dropIndex(['parent_mount_id']);
            $table->dropColumn('parent_mount_id');
        });
    }
};
