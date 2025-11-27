<?php

namespace App\Filament\Concerns;

use App\Services\EmployeeAccessControlService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Trait for Filament Resources that need employee access control
 *
 * Apply this trait to any Resource that deals with employees
 * to ensure users only see employees they have permission to access
 */
trait HasEmployeeAccessControl
{
    /**
     * Apply access control to the table query
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        // Get current user
        $user = Auth::user();

        if (! $user) {
            // No user = no access
            return $query->whereRaw('1 = 0');
        }

        // Apply employee access control
        $accessControlService = app(EmployeeAccessControlService::class);

        return $accessControlService->applyAccessControl($query, $user);
    }

    /**
     * Check if current user can view this employee record
     */
    public static function canView($record): bool
    {
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        // Use service to check access
        $accessControlService = app(EmployeeAccessControlService::class);

        return $accessControlService->canAccessEmployee($user, $record);
    }

    /**
     * Check if current user can edit this employee record
     * Override this method in your Resource for custom logic
     */
    public static function canEdit($record): bool
    {
        // By default, same as view permissions
        return static::canView($record);
    }

    /**
     * Check if current user can delete this employee record
     * Override this method in your Resource for custom logic
     */
    public static function canDelete($record): bool
    {
        // By default, only tenant admins can delete
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        // Super-admin can delete
        if (current_tenant_id() === null) {
            return true;
        }

        // Check if tenant admin
        return $user->roles()->where('name', 'tenant_admin')->exists();
    }
}
