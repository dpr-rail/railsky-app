<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First rename the table if needed
        if (Schema::hasTable('user_operating_units') && ! Schema::hasTable('user_operational_divisions')) {
            Schema::rename('user_operating_units', 'user_operational_divisions');
        }

        // Update the column name without worrying about constraints for now
        if (Schema::hasTable('user_operational_divisions') && Schema::hasColumn('user_operational_divisions', 'operating_unit_id')) {
            Schema::table('user_operational_divisions', function (Blueprint $table) {
                $table->renameColumn('operating_unit_id', 'operational_division_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse the column name
        if (Schema::hasTable('user_operational_divisions') && Schema::hasColumn('user_operational_divisions', 'operational_division_id')) {
            Schema::table('user_operational_divisions', function (Blueprint $table) {
                $table->renameColumn('operational_division_id', 'operating_unit_id');
            });
        }

        // Rename table back
        if (Schema::hasTable('user_operational_divisions') && ! Schema::hasTable('user_operating_units')) {
            Schema::rename('user_operational_divisions', 'user_operating_units');
        }
    }
};
