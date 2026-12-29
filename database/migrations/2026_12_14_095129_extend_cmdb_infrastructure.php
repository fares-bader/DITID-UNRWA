<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cmdb_objects', function (Blueprint $table): void {
            $table->string('operational_status', 24)->nullable();
            $table->string('criticality', 16)->nullable();
            $table->integer('responsible_id')->nullable()->index();
        });
        Schema::table('cmdb_object_types', function (Blueprint $table): void {
            $table->boolean('is_service')->default(false);
        });
        Schema::create('cmdb_relationship_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('name_ar')->nullable();
            $table->string('color', 7);
            $table->string('line_style', 12);
            $table->string('direction', 12);
        });
        Schema::table('cmdb_object_relations', function (Blueprint $table): void {
            $table->integer('relationship_type_id')->nullable()->index();
        });
        foreach ([
            ['Connected To', 'متصل بـ', '#4379ad', 'solid', 'both'],
            ['Depends On', 'يعتمد على', '#c05836', 'dashed', 'forward'],
            ['Hosted On', 'مستضاف على', '#7358ba', 'solid', 'forward'],
            ['Runs On', 'يعمل على', '#148274', 'solid', 'forward'],
            ['Contains', 'يحتوي على', '#3863ab', 'solid', 'forward'],
            ['Powered By', 'يتغذى بالكهرباء من', '#b77919', 'dashed', 'forward'],
            ['Backup For', 'احتياطي لـ', '#21855c', 'dotted', 'forward'],
            ['Installed On', 'مثبت على', '#6553a1', 'solid', 'forward'],
            ['Belongs To', 'تابع لـ', '#526780', 'dashed', 'forward'],
            ['Managed By', 'تتم إدارته بواسطة', '#147792', 'dotted', 'forward'],
        ] as [$name, $arabic, $color, $style, $direction]) {
            $id = DB::table('cmdb_relationship_types')->insertGetId([
                'name' => $name, 'name_ar' => $arabic, 'color' => $color, 'line_style' => $style, 'direction' => $direction,
            ]);
            DB::table('cmdb_object_relations')->whereIn('relation_type', [$name, $arabic])->update(['relationship_type_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('cmdb_object_relations', function (Blueprint $table): void {
            $table->dropIndex(['relationship_type_id']);
            $table->dropColumn('relationship_type_id');
        });
        Schema::dropIfExists('cmdb_relationship_types');
        Schema::table('cmdb_object_types', function (Blueprint $table): void {
            $table->dropColumn('is_service');
        });
        Schema::table('cmdb_objects', function (Blueprint $table): void {
            $table->dropIndex(['responsible_id']);
            $table->dropColumn(['operational_status', 'criticality', 'responsible_id']);
        });
    }
};
