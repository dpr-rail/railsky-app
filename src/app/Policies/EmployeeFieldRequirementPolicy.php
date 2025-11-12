<?php

namespace App\Policies;

use App\Models\EmployeeFieldRequirement;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EmployeeFieldRequirementPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Only tenant_admin can configure fields
        return $user->user_type === 'tenant_admin';
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, EmployeeFieldRequirement $employeeFieldRequirement): bool
    {
        // Only tenant_admin can view field configurations
        return $user->user_type === 'tenant_admin';
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Only tenant_admin can create field configurations
        return $user->user_type === 'tenant_admin';
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, EmployeeFieldRequirement $employeeFieldRequirement): bool
    {
        // Only tenant_admin can update field configurations
        return $user->user_type === 'tenant_admin';
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, EmployeeFieldRequirement $employeeFieldRequirement): bool
    {
        // Only tenant_admin can delete field configurations
        return $user->user_type === 'tenant_admin';
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, EmployeeFieldRequirement $employeeFieldRequirement): bool
    {
        return $user->user_type === 'tenant_admin';
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, EmployeeFieldRequirement $employeeFieldRequirement): bool
    {
        return $user->user_type === 'tenant_admin';
    }
}
