<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cmdb_object_types', function (Blueprint $table) {
            $table->unsignedInteger('default_location_id')->nullable();
            $table->unsignedInteger('default_sublocation_id')->nullable();
            $table->unsignedInteger('default_department_id')->nullable();
            $table->unsignedInteger('default_subdepartment_id')->nullable();

            $table->foreign('default_location_id')->references('id')->on('locations')->nullOnDelete();
            $table->foreign('default_sublocation_id')->references('id')->on('locations')->nullOnDelete();
            $table->foreign('default_department_id')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('default_subdepartment_id')->references('id')->on('departments')->nullOnDelete();
        });

        Schema::table('cmdb_objects', function (Blueprint $table) {
            $table->unsignedInteger('location_id')->nullable();
            $table->unsignedInteger('sublocation_id')->nullable();
            $table->unsignedInteger('department_id')->nullable();
            $table->unsignedInteger('subdepartment_id')->nullable();

            $table->foreign('location_id')->references('id')->on('locations')->nullOnDelete();
            $table->foreign('sublocation_id')->references('id')->on('locations')->nullOnDelete();
            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('subdepartment_id')->references('id')->on('departments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cmdb_objects', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropForeign(['sublocation_id']);
            $table->dropForeign(['department_id']);
            $table->dropForeign(['subdepartment_id']);
            $table->dropColumn(['location_id', 'sublocation_id', 'department_id', 'subdepartment_id']);
        });

        Schema::table('cmdb_object_types', function (Blueprint $table) {
            $table->dropForeign(['default_location_id']);
            $table->dropForeign(['default_sublocation_id']);
            $table->dropForeign(['default_department_id']);
            $table->dropForeign(['default_subdepartment_id']);
            $table->dropColumn(['default_location_id', 'default_sublocation_id', 'default_department_id', 'default_subdepartment_id']);
        });
    }
};
