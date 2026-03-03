<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds include_in_defect_analysis flag to inf_glm_sensors.
 *
 * When false, threshold violations for this sensor are still visualised in
 * the charts but are NOT written to inf_glm_sections and therefore never
 * appear in the section/defect table. Useful for diagnostic sensors that
 * should trigger chart highlights but are not actionable as track defects.
 *
 * Default: true (all existing sensors continue to be analysed).
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_glm_sensors', function (Blueprint $table) {
            $table->boolean('include_in_defect_analysis')
                ->default(true)
                ->after('default_visible')
                ->comment('If false, threshold violations are shown in charts but not tracked in the section/defect table');
        });
    }

    public function down(): void
    {
        Schema::table('inf_glm_sensors', function (Blueprint $table) {
            $table->dropColumn('include_in_defect_analysis');
        });
    }
};
