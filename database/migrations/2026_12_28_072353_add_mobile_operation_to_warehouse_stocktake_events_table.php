<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('warehouse_stocktake_events', function (Blueprint $table): void {
            $table->uuid('operation_id')->nullable();
            $table->string('photo_path')->nullable();
            $table->unique(['warehouse_stocktake_id', 'operation_id'], 'stocktake_mobile_operation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('warehouse_stocktake_events', function (Blueprint $table): void {
            $table->dropUnique('stocktake_mobile_operation');
            $table->dropColumn(['operation_id', 'photo_path']);
        });
    }
};
