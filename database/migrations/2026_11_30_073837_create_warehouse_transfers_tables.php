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
        Schema::table('action_logs', function (Blueprint $table) {
            $table->string('agency_representative_name')->nullable();
            $table->integer('agency_representative_user_id')->nullable()->index();
        });

        Schema::table('licenses', function (Blueprint $table) {
            $table->integer('location_id')->nullable()->index();
        });

        Schema::table('license_seats', function (Blueprint $table) {
            $table->integer('location_id')->nullable()->index();
        });

        DB::table('license_seats')
            ->whereNull('license_seats.location_id')
            ->whereNull('license_seats.assigned_to')
            ->whereNull('license_seats.asset_id')
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('licenses')
                ->whereColumn('licenses.id', 'license_seats.license_id')->whereNotNull('licenses.location_id'))
            ->update(['location_id' => DB::table('licenses')->select('location_id')
                ->whereColumn('licenses.id', 'license_seats.license_id')]);

        Schema::create('warehouse_transfers', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('source_location_id')->index();
            $table->integer('destination_location_id')->index();
            $table->integer('requested_by')->index();
            $table->integer('approved_by')->nullable()->index();
            $table->integer('rejected_by')->nullable()->index();
            $table->string('status', 20)->default('pending')->index();
            $table->text('note')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();
        });

        Schema::create('warehouse_transfer_items', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('warehouse_transfer_id')->index();
            $table->string('item_type');
            $table->integer('item_id');
            $table->integer('quantity')->default(1);
            $table->timestamps();
            $table->index(['item_type', 'item_id']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('warehouse_transfer_items');
        Schema::dropIfExists('warehouse_transfers');

        Schema::table('license_seats', function (Blueprint $table) {
            $table->dropIndex(['location_id']);
            $table->dropColumn('location_id');
        });

        Schema::table('licenses', function (Blueprint $table) {
            $table->dropIndex(['location_id']);
            $table->dropColumn('location_id');
        });

        Schema::table('action_logs', function (Blueprint $table) {
            $table->dropIndex(['agency_representative_user_id']);
            $table->dropColumn(['agency_representative_name', 'agency_representative_user_id']);
        });
    }
};
