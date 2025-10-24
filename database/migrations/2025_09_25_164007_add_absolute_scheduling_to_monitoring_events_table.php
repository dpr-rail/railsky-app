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
        Schema::table('monitoring_events', function (Blueprint $table) {
            // Absolute date scheduling
            $table->enum('scheduling_type', ['relative', 'absolute', 'hybrid'])->default('relative')->after('reminder_days_before')
                ->comment('Type of scheduling: relative to monitoring period, absolute dates, or combination');

            $table->integer('absolute_month')->nullable()->after('scheduling_type')
                ->comment('Fixed month (1-12) for absolute scheduling');

            $table->enum('absolute_day_type', ['date', 'weekday', 'relative_weekday'])->nullable()->after('absolute_month')
                ->comment('How to determine the day: fixed date, weekday, or relative weekday');

            $table->integer('absolute_day')->nullable()->after('absolute_day_type')
                ->comment('Day of month (1-31) when absolute_day_type is date');

            $table->integer('absolute_weekday')->nullable()->after('absolute_day')
                ->comment('Weekday (1=Monday, 7=Sunday) when using weekday scheduling');

            $table->integer('absolute_week_occurrence')->nullable()->after('absolute_weekday')
                ->comment('Which occurrence of weekday (1=first, 2=second, -1=last)');

            $table->json('absolute_date_rules')->nullable()->after('absolute_week_occurrence')
                ->comment('Complex rules for absolute scheduling in JSON format');
        });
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
            $table->dropColumn([
                'scheduling_type',
                'absolute_month',
                'absolute_day_type',
                'absolute_day',
                'absolute_weekday',
                'absolute_week_occurrence',
                'absolute_date_rules'
            ]);
        });
    }
};
