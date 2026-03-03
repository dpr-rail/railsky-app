<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Move interval_months from inf_inspection_cycles to inf_inspection_events.
 *
 * Each inspection event now defines its own interval (months until the next event
 * in the cycle sequence). The cycle's total duration is the sum of all event intervals.
 *
 * Module: Infrastructure
 */
return new class extends Migration
{
    public function up(): void
    {
        // Add interval_months to events
        Schema::table('inf_inspection_events', function (Blueprint $table) {
            $table->integer('interval_months')->default(12)->after('sort_order');
        });

        // Migrate existing data: copy cycle interval to all its events
        DB::statement('
            UPDATE inf_inspection_events
            SET interval_months = (
                SELECT COALESCE(c.interval_months, 12)
                FROM inf_inspection_cycles c
                WHERE c.id = inf_inspection_events.inspection_cycle_id
            )
        ');

        // Remove interval_months from cycles
        Schema::table('inf_inspection_cycles', function (Blueprint $table) {
            $table->dropColumn('interval_months');
        });
    }

    public function down(): void
    {
        // Re-add interval_months to cycles
        Schema::table('inf_inspection_cycles', function (Blueprint $table) {
            $table->integer('interval_months')->default(12)->after('description');
        });

        // Migrate back: set cycle interval to sum of its event intervals
        DB::statement('
            UPDATE inf_inspection_cycles
            SET interval_months = COALESCE((
                SELECT SUM(e.interval_months)
                FROM inf_inspection_events e
                WHERE e.inspection_cycle_id = inf_inspection_cycles.id
                  AND e.deleted_at IS NULL
            ), 12)
        ');

        // Remove interval_months from events
        Schema::table('inf_inspection_events', function (Blueprint $table) {
            $table->dropColumn('interval_months');
        });
    }
};
