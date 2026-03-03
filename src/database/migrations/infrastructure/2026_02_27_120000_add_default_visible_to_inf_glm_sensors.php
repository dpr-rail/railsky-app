<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Add default_visible flag to inf_glm_sensors.
 * Controls whether a sensor/chart-group is shown by default in the visualization.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_glm_sensors', function (Blueprint $table) {
            $table->boolean('default_visible')->default(true)->after('display_negate')
                ->comment('Show this sensor in the visualization by default');
        });

        DB::statement('UPDATE inf_glm_sensors SET default_visible = true WHERE default_visible IS NULL');
    }

    public function down(): void
    {
        Schema::table('inf_glm_sensors', function (Blueprint $table) {
            $table->dropColumn('default_visible');
        });
    }
};
