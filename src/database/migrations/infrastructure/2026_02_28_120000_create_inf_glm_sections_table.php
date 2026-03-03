<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stores computed GLM threshold violation sections.
 *
 * When "Mängel generieren" is triggered, consecutive rows that violate a sensor
 * threshold are grouped into sections and stored here. This is a lightweight
 * intermediate result — NOT the formal infrastructure defect (InfDefect).
 *
 * Users can then selectively promote individual sections to formal InfDefects
 * via the "In Mängelmanagement übertragen" button. The link is tracked via
 * inf_defect_id (NULL = not yet promoted).
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inf_glm_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('measurement_id')
                ->constrained('inf_glm_measurements')
                ->cascadeOnDelete();
            $table->string('sensor_code', 50)->comment('Sensor code from the import model');
            $table->string('sensor_name', 200)->nullable()->comment('Human-readable sensor name');
            $table->string('sensor_unit', 20)->nullable();
            $table->string('severity', 20)->comment('critical | major | minor');
            $table->decimal('km_from', 10, 3)->comment('Start km of the violated section');
            $table->decimal('km_to', 10, 3)->comment('End km of the violated section');
            $table->decimal('section_length_m', 10, 1)->comment('Length of section in metres');
            $table->decimal('value_min', 12, 4)->nullable()->comment('Minimum sensor value in section');
            $table->decimal('value_max', 12, 4)->nullable()->comment('Maximum sensor value in section');
            $table->decimal('gps_lat', 10, 7)->nullable();
            $table->decimal('gps_lng', 10, 7)->nullable();

            // Link to formal defect once promoted (NULL = not yet promoted)
            $table->foreignId('inf_defect_id')
                ->nullable()
                ->constrained('inf_defects')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['measurement_id', 'severity']);
            $table->index(['measurement_id', 'km_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inf_glm_sections');
    }
};
