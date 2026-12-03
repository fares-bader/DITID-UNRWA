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
        Schema::create('inventory_dashboard_warehouse_user', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->index();
            $table->integer('location_id')->index();
            $table->unique(['user_id', 'location_id'], 'inventory_dashboard_warehouse_user_unique');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_dashboard_warehouse_user');
    }
};
