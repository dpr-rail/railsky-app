<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('monitoring_events', function (Blueprint $table) {
            // Fields for defining absolute window start dates
            $table->integer('absolute_window_start_month')->nullable()->after('absolute_date_rules');
            $table->string('absolute_window_start_day_type')->nullable()->after('absolute_window_start_month');
            $table->integer('absolute_window_start_day')->nullable()->after('absolute_window_start_day_type');
            $table->integer('absolute_window_start_weekday')->nullable()->after('absolute_window_start_day');
            $table->integer('absolute_window_start_week_occurrence')->nullable()->after('absolute_window_start_weekday');
            $table->json('absolute_window_start_date_rules')->nullable()->after('absolute_window_start_week_occurrence');

        });

        // Add check constraint separately
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("
                ALTER TABLE monitoring_events
                ADD CONSTRAINT monitoring_events_absolute_window_start_day_type_check
                CHECK (absolute_window_start_day_type IN ('date', 'weekday', 'relative_weekday') OR absolute_window_start_day_type IS NULL)
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {

        // Skip for SQLite (testing environment)

        if (Schema::getConnection()->getDriverName() === 'sqlite') {

            return;

        }

        Schema::table('monitoring_events', function (Blueprint $table) {
            $table->dropCheckConstraint('monitoring_events_absolute_window_start_day_type_check');
            $table->dropColumn([
                'absolute_window_start_month',
                'absolute_window_start_day_type',
                'absolute_window_start_day',
                'absolute_window_start_weekday',
                'absolute_window_start_week_occurrence',
                'absolute_window_start_date_rules',
            ]);
        });
    }
};
