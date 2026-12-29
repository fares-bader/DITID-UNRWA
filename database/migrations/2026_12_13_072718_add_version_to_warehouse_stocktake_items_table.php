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
        if (Schema::hasColumn('warehouse_stocktake_items', 'version')) {
            return;
        }

        Schema::table('warehouse_stocktake_items', function (Blueprint $table): void {
            $table->integer('version')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('warehouse_stocktake_items', function (Blueprint $table): void {
            $table->dropColumn('version');
        });
    }
};
