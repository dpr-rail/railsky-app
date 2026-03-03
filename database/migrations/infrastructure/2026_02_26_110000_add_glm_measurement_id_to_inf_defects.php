<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add GLM measurement reference to infrastructure defects.
 *
 * Allows defects to be auto-generated from GLM threshold violations
 * and traced back to the originating measurement run.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_defects', function (Blueprint $table) {
            $table->foreignId('glm_measurement_id')
                ->nullable()
                ->after('inspection_execution_id')
                ->constrained('inf_glm_measurements')
                ->nullOnDelete();

            $table->index('glm_measurement_id');
        });
    }

    public function down(): void
    {
        Schema::table('inf_defects', function (Blueprint $table) {
            $table->dropForeign(['glm_measurement_id']);
            $table->dropIndex(['glm_measurement_id']);
            $table->dropColumn('glm_measurement_id');
        });
    }
};
