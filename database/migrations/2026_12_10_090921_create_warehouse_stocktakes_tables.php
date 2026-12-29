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
        Schema::create('warehouse_stocktakes', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('location_id')->index();
            $table->string('warehouse_name');
            $table->string('title');
            $table->string('status', 20)->default('open')->index();
            $table->integer('created_by')->index();
            $table->integer('submitted_by')->nullable();
            $table->integer('approved_by')->nullable();
            $table->integer('cancelled_by')->nullable();
            $table->text('note')->nullable();
            $table->text('cancellation_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('warehouse_stocktake_items', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('warehouse_stocktake_id')->index();
            $table->string('item_type', 20);
            $table->integer('item_id')->nullable();
            $table->string('item_key', 90);
            $table->string('name');
            $table->string('asset_tag')->nullable();
            $table->string('serial')->nullable();
            $table->integer('expected_quantity');
            $table->integer('counted_quantity')->nullable();
            $table->integer('current_quantity')->nullable();
            $table->boolean('stock_changed')->default(false);
            $table->boolean('countable')->default(true);
            $table->string('initial_fingerprint', 64)->nullable();
            $table->json('snapshot');
            $table->json('closing_snapshot')->nullable();
            $table->integer('counted_by')->nullable();
            $table->timestamp('counted_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['warehouse_stocktake_id', 'item_key'], 'stocktake_unique_item');
            $table->index(['warehouse_stocktake_id', 'item_type', 'counted_quantity'], 'stocktake_count_progress');
        });

        Schema::create('warehouse_stocktake_events', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('warehouse_stocktake_id')->index();
            $table->integer('warehouse_stocktake_item_id')->nullable()->index();
            $table->string('event_type', 24);
            $table->integer('actor_id')->index();
            $table->integer('old_quantity')->nullable();
            $table->integer('new_quantity')->nullable();
            $table->text('note')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('warehouse_stocktake_events');
        Schema::dropIfExists('warehouse_stocktake_items');
        Schema::dropIfExists('warehouse_stocktakes');
    }
};
