<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // These columns are owned by 2026_09_24_112022. Retain this migration
        // as a compatibility marker for databases that already recorded it.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The owning migration removes the columns when it is rolled back.
    }
};
