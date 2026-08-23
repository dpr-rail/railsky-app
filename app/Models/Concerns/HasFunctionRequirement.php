<?php

namespace App\Models\Concerns;

/**
 * For models with a `required_for_functions` json column (array of EmployeeFunction IDs, or
 * empty/null): centralizes the "does this entry apply to function X" check used both by the
 * employee onboarding wizard (filtering selectable options) and the employee overview page
 * (grouping the employee's existing records by function).
 */
trait HasFunctionRequirement
{
    public function appliesToFunction(?int $functionId): bool
    {
        $allowed = $this->required_for_functions;

        if (empty($allowed)) {
            return true; // no restriction = applies to every function
        }

        return $functionId !== null && in_array((int) $functionId, array_map('intval', $allowed), true);
    }
}
