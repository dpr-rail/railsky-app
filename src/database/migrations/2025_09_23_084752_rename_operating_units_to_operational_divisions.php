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
        // Rename the table
        Schema::rename('operating_units', 'operational_divisions');

        // Update foreign key references in other tables
        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['operating_unit_id']);
            $table->renameColumn('operating_unit_id', 'operational_division_id');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->foreign('operational_division_id')->references('id')->on('operational_divisions')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse foreign key references
        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['operational_division_id']);
            $table->renameColumn('operational_division_id', 'operating_unit_id');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->foreign('operating_unit_id')->references('id')->on('operating_units')->onDelete('cascade');
        });

        // Rename table back
        Schema::rename('operational_divisions', 'operating_units');
    }
};
