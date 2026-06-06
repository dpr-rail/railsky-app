<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module: Infrastructure | Feature: inf_level_crossing
 * Adds crossing angle field (alpha in QII) to inf_level_crossings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_level_crossings', function (Blueprint $table) {
            $table->decimal('crossing_angle_deg', 4, 1)->default(90.0)
                ->after('km_ldb')
                ->comment('Kreuzungswinkel Alpha im QII zwischen Straße und Bahn (10–90°). Standard 90° = rechtwinklig.');
        });
    }

    public function down(): void
    {
        Schema::table('inf_level_crossings', function (Blueprint $table) {
            $table->dropColumn('crossing_angle_deg');
        });
    }
};
