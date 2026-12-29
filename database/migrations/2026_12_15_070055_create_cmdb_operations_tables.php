<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cmdb_objects', function (Blueprint $table): void {
            $table->date('maintenance_on')->nullable();
            $table->unsignedInteger('maintenance_every')->nullable();
            $table->string('pre_incident_status', 30)->nullable();
            $table->boolean('incident_controls_status')->default(false);
        });
        Schema::create('cmdb_incidents', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('object_id');
            $table->text('description');
            $table->string('priority', 12);
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->integer('assigned_to')->nullable();
            $table->text('root_cause')->nullable();
            $table->text('solution')->nullable();
            $table->integer('created_by');
            $table->integer('closed_by')->nullable();
            $table->timestamps();
            $table->index(['object_id', 'ended_at']);
        });
        Schema::create('cmdb_versions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('object_id');
            $table->integer('site_id')->nullable();
            $table->integer('changed_by')->nullable();
            $table->json('snapshot');
            $table->dateTime('created_at');
            $table->index(['object_id', 'id']);
        });
        Schema::create('cmdb_reminders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('object_id');
            $table->integer('user_id');
            $table->string('event', 24);
            $table->unsignedBigInteger('subject_id');
            $table->date('due');
            $table->unique(['object_id', 'user_id', 'event', 'subject_id', 'due'], 'cmdb_reminder_once');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cmdb_reminders');
        Schema::dropIfExists('cmdb_versions');
        Schema::dropIfExists('cmdb_incidents');
        Schema::table('cmdb_objects', function (Blueprint $table): void {
            $table->dropColumn(['maintenance_on', 'maintenance_every', 'pre_incident_status', 'incident_controls_status']);
        });
    }
};
