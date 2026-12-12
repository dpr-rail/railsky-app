<?php

namespace App\Observers;

use App\Models\EmployeeActionPlan;
use App\Models\EmployeeActionPlanTask;

class EmployeeActionPlanTaskObserver
{
    /**
     * Handle the EmployeeActionPlanTask "creating" event.
     */
    public function creating(EmployeeActionPlanTask $task): void
    {
        // If sort_order is a UUID (contains hyphens) or null, set it to 0
        // The database will auto-increment from there
        if ($task->sort_order === null || is_string($task->sort_order) && str_contains($task->sort_order, '-')) {
            // Get the max sort_order for this action plan and add 1
            $maxSortOrder = EmployeeActionPlanTask::where('employee_action_plan_id', $task->employee_action_plan_id)
                ->max('sort_order');

            $task->sort_order = $maxSortOrder !== null ? $maxSortOrder + 1 : 0;
        }
    }

    /**
     * Handle the EmployeeActionPlanTask "updating" event.
     */
    public function updating(EmployeeActionPlanTask $task): void
    {
        // If sort_order is a UUID during update, fix it
        if (is_string($task->sort_order) && str_contains($task->sort_order, '-')) {
            // Keep the current sort_order from database
            $original = $task->getOriginal('sort_order');
            $task->sort_order = is_numeric($original) ? $original : 0;
        }
    }

    /**
     * Handle the EmployeeActionPlanTask "saved" event.
     * Update the parent action plan's task counts.
     */
    public function saved(EmployeeActionPlanTask $task): void
    {
        if ($task->employee_action_plan_id) {
            $this->updateActionPlanCounts($task->employee_action_plan_id);
        }
    }

    /**
     * Handle the EmployeeActionPlanTask "deleted" event.
     * Update the parent action plan's task counts.
     */
    public function deleted(EmployeeActionPlanTask $task): void
    {
        if ($task->employee_action_plan_id) {
            $this->updateActionPlanCounts($task->employee_action_plan_id);
        }
    }

    /**
     * Update the total_tasks and completed_tasks counts for an action plan
     */
    protected function updateActionPlanCounts(int $actionPlanId): void
    {
        $actionPlan = EmployeeActionPlan::find($actionPlanId);

        if ($actionPlan) {
            $actionPlan->total_tasks = $actionPlan->tasks()->count();
            $actionPlan->completed_tasks = $actionPlan->tasks()->where('status', 'completed')->count();
            $actionPlan->saveQuietly(); // Save without triggering observers
        }
    }
}
