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
        // Step 1: Drop foreign key constraint from employee_action_plan_tasks
        Schema::table('employee_action_plan_tasks', function (Blueprint $table) {
            $table->dropForeign('suspension_action_plan_tasks_action_plan_task_type_id_foreign');
        });

        // Step 2: Rename the table
        Schema::rename('action_plan_task_types', 'employee_action_plan_task_types');

        // Step 3: Re-create foreign key constraint with new table name
        Schema::table('employee_action_plan_tasks', function (Blueprint $table) {
            $table->foreign('action_plan_task_type_id')
                  ->references('id')
                  ->on('employee_action_plan_task_types')
                  ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Step 1: Drop foreign key constraint
        Schema::table('employee_action_plan_tasks', function (Blueprint $table) {
            $table->dropForeign('employee_action_plan_tasks_action_plan_task_type_id_foreign');
        });

        // Step 2: Rename table back
        Schema::rename('employee_action_plan_task_types', 'action_plan_task_types');

        // Step 3: Re-create original foreign key constraint
        Schema::table('employee_action_plan_tasks', function (Blueprint $table) {
            $table->foreign('action_plan_task_type_id')
                  ->references('id')
                  ->on('action_plan_task_types')
                  ->nullOnDelete();
        });
    }
};
