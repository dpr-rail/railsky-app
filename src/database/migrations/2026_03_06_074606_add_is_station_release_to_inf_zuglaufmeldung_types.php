<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds is_station_release flag to inf_zuglaufmeldung_types.
 * When true, saving this ZLM type triggers the same section-freeing logic as Vm
 * (e.g. Abstellmeldung should free the occupied section at the station).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inf_zuglaufmeldung_types')) {
            return;
        }
        Schema::table('inf_zuglaufmeldung_types', function (Blueprint $table) {
            $table->boolean('is_station_release')->default(false)->after('is_active')
                ->comment('If true, this ZLM type frees the section/station like a Verlassensmeldung (Vm)');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('inf_zuglaufmeldung_types')) {
            return;
        }
        Schema::table('inf_zuglaufmeldung_types', function (Blueprint $table) {
            $table->dropColumn('is_station_release');
        });
    }
};
