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
            $table->date('planned_date')->nullable()->after('monitoring_event_id');
            $table->datetime('actual_date')->nullable()->after('executed_at');
            $table->string('event_type')->nullable()->after('status');
            $table->string('name')->nullable()->after('event_type');
            $table->decimal('score', 5, 1)->nullable()->after('overall_score');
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
            $table->dropColumn([
                'planned_date',
                'actual_date',
                'event_type',
                'name',
                'score',
            ]);
        });
    }
};