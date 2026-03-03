<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add zmb_code column to inf_zuglaufmeldung_types table.
 * Allows linking timetable Zuglaufmeldung codes to Zugmeldebuch abbreviations.
 * e.g. code='ZLM' (timetable code), zmb_code='Ve' (Zugmeldebuch abbreviation)
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_zuglaufmeldung_types', function (Blueprint $table) {
            $table->string('zmb_code')->nullable()->after('code')
                ->comment('Short code used in the Zugmeldebuch (e.g. Ve, Ak, Fe, FsE)');
        });
    }

    public function down(): void
    {
        Schema::table('inf_zuglaufmeldung_types', function (Blueprint $table) {
            $table->dropColumn('zmb_code');
        });
    }
};
