<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use Illuminate\Support\Facades\Schema;

/**
 * Shared authorization for the table-driven personnel API controllers.
 *
 * A user may act on a table with the Filament-equivalent permission
 * ({action}_{code}). Employees without it may only read/write their own rows,
 * and only on tables that have a self-service column; sensitive tables
 * (security events) are management-only.
 */
trait AuthorizesPersonnelTables
{
    /** Columns that never come from user input. */
    protected const PROTECTED_COLUMNS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    /** Permission code per table; everything else is covered by 'employee'. */
    protected const PERMISSION_CODES = [
        'employee_action_plans' => 'employee_action_plan',
        'employee_action_plan_tasks' => 'employee_action_plan',
        'security_events' => 'security_event',
        'security_event_involved_persons' => 'security_event',
    ];

    /** Self-service columns: a row is "own" when one of them equals the user's employee_id. */
    protected const OWNER_COLUMNS = [
        'employee_qualifications' => ['employee_id'],
        'driving_licenses' => ['employee_id'],
        'language_skills' => ['employee_id'],
        'additional_certificates' => ['employee_id'],
        'medical_examinations' => ['employee_id'],
        'employee_function_assignments' => ['employee_id'],
        'employee_division_assignments' => ['employee_id'],
        'employee_suspensions' => ['employee_id'],
        'employee_monitorings' => ['employee_id', 'supervisor_employee_id'],
        'employee_monitoring_event_executions' => ['executor_employee_id'],
        'employee_action_plans' => ['employee_id'],
        'employee_action_plan_tasks' => ['assigned_to_employee_id'],
        // security_events / security_event_involved_persons: deliberately absent (management only)
    ];

    protected function canManage(string $table, string $action): bool
    {
        $code = self::PERMISSION_CODES[$table] ?? 'employee';

        return (bool) auth()->user()?->can("{$action}_{$code}");
    }

    protected function ownsRow(string $table, array|object $row): bool
    {
        $employeeId = auth()->user()?->employee_id;
        if (! $employeeId) {
            return false;
        }
        foreach (self::OWNER_COLUMNS[$table] ?? [] as $column) {
            if ((int) (((array) $row)[$column] ?? 0) === (int) $employeeId) {
                return true;
            }
        }

        return false;
    }

    /** Restrict a query to the user's own rows unless they hold the permission. */
    protected function scopeToUser($query, string $table, string $action)
    {
        if ($this->canManage($table, $action)) {
            return $query;
        }

        $employeeId = auth()->user()?->employee_id;

        return $query->where(function ($q) use ($employeeId, $table) {
            $q->whereRaw('1 = 0'); // no link / no self-service column: matches nothing
            if ($employeeId) {
                foreach (self::OWNER_COLUMNS[$table] ?? [] as $column) {
                    $q->orWhere($column, $employeeId);
                }
            }
        });
    }

    /** Only real, non-protected columns of the table. */
    protected function writableData(string $table): array
    {
        return request()->only(array_diff(Schema::getColumnListing($table), self::PROTECTED_COLUMNS));
    }
}
