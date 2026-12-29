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
        Schema::table('cmdb_relationship_types', function (Blueprint $table): void {
            $table->string('impact', 12)->default('ignore');
        });
        DB::table('cmdb_relationship_types')->whereIn('name', [
            'Depends On', 'Hosted On', 'Runs On', 'Powered By', 'Installed On',
        ])->update(['impact' => 'reverse']);
        DB::table('cmdb_relationship_types')->where('name', 'Contains')->update(['impact' => 'forward']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cmdb_relationship_types', function (Blueprint $table): void {
            $table->dropColumn('impact');
        });
    }
};
