<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extend inf_glm_measurement_rows with event data columns.
 *
 * Diamond-S DAT files contain event rows (Fangschiene Anfang, km markers, etc.)
 * with an event label, free-text comment, and numeric status code.
 * Status 64 = event row, 0 = normal measurement row.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_glm_measurement_rows', function (Blueprint $table) {
            $table->string('event_label', 255)->nullable()->after('values');
            $table->string('event_comment', 500)->nullable()->after('event_label');
            $table->smallInteger('event_status')->nullable()->after('event_comment');

            // Index for quick event-only queries
            $table->index(['measurement_id', 'event_label'], 'glm_rows_events_idx');
        });
    }

    public function down(): void
    {
        Schema::table('inf_glm_measurement_rows', function (Blueprint $table) {
            $table->dropIndex('glm_rows_events_idx');
            $table->dropColumn(['event_label', 'event_comment', 'event_status']);
        });
    }
};
