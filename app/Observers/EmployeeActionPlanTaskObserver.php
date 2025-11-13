<?php

namespace App\Observers;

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
}
