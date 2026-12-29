<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cmdb_rack_mounts', function (Blueprint $table): void {
            $table->string('custom_name', 150)->nullable();
            $table->text('manifest')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('physical_asset_id')->nullable()->unique();
            $table->unsignedInteger('piece')->default(1);
            $table->unique(['kind', 'device_id', 'piece']);
            $table->dropUnique(['kind', 'device_id']);
        });
        DB::table('cmdb_rack_mounts')->where('kind', 'asset')->update(['physical_asset_id' => DB::raw('device_id')]);
    }

    public function down(): void
    {
        Schema::table('cmdb_rack_mounts', function (Blueprint $table): void {
            $table->unique(['kind', 'device_id']);
            $table->dropUnique(['kind', 'device_id', 'piece']);
            $table->dropUnique(['physical_asset_id']);
            $table->dropColumn(['piece', 'physical_asset_id', 'custom_name', 'manifest', 'notes']);
        });
    }
};
