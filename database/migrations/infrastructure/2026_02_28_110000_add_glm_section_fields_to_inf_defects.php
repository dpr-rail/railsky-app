<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add GLM-specific section fields to inf_defects.
 *
 * When defects are generated from GLM threshold violations, multiple consecutive
 * violation rows for the same sensor are now merged into a single section defect.
 * This migration stores the start/end km of the violated section, the sensor code,
 * and the section length so users can see the full extent of the violation at a glance.
 *
 * Also adds user_notes (previously in a separate migration that was not applied to all tenants).
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_defects', function (Blueprint $table) {
            // Only add user_notes if it doesn't already exist
            if (! Schema::hasColumn('inf_defects', 'user_notes')) {
                $table->text('user_notes')->nullable()->after('description');
            }

            // GLM section fields
            if (! Schema::hasColumn('inf_defects', 'sensor_code')) {
                $table->string('sensor_code', 50)->nullable()->after('user_notes')
                    ->comment('GLM sensor code that triggered this defect');
            }
            if (! Schema::hasColumn('inf_defects', 'km_from')) {
                $table->decimal('km_from', 10, 3)->nullable()->after('km_location')
                    ->comment('Start km of the violated section');
            }
            if (! Schema::hasColumn('inf_defects', 'km_to')) {
                $table->decimal('km_to', 10, 3)->nullable()->after('km_from')
                    ->comment('End km of the violated section');
            }
            if (! Schema::hasColumn('inf_defects', 'section_length_m')) {
                $table->decimal('section_length_m', 10, 1)->nullable()->after('km_to')
                    ->comment('Length of the violated section in metres');
            }
            if (! Schema::hasColumn('inf_defects', 'value_min')) {
                $table->decimal('value_min', 12, 4)->nullable()->after('section_length_m')
                    ->comment('Minimum sensor value across the entire section');
            }
            if (! Schema::hasColumn('inf_defects', 'value_max')) {
                $table->decimal('value_max', 12, 4)->nullable()->after('value_min')
                    ->comment('Maximum sensor value across the entire section');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inf_defects', function (Blueprint $table) {
            $table->dropColumnIfExists([
                'sensor_code', 'km_from', 'km_to',
                'section_length_m', 'value_min', 'value_max',
            ]);
        });
    }
};
