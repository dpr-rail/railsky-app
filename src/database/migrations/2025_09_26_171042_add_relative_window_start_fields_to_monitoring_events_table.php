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
            // Fields for defining relative window start dates
            $table->string('window_start_type')->nullable()->after('absolute_window_start_date_rules');
            $table->integer('window_start_days')->nullable()->after('window_start_type');
            $table->integer('window_start_absolute_month')->nullable()->after('window_start_days');
            $table->string('window_start_absolute_day_type')->nullable()->after('window_start_absolute_month');
            $table->integer('window_start_absolute_day')->nullable()->after('window_start_absolute_day_type');
            $table->integer('window_start_absolute_weekday')->nullable()->after('window_start_absolute_day');
            $table->integer('window_start_absolute_week_occurrence')->nullable()->after('window_start_absolute_weekday');
        });

        // Add check constraints separately
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("
                ALTER TABLE monitoring_events
                ADD CONSTRAINT monitoring_events_window_start_type_check
                CHECK (window_start_type IN ('relative_days', 'absolute_date') OR window_start_type IS NULL)
            ");

            DB::statement("
                ALTER TABLE monitoring_events
                ADD CONSTRAINT monitoring_events_window_start_absolute_day_type_check
                CHECK (window_start_absolute_day_type IN ('date', 'weekday', 'relative_weekday') OR window_start_absolute_day_type IS NULL)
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
            $table->dropCheckConstraint('monitoring_events_window_start_type_check');
            $table->dropCheckConstraint('monitoring_events_window_start_absolute_day_type_check');
            $table->dropColumn([
                'window_start_type',
                'window_start_days',
                'window_start_absolute_month',
                'window_start_absolute_day_type',
                'window_start_absolute_day',
                'window_start_absolute_weekday',
                'window_start_absolute_week_occurrence',
            ]);
        });
    }
};
