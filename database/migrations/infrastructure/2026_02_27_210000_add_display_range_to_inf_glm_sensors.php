<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add display_min / display_max to inf_glm_sensors.
 *
 * When both values are set they define the initial y-axis zoom in the
 * visualization, taking priority over the critical-threshold-derived range.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_glm_sensors', function (Blueprint $table) {
            $table->decimal('display_min', 10, 4)->nullable()->after('default_visible');
            $table->decimal('display_max', 10, 4)->nullable()->after('display_min');
        });
    }

    public function down(): void
    {
        Schema::table('inf_glm_sensors', function (Blueprint $table) {
            $table->dropColumn(['display_min', 'display_max']);
        });
    }
};
