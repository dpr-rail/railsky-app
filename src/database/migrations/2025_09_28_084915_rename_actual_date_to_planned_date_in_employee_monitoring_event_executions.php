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
        Schema::table('employee_monitoring_event_executions', function (Blueprint $table) {
            $table->renameColumn('actual_date', 'planned_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_monitoring_event_executions', function (Blueprint $table) {
            $table->renameColumn('planned_date', 'actual_date');
        });
    }
};
