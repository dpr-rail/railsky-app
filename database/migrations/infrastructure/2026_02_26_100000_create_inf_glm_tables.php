<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Track Geometry Measurement (GLM — Gleislagemessung) Tables
 *
 * Creates tables for import, configuration and storage of track geometry
 * measurement data (e.g. Diamond S measuring coach CSV exports).
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
return new class extends Migration
{
    public function up(): void
    {
        // ================================================================
        // inf_glm_import_models — Import configuration per tenant
        // ================================================================
        Schema::create('inf_glm_import_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')
                ->nullable()
                ->constrained('inf_lines')
                ->nullOnDelete();
            $table->string('name', 255);
            $table->text('description')->nullable();

            // File format
            $table->char('separator', 1)->default(';');
            $table->char('decimal_separator', 1)->default('.');
            $table->integer('header_rows_skip')->default(0);

            // Distance column
            $table->integer('distance_column_index')->nullable();
            $table->enum('distance_unit', ['m', 'km'])->default('m');

            // GPS columns
            $table->integer('gps_lat_column_index')->nullable();
            $table->integer('gps_lng_column_index')->nullable();
            $table->enum('gps_format', ['decimal', 'ddmm'])->default('decimal');

            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('line_id');
            $table->index('is_active');
        });

        if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("COMMENT ON TABLE inf_glm_import_models IS 'GLM import model configuration. Infrastructure module. Feature: inf_track_geometry.'");
        }

        // ================================================================
        // inf_glm_sensors — Sensor channel definitions per import model
        // ================================================================
        Schema::create('inf_glm_sensors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_model_id')
                ->constrained('inf_glm_import_models')
                ->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('name', 100);
            $table->string('unit', 30)->nullable();
            $table->integer('column_index');
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index('import_model_id');
            $table->unique(['import_model_id', 'code']);
        });

        if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("COMMENT ON TABLE inf_glm_sensors IS 'Sensor channel definitions per GLM import model. Infrastructure module. Feature: inf_track_geometry.'");
        }

        // ================================================================
        // inf_glm_sensor_thresholds — Threshold bands per sensor
        // ================================================================
        Schema::create('inf_glm_sensor_thresholds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sensor_id')
                ->constrained('inf_glm_sensors')
                ->cascadeOnDelete();
            $table->string('label', 100);
            $table->string('color', 7)->default('#10B981');
            $table->enum('severity', ['ok', 'warning', 'critical'])->default('ok');
            $table->decimal('min_value', 10, 4)->nullable();
            $table->decimal('max_value', 10, 4)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index('sensor_id');
        });

        if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("COMMENT ON TABLE inf_glm_sensor_thresholds IS 'Threshold bands per GLM sensor. Infrastructure module. Feature: inf_track_geometry.'");
        }

        // ================================================================
        // inf_glm_measurements — One measurement run per import
        // ================================================================
        Schema::create('inf_glm_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')
                ->constrained('inf_lines')
                ->cascadeOnDelete();
            $table->foreignId('import_model_id')
                ->constrained('inf_glm_import_models')
                ->restrictOnDelete();
            $table->string('name', 255);
            $table->date('measurement_date');
            $table->string('measured_by', 255)->nullable();
            $table->string('file_name', 500)->nullable();
            $table->string('file_path', 1000)->nullable();

            // Kilometer range
            $table->decimal('km_from', 10, 3)->nullable();
            $table->decimal('km_to', 10, 3)->nullable();

            // Stationierung correction
            $table->decimal('km_correction_offset', 10, 3)->default(0.0);
            $table->integer('km_correction_from_row')->nullable()->unsigned();
            $table->enum('km_correction_direction', ['forward', 'backward'])->nullable();

            $table->enum('status', ['pending', 'importing', 'completed', 'error'])->default('pending');
            $table->integer('row_count')->nullable()->unsigned();
            $table->text('notes')->nullable();
            $table->foreignId('imported_by_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['line_id', 'measurement_date']);
            $table->index('import_model_id');
            $table->index('status');
        });

        if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("COMMENT ON TABLE inf_glm_measurements IS 'GLM measurement run (one import per measurement). Infrastructure module. Feature: inf_track_geometry.'");
        }

        // ================================================================
        // inf_glm_measurement_rows — Individual data rows (potentially millions)
        // ================================================================
        Schema::create('inf_glm_measurement_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('measurement_id')
                ->constrained('inf_glm_measurements')
                ->cascadeOnDelete();
            $table->unsignedInteger('row_number');

            // Distance after correction (km)
            $table->decimal('distance', 10, 3);
            // Distance before correction (km)
            $table->decimal('distance_raw', 10, 3)->nullable();

            $table->decimal('gps_lat', 10, 7)->nullable();
            $table->decimal('gps_lng', 10, 7)->nullable();

            // Sensor values: {sensor_code: value, ...}
            $table->jsonb('values');

            // No updated_at — rows are immutable after import
            $table->timestamp('created_at')->nullable();

            $table->index(['measurement_id', 'distance']);
            $table->index(['measurement_id', 'row_number']);
        });

        if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("COMMENT ON TABLE inf_glm_measurement_rows IS 'Individual measurement data rows. Infrastructure module. Feature: inf_track_geometry.'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inf_glm_measurement_rows');
        Schema::dropIfExists('inf_glm_measurements');
        Schema::dropIfExists('inf_glm_sensor_thresholds');
        Schema::dropIfExists('inf_glm_sensors');
        Schema::dropIfExists('inf_glm_import_models');
    }
};
