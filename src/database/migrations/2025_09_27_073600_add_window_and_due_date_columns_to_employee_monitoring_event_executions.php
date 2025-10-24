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
            // Remove planned_date - this should not be set when creating from cycle
            $table->dropColumn('planned_date');

            // Add proper date columns
            $table->date('due_date')->nullable()->after('monitoring_event_id');
            $table->date('window_start_date')->nullable()->after('due_date');
            $table->date('window_end_date')->nullable()->after('window_start_date');
            $table->integer('occurrence_number')->default(1)->after('window_end_date')->comment('For recurring events: 1st, 2nd, 3rd occurrence etc.');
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

        Schema::table('employee_monitoring_event_executions', function (Blueprint $table) {
            // Add back planned_date
            $table->date('planned_date')->nullable()->after('monitoring_event_id');

            // Remove new columns
            $table->dropColumn(['due_date', 'window_start_date', 'window_end_date', 'occurrence_number']);
        });
    }
};
