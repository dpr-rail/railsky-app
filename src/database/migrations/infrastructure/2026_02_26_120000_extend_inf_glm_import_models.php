<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extend inf_glm_import_models for Diamond-S DAT format support.
 *
 * Bug-fix: separator was char(1) which cannot store '\t' (2 chars).
 * New fields: combined GPS column, file encoding, and event column indices.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
return new class extends Migration
{
    public function up(): void
    {
        $isSqlite = Schema::getConnection()->getDriverName() === 'sqlite';

        Schema::table('inf_glm_import_models', function (Blueprint $table) use ($isSqlite) {
            // Bug-fix: char(1) cannot store '\t' string → use string(4)
            if (! $isSqlite) {
                $table->string('separator', 4)->default(';')->change();
            }

            // Combined GPS column (Diamond-S format: "N5005,4265:E01135,2078")
            $table->integer('gps_combined_column_index')->nullable()->after('gps_lng_column_index');

            // File encoding (Diamond-S uses ISO-8859-1)
            $table->string('file_encoding', 20)->default('UTF-8')->after('gps_combined_column_index');

            // Event/comment/status column indices
            $table->integer('ereignis_column_index')->nullable()->after('file_encoding');
            $table->integer('kommentar_column_index')->nullable()->after('ereignis_column_index');
            $table->integer('status_column_index')->nullable()->after('kommentar_column_index');
        });
    }

    public function down(): void
    {
        $isSqlite = Schema::getConnection()->getDriverName() === 'sqlite';

        Schema::table('inf_glm_import_models', function (Blueprint $table) use ($isSqlite) {
            $table->dropColumn([
                'gps_combined_column_index',
                'file_encoding',
                'ereignis_column_index',
                'kommentar_column_index',
                'status_column_index',
            ]);
            if (! $isSqlite) {
                $table->char('separator', 1)->default(';')->change();
            }
        });
    }
};
