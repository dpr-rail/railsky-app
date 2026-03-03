<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Add time window fields to inspection tables.
 *
 * Replaces interval_months on events with window_start_month/window_end_month
 * (months from cycle start). Adds cycle_duration_months to cycles.
 * Adds concrete window dates to executions.
 *
 * Module: Infrastructure
 */
return new class extends Migration
{
    public function up(): void
    {
        // Add cycle_duration_months to cycles
        Schema::table('inf_inspection_cycles', function (Blueprint $table) {
            $table->integer('cycle_duration_months')->default(12)->after('description');
        });

        // Add window fields to events, then drop interval_months
        Schema::table('inf_inspection_events', function (Blueprint $table) {
            $table->integer('window_start_month')->default(0)->after('sort_order');
            $table->integer('window_end_month')->default(12)->after('window_start_month');
        });

        // Migrate data: set window_start_month based on cumulative interval_months
        // and window_end_month = window_start_month + interval_months
        // Also set cycle_duration_months = sum of all event intervals
        $cycles = DB::table('inf_inspection_cycles')->get();
        foreach ($cycles as $cycle) {
            $events = DB::table('inf_inspection_events')
                ->where('inspection_cycle_id', $cycle->id)
                ->whereNull('deleted_at')
                ->orderBy('sort_order')
                ->get();

            $cumulativeMonths = 0;
            $totalDuration = 0;

            foreach ($events as $event) {
                $intervalMonths = $event->interval_months ?? 12;

                DB::table('inf_inspection_events')
                    ->where('id', $event->id)
                    ->update([
                        'window_start_month' => $cumulativeMonths,
                        'window_end_month' => $cumulativeMonths + $intervalMonths,
                    ]);

                $cumulativeMonths += $intervalMonths;
                $totalDuration += $intervalMonths;
            }

            if ($totalDuration > 0) {
                DB::table('inf_inspection_cycles')
                    ->where('id', $cycle->id)
                    ->update(['cycle_duration_months' => $totalDuration]);
            }
        }

        // Drop interval_months from events
        Schema::table('inf_inspection_events', function (Blueprint $table) {
            $table->dropColumn('interval_months');
        });

        // Add window dates to executions
        Schema::table('inf_inspection_executions', function (Blueprint $table) {
            $table->date('window_start_date')->nullable()->after('planned_date');
            $table->date('window_end_date')->nullable()->after('window_start_date');
        });
    }

    public function down(): void
    {
        // Re-add interval_months to events
        Schema::table('inf_inspection_events', function (Blueprint $table) {
            $table->integer('interval_months')->default(12)->after('sort_order');
        });

        // Migrate back: interval_months = window_end_month - window_start_month
        DB::statement('
            UPDATE inf_inspection_events
            SET interval_months = window_end_month - window_start_month
        ');

        // Drop window fields from events
        Schema::table('inf_inspection_events', function (Blueprint $table) {
            $table->dropColumn(['window_start_month', 'window_end_month']);
        });

        // Drop cycle_duration_months from cycles
        Schema::table('inf_inspection_cycles', function (Blueprint $table) {
            $table->dropColumn('cycle_duration_months');
        });

        // Drop window dates from executions
        Schema::table('inf_inspection_executions', function (Blueprint $table) {
            $table->dropColumn(['window_start_date', 'window_end_date']);
        });
    }
};
