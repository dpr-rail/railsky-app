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
            // Recurrence settings for absolute events
            $table->boolean('is_recurring')->default(false)->after('absolute_date_rules')
                ->comment('Whether this absolute event recurs multiple times');

            $table->enum('recurrence_pattern', ['yearly', 'monthly', 'custom'])->nullable()->after('is_recurring')
                ->comment('How often the absolute event repeats');

            $table->integer('recurrence_interval')->nullable()->after('recurrence_pattern')
                ->comment('Interval between recurrences (e.g., every 2 years)');

            $table->integer('max_occurrences')->nullable()->after('recurrence_interval')
                ->comment('Maximum number of occurrences within monitoring period');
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
                'is_recurring',
                'recurrence_pattern',
                'recurrence_interval',
                'max_occurrences'
            ]);
        });
    }
};
