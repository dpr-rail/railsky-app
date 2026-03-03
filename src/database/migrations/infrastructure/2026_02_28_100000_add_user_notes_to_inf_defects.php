<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add user_notes column to inf_defects for inspector comments in GLM visualization.
 *
 * Module: Infrastructure — Feature: inf_track_geometry / inf_inspection_management
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_defects', function (Blueprint $table) {
            $table->text('user_notes')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('inf_defects', function (Blueprint $table) {
            $table->dropColumn('user_notes');
        });
    }
};
