<?php

namespace App\Observers;

use App\Models\Employee;
use App\Services\EmployeeAccessControlService;

/**
 * Observer to clear access control cache when employee relationships change
 */
class EmployeeAccessControlObserver
{
    private EmployeeAccessControlService $accessControlService;

    public function __construct(EmployeeAccessControlService $accessControlService)
    {
        $this->accessControlService = $accessControlService;
    }

    /**
     * Handle the Employee "created" event.
     */
    public function created(Employee $employee): void
    {
        $this->clearRelatedCaches($employee);
    }

    /**
     * Handle the Employee "updated" event.
     */
    public function updated(Employee $employee): void
    {
        // Only clear cache if relevant fields changed
        if ($this->hasRelevantChanges($employee)) {
            $this->clearRelatedCaches($employee);
        }
    }

    /**
     * Handle the Employee "deleted" event.
     */
    public function deleted(Employee $employee): void
    {
        $this->clearRelatedCaches($employee);
    }

    /**
     * Handle the Employee "restored" event.
     */
    public function restored(Employee $employee): void
    {
        $this->clearRelatedCaches($employee);
    }

    /**
     * Check if employee has changes to access-relevant fields
     */
    private function hasRelevantChanges(Employee $employee): bool
    {
        return $employee->isDirty([
            'supervisor_id',
            'operational_division_id',
            'deployment_location',
            'tenant_id',
        ]);
    }

    /**
     * Clear caches for all users who might access this employee
     */
    private function clearRelatedCaches(Employee $employee): void
    {
        $this->accessControlService->clearRelatedUsersCache($employee);
    }
}
