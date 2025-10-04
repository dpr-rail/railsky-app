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
        Schema::table('monitoring_event_types', function (Blueprint $table) {
            // Rename visible_to_functions to visible_to_roles
            $table->renameColumn('visible_to_functions', 'visible_to_roles');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('monitoring_event_types', function (Blueprint $table) {
            // Revert back to visible_to_functions
            $table->renameColumn('visible_to_roles', 'visible_to_functions');
        });
    }
};
