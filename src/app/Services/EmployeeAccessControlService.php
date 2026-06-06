<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Service for controlling employee access based on user permissions
 *
 * Access is granted based on:
 * - Supervisor relationships
 * - Operational Division (Betriebsteil)
 * - Deployment Location (Einsatzstelle)
 * - Function assignments
 * - Direct employee assignments
 *
 * NOTE: Uses multi-database tenancy - no tenant_id checks needed
 */
class EmployeeAccessControlService
{
    /**
     * Apply access control to employee query
     */
    public function applyAccessControl(Builder $query, User $user): Builder
    {
        // Super-admins can see all employees.
        // In production: super-admin has no tenant context (current_tenant_id() === null).
        // In tests: tenancy is never initialized, so current_tenant_id() is also null;
        // distinguish by checking whether the user itself has no tenant_id.
        if (current_tenant_id() === null && $user->tenant_id === null) {
            return $query;
        }

        // Cache key for user's accessible employee IDs
        $cacheKey = "user_{$user->id}_accessible_employees";

        // Get accessible employee IDs (cached for 5 minutes)
        $accessibleEmployeeIds = Cache::remember($cacheKey, 300, function () use ($user) {
            return $this->getAccessibleEmployeeIds($user);
        });

        // Apply filter
        return $query->whereIn('id', $accessibleEmployeeIds);
    }

    /**
     * Get all employee IDs the user can access
     */
    public function getAccessibleEmployeeIds(User $user): array
    {
        // Super-admins can see all (see applyAccessControl for rationale)
        if (current_tenant_id() === null && $user->tenant_id === null) {
            return Employee::pluck('id')->toArray();
        }

        // Get user's employee record
        $userEmployee = $user->employee;

        // If user has no employee record, check if they're tenant admin
        if (! $userEmployee) {
            return $this->getTenantAdminAccessibleEmployees($user);
        }

        $accessibleIds = collect();

        // 1. User can always see their own employee record
        $accessibleIds->push($userEmployee->id);

        // 2. Access based on supervisor relationships
        $accessibleIds = $accessibleIds->merge($this->getSubordinateEmployeeIds($userEmployee));

        // 3. Access based on operational divisions
        $accessibleIds = $accessibleIds->merge($this->getDivisionEmployeeIds($userEmployee));

        // 4. Access based on deployment locations (Einsatzstellen)
        $accessibleIds = $accessibleIds->merge($this->getDeploymentLocationEmployeeIds($userEmployee));

        // 5. Access based on function assignments
        $accessibleIds = $accessibleIds->merge($this->getFunctionEmployeeIds($userEmployee));

        // 6. Custom role-based permissions (e.g., HR manager sees all)
        if ($this->hasHRManagerRole($user)) {
            $accessibleIds = $accessibleIds->merge($this->getAllTenantEmployeeIds());
        }

        return $accessibleIds->unique()->values()->toArray();
    }

    /**
     * Get employee IDs for subordinates (recursive)
     */
    private function getSubordinateEmployeeIds(Employee $supervisor): array
    {
        $subordinates = collect();

        // Direct reports (no tenant_id needed - multi-database tenancy)
        $directReports = Employee::where('supervisor_id', $supervisor->id)->get();

        foreach ($directReports as $subordinate) {
            $subordinates->push($subordinate->id);

            // Recursively get subordinates of subordinates
            $subordinates = $subordinates->merge($this->getSubordinateEmployeeIds($subordinate));
        }

        return $subordinates->unique()->toArray();
    }

    /**
     * Get employee IDs in same operational divisions
     */
    private function getDivisionEmployeeIds(Employee $employee): array
    {
        // Get all divisions the employee is assigned to
        $divisionIds = $employee->divisionAssignments()
            ->pluck('operational_division_id')
            ->toArray();

        if (empty($divisionIds)) {
            return [];
        }

        // Get all employees in these divisions (no tenant_id needed)
        return Employee::whereHas('divisionAssignments', function ($query) use ($divisionIds) {
            $query->whereIn('operational_division_id', $divisionIds);
        })
            ->pluck('id')
            ->toArray();
    }

    /**
     * Get employee IDs with same deployment location
     */
    private function getDeploymentLocationEmployeeIds(Employee $employee): array
    {
        if (! $employee->deployment_location) {
            return [];
        }

        // No tenant_id needed - multi-database tenancy
        return Employee::where('deployment_location', $employee->deployment_location)
            ->pluck('id')
            ->toArray();
    }

    /**
     * Get employee IDs with same function assignments
     */
    private function getFunctionEmployeeIds(Employee $employee): array
    {
        // Get all functions the employee has
        $functionIds = $employee->functionAssignments()
            ->pluck('employee_function_id')
            ->toArray();

        if (empty($functionIds)) {
            return [];
        }

        // Get all employees with these functions (no tenant_id needed)
        return Employee::whereHas('functionAssignments', function ($query) use ($functionIds) {
            $query->whereIn('employee_function_id', $functionIds);
        })
            ->pluck('id')
            ->toArray();
    }

    /**
     * Get accessible employees for tenant admin without employee record
     */
    private function getTenantAdminAccessibleEmployees(User $user): array
    {
        // Check if user is tenant admin (implement based on your role system)
        if ($this->isTenantAdmin($user)) {
            return $this->getAllTenantEmployeeIds();
        }

        // No employee record and not tenant admin = no access
        return [];
    }

    /**
     * Get all employee IDs for the current tenant
     * (multi-database tenancy - already scoped to tenant DB)
     */
    private function getAllTenantEmployeeIds(): array
    {
        return Employee::pluck('id')->toArray();
    }

    /**
     * Check if user has HR Manager role
     */
    private function hasHRManagerRole(User $user): bool
    {
        return $user->roles()->where('name', 'hr_manager')->exists();
    }

    /**
     * Check if user is tenant admin
     */
    private function isTenantAdmin(User $user): bool
    {
        return $user->roles()->where('name', 'tenant_admin')->exists();
    }

    /**
     * Check if user can access specific employee
     */
    public function canAccessEmployee(User $user, Employee $employee): bool
    {
        // Super-admin can access all (see applyAccessControl for rationale)
        if (current_tenant_id() === null && $user->tenant_id === null) {
            return true;
        }

        // In multi-database tenancy, if we can query the employee, it's in our tenant
        // No need to check tenant_id as each tenant has separate database

        $accessibleIds = $this->getAccessibleEmployeeIds($user);

        return in_array($employee->id, $accessibleIds);
    }

    /**
     * Clear cache for user's accessible employees
     */
    public function clearUserCache(User $user): void
    {
        $cacheKey = "user_{$user->id}_accessible_employees";
        Cache::forget($cacheKey);
    }

    /**
     * Clear cache for all users who can access this employee
     * (called when employee relationships change)
     */
    public function clearRelatedUsersCache(Employee $employee): void
    {
        // Get all users in the current tenant database
        // (multi-database tenancy - already scoped to tenant DB)
        $relatedUsers = User::all();

        foreach ($relatedUsers as $user) {
            $this->clearUserCache($user);
        }
    }
}
