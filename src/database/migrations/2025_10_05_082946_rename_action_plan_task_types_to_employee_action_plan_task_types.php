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
        $isSqlite = Schema::getConnection()->getDriverName() === 'sqlite';

        // Step 1: Drop foreign key constraint from employee_action_plan_tasks (if exists)
        if (! $isSqlite && Schema::hasTable('employee_action_plan_tasks')) {
            $constraintExists = DB::selectOne(
                "SELECT constraint_name FROM information_schema.table_constraints
                 WHERE table_name = 'employee_action_plan_tasks'
                 AND constraint_name = 'employee_action_plan_tasks_action_plan_task_type_id_foreign'"
            );

            if ($constraintExists) {
                DB::statement('ALTER TABLE employee_action_plan_tasks DROP CONSTRAINT employee_action_plan_tasks_action_plan_task_type_id_foreign');
            }
        }

        // Step 2: Rename the table (only if old table exists)
        if (Schema::hasTable('action_plan_task_types') && ! Schema::hasTable('employee_action_plan_task_types')) {
            Schema::rename('action_plan_task_types', 'employee_action_plan_task_types');
        }

        // Step 3: Re-create foreign key constraint with new table name (skip for SQLite)
        if (! $isSqlite && Schema::hasTable('employee_action_plan_tasks') && Schema::hasTable('employee_action_plan_task_types')) {
            $constraintExists = DB::selectOne(
                "SELECT constraint_name FROM information_schema.table_constraints
                 WHERE table_name = 'employee_action_plan_tasks'
                 AND constraint_name = 'employee_action_plan_tasks_action_plan_task_type_id_foreign'"
            );

            if (! $constraintExists) {
                Schema::table('employee_action_plan_tasks', function (Blueprint $table) {
                    $table->foreign('action_plan_task_type_id')
                        ->references('id')
                        ->on('employee_action_plan_task_types')
                        ->nullOnDelete();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $isSqlite = Schema::getConnection()->getDriverName() === 'sqlite';

        if (! $isSqlite && Schema::hasTable('employee_action_plan_tasks')) {
            Schema::table('employee_action_plan_tasks', function (Blueprint $table) {
                $table->dropForeign(['action_plan_task_type_id']);
            });
        }

        if (Schema::hasTable('employee_action_plan_task_types') && ! Schema::hasTable('action_plan_task_types')) {
            Schema::rename('employee_action_plan_task_types', 'action_plan_task_types');
        }

        if (! $isSqlite && Schema::hasTable('employee_action_plan_tasks') && Schema::hasTable('action_plan_task_types')) {
            Schema::table('employee_action_plan_tasks', function (Blueprint $table) {
                $table->foreign('action_plan_task_type_id')
                    ->references('id')
                    ->on('action_plan_task_types')
                    ->nullOnDelete();
            });
        }
    }
};
