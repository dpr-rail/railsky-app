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
        // Step 1: Drop the old foreign key FIRST
        Schema::table('suspension_action_plan_tasks', function (Blueprint $table) {
            $table->dropForeign('suspension_action_plan_tasks_employee_suspension_id_foreign');
        });

        // Step 2: Create EmployeeActionPlan entries for each existing suspension with tasks
        $suspensionsWithTasks = DB::table('suspension_action_plan_tasks')
            ->select('employee_suspension_id')
            ->distinct()
            ->whereNotNull('employee_suspension_id')
            ->get();

        foreach ($suspensionsWithTasks as $row) {
            $suspension = DB::table('employee_suspensions')->find($row->employee_suspension_id);

            if ($suspension) {
                $actionPlanId = DB::table('employee_action_plans')->insertGetId([
                    'employee_id' => $suspension->employee_id,
                    'employee_suspension_id' => $suspension->id,
                    'title' => 'Maßnahmenplan für Sperrung',
                    'status' => 'in_progress',
                    'total_tasks' => 0,
                    'completed_tasks' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Update tasks to point to the new action plan
                DB::table('suspension_action_plan_tasks')
                    ->where('employee_suspension_id', $suspension->id)
                    ->update(['employee_suspension_id' => $actionPlanId]);
            }
        }

        // Step 3: Rename the table
        Schema::rename('suspension_action_plan_tasks', 'employee_action_plan_tasks');

        // Step 4: Rename column from employee_suspension_id to employee_action_plan_id
        Schema::table('employee_action_plan_tasks', function (Blueprint $table) {
            $table->renameColumn('employee_suspension_id', 'employee_action_plan_id');
        });

        // Step 5: Add new foreign key
        Schema::table('employee_action_plan_tasks', function (Blueprint $table) {
            $table->foreign('employee_action_plan_id')->references('id')->on('employee_action_plans')->cascadeOnDelete();
        });

        // Step 6: Update task counts in action plans
        $actionPlans = DB::table('employee_action_plans')->get();
        foreach ($actionPlans as $plan) {
            $totalTasks = DB::table('employee_action_plan_tasks')
                ->where('employee_action_plan_id', $plan->id)
                ->count();
            $completedTasks = DB::table('employee_action_plan_tasks')
                ->where('employee_action_plan_id', $plan->id)
                ->where('status', 'completed')
                ->count();

            DB::table('employee_action_plans')
                ->where('id', $plan->id)
                ->update([
                    'total_tasks' => $totalTasks,
                    'completed_tasks' => $completedTasks,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop new foreign key
        Schema::table('employee_action_plan_tasks', function (Blueprint $table) {
            $table->dropForeign('employee_action_plan_tasks_employee_action_plan_id_foreign');
        });

        // Rename column back
        Schema::table('employee_action_plan_tasks', function (Blueprint $table) {
            $table->renameColumn('employee_action_plan_id', 'employee_suspension_id');
        });

        // Rename table back
        Schema::rename('employee_action_plan_tasks', 'suspension_action_plan_tasks');

        // Restore old foreign key
        Schema::table('suspension_action_plan_tasks', function (Blueprint $table) {
            $table->foreign('employee_suspension_id')->references('id')->on('employee_suspensions')->cascadeOnDelete();
        });
    }
};
