<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Restructure GLM measurements: introduce inf_glm_measurement_files.
 *
 * Before: one InfGlmMeasurement = one .dat file + all rows
 * After:  InfGlmMeasurement = logical campaign; InfGlmMeasurementFile = one .dat file;
 *         rows belong to a file (measurement_file_id instead of measurement_id)
 *
 * Data migration: each existing measurement becomes a file under itself.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
return new class extends Migration
{
    public function up(): void
    {
        // ================================================================
        // 1. Create inf_glm_measurement_files
        // ================================================================
        Schema::create('inf_glm_measurement_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('measurement_id')
                ->constrained('inf_glm_measurements')
                ->cascadeOnDelete();
            // Optional override for the import model (inherits from measurement if null)
            $table->foreignId('import_model_id')
                ->nullable()
                ->constrained('inf_glm_import_models')
                ->nullOnDelete();
            $table->string('file_name', 500)->nullable();
            $table->string('file_path', 1000)->nullable();
            $table->integer('sort_order')->default(0);

            // Kilometer range (filled after import)
            $table->decimal('km_from', 10, 3)->nullable();
            $table->decimal('km_to', 10, 3)->nullable();

            // Stationierung correction applied at import time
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

            $table->index(['measurement_id', 'sort_order']);
            $table->index('status');
        });

        $isSqlite = Schema::getConnection()->getDriverName() === 'sqlite';

        if (! $isSqlite) {
            DB::statement("COMMENT ON TABLE inf_glm_measurement_files IS 'GLM measurement file - one .dat file per logical measurement campaign. Infrastructure module. Feature: inf_track_geometry.'");
        }

        // ================================================================
        // 2. Data migration: create one file per existing measurement
        //    Include ALL measurements (even soft-deleted) so that rows
        //    belonging to them can still be linked.
        //    Skipped on SQLite (no existing data in tests; NOW() not available).
        // ================================================================
        if (! $isSqlite) {
            DB::statement('
                INSERT INTO inf_glm_measurement_files
                    (measurement_id, import_model_id, file_name, file_path, sort_order,
                     km_from, km_to, km_correction_offset, km_correction_from_row,
                     km_correction_direction, status, row_count, imported_by_id,
                     created_at, updated_at, deleted_at)
                SELECT
                    id, import_model_id, file_name, file_path, 0,
                    km_from, km_to,
                    COALESCE(km_correction_offset, 0.0),
                    km_correction_from_row,
                    km_correction_direction,
                    status, row_count, imported_by_id,
                    created_at, NOW(),
                    deleted_at
                FROM inf_glm_measurements
            ');
        }

        // ================================================================
        // 3. Add measurement_file_id (nullable first for data migration)
        // ================================================================
        Schema::table('inf_glm_measurement_rows', function (Blueprint $table) {
            $table->unsignedBigInteger('measurement_file_id')
                ->nullable()
                ->after('id');
        });

        // ================================================================
        // 4. Populate measurement_file_id from the migrated files
        //    UPDATE...FROM is PostgreSQL syntax; skipped on SQLite (no rows).
        // ================================================================
        if (! $isSqlite) {
            DB::statement('
                UPDATE inf_glm_measurement_rows r
                SET measurement_file_id = f.id
                FROM inf_glm_measurement_files f
                WHERE f.measurement_id = r.measurement_id
            ');

            // ================================================================
            // 4b. Delete any orphaned rows (measurement no longer exists at all)
            // ================================================================
            DB::statement('
                DELETE FROM inf_glm_measurement_rows
                WHERE measurement_file_id IS NULL
            ');

            // ================================================================
            // 5. Make measurement_file_id NOT NULL (PostgreSQL only)
            // ================================================================
            DB::statement('ALTER TABLE inf_glm_measurement_rows ALTER COLUMN measurement_file_id SET NOT NULL');
        }

        Schema::table('inf_glm_measurement_rows', function (Blueprint $table) {
            $table->foreign('measurement_file_id')
                ->references('id')
                ->on('inf_glm_measurement_files')
                ->cascadeOnDelete();
        });

        // ================================================================
        // 6. Drop old measurement_id indexes and FK from rows
        // ================================================================
        Schema::table('inf_glm_measurement_rows', function (Blueprint $table) {
            // Drop composite indexes that reference measurement_id
            $table->dropIndex(['measurement_id', 'distance']);
            $table->dropIndex(['measurement_id', 'row_number']);
            $table->dropIndex('glm_rows_events_idx');
            // Drop FK
            $table->dropForeign(['measurement_id']);
            // Drop column
            $table->dropColumn('measurement_id');
        });

        // ================================================================
        // 7. Add new indexes on measurement_file_id
        // ================================================================
        Schema::table('inf_glm_measurement_rows', function (Blueprint $table) {
            $table->index(['measurement_file_id', 'distance']);
            $table->index(['measurement_file_id', 'row_number']);
        });

        // ================================================================
        // 8. Drop file-specific columns from inf_glm_measurements
        // ================================================================
        Schema::table('inf_glm_measurements', function (Blueprint $table) {
            $table->dropColumn([
                'file_name',
                'file_path',
                'km_from',
                'km_to',
                'km_correction_offset',
                'km_correction_from_row',
                'km_correction_direction',
                'row_count',
            ]);
        });
    }

    public function down(): void
    {
        // Re-add columns to measurements
        Schema::table('inf_glm_measurements', function (Blueprint $table) {
            $table->string('file_name', 500)->nullable();
            $table->string('file_path', 1000)->nullable();
            $table->decimal('km_from', 10, 3)->nullable();
            $table->decimal('km_to', 10, 3)->nullable();
            $table->decimal('km_correction_offset', 10, 3)->default(0.0);
            $table->integer('km_correction_from_row')->nullable()->unsigned();
            $table->enum('km_correction_direction', ['forward', 'backward'])->nullable();
            $table->integer('row_count')->nullable()->unsigned();
        });

        // Restore measurement_id on rows from file
        Schema::table('inf_glm_measurement_rows', function (Blueprint $table) {
            $table->dropIndex(['measurement_file_id', 'distance']);
            $table->dropIndex(['measurement_file_id', 'row_number']);
            $table->dropForeign(['measurement_file_id']);
        });

        Schema::table('inf_glm_measurement_rows', function (Blueprint $table) {
            $table->unsignedBigInteger('measurement_id')->nullable()->after('id');
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement('
                UPDATE inf_glm_measurement_rows r
                SET measurement_id = f.measurement_id
                FROM inf_glm_measurement_files f
                WHERE f.id = r.measurement_file_id
            ');

            DB::statement('ALTER TABLE inf_glm_measurement_rows ALTER COLUMN measurement_id SET NOT NULL');
        }

        Schema::table('inf_glm_measurement_rows', function (Blueprint $table) {
            $table->foreign('measurement_id')
                ->references('id')
                ->on('inf_glm_measurements')
                ->cascadeOnDelete();
            $table->dropColumn('measurement_file_id');
            $table->index(['measurement_id', 'distance']);
            $table->index(['measurement_id', 'row_number']);
        });

        Schema::dropIfExists('inf_glm_measurement_files');
    }
};
