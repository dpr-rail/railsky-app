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
            // Timing configuration for events
            $table->integer('due_after_days')->nullable()->after('is_mandatory')
                ->comment('Days after monitoring start when this event should be due');
            $table->integer('due_before_days')->nullable()->after('due_after_days')
                ->comment('Days before monitoring end when this event must be completed');
            $table->integer('duration_minutes')->nullable()->after('due_before_days')
                ->comment('Expected duration of the event in minutes');
            $table->boolean('allows_early_completion')->default(true)->after('duration_minutes')
                ->comment('Whether the event can be completed before the due date');
            $table->integer('reminder_days_before')->nullable()->after('allows_early_completion')
                ->comment('Days before due date to send reminder');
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
                'due_after_days',
                'due_before_days',
                'duration_minutes',
                'allows_early_completion',
                'reminder_days_before',
            ]);
        });
    }
};
