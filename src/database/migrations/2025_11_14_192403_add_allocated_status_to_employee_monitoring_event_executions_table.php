<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // PostgreSQL requires special handling for enum modifications
        DB::statement('ALTER TABLE employee_monitoring_event_executions DROP CONSTRAINT IF EXISTS employee_monitoring_event_executions_status_check');
        DB::statement('ALTER TABLE employee_monitoring_event_executions ALTER COLUMN status TYPE VARCHAR(50)');
        DB::statement("ALTER TABLE employee_monitoring_event_executions ALTER COLUMN status SET DEFAULT 'allocated'");
        DB::statement("ALTER TABLE employee_monitoring_event_executions ADD CONSTRAINT employee_monitoring_event_executions_status_check CHECK (status IN ('allocated', 'scheduled', 'in_progress', 'completed', 'cancelled'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // Revert to original enum values
        DB::statement('ALTER TABLE employee_monitoring_event_executions DROP CONSTRAINT IF EXISTS employee_monitoring_event_executions_status_check');
        DB::statement("ALTER TABLE employee_monitoring_event_executions ALTER COLUMN status SET DEFAULT 'scheduled'");
        DB::statement("ALTER TABLE employee_monitoring_event_executions ADD CONSTRAINT employee_monitoring_event_executions_status_check CHECK (status IN ('scheduled', 'in_progress', 'completed', 'cancelled'))");
    }
};
