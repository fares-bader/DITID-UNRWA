<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cmdb_server_rooms', function (Blueprint $table): void {
            $table->id();
            $table->integer('location_id');
            $table->string('name', 100);
            $table->unique(['location_id', 'name']);
        });
        Schema::create('cmdb_racks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('room_id');
            $table->string('name', 100);
            $table->unsignedSmallInteger('capacity');
            $table->unsignedSmallInteger('grid_row');
            $table->unsignedSmallInteger('grid_col');
            $table->unique(['room_id', 'name']);
            $table->unique(['room_id', 'grid_row', 'grid_col']);
        });
        Schema::create('cmdb_rack_mounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('rack_id')->index();
            $table->string('kind', 10);
            $table->unsignedBigInteger('device_id');
            $table->unsignedSmallInteger('start_u');
            $table->unsignedSmallInteger('height_u');
            $table->unique(['kind', 'device_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cmdb_rack_mounts');
        Schema::dropIfExists('cmdb_racks');
        Schema::dropIfExists('cmdb_server_rooms');
    }
};
