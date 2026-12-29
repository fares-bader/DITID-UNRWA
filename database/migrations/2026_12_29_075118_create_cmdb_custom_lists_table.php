<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cmdb_custom_lists', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 191)->unique();
            $table->text('description')->nullable();
            $table->json('values');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cmdb_custom_lists');
    }
};
