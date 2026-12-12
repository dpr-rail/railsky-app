<?php

namespace App\Services;

use App\Models\Settings;
use Illuminate\Contracts\Auth\Authenticatable;

class SettingsTabAccessService
{
    public function canAccessSettings(Authenticatable $user): bool
    {
        return $user->hasRole('admin')
            || $this->getVisibleTabs($user) !== [];
    }

    public function getVisibleTabs(Authenticatable $user): array
    {
        $tenant = Settings::current();
        if (! $tenant) {
            return [];
        }

        $isTenantAdmin = $user->hasRole('admin');

        $tabs = [];

        // General: always visible for admin
        if ($isTenantAdmin) {
            $tabs[] = 'general';
        }

        // Operating units: always visible for admin
        if ($isTenantAdmin) {
            $tabs[] = 'divisions';
        }

        // Personnel: admin or HR-related roles
        if ($tenant->hasModule('personal_management')) {
            if ($isTenantAdmin || $user->hasAnyRole(['hr_manager', 'personnel_admin'])) {
                $tabs[] = 'personnel';
            }
        }

        // Training: admin or training manager role
        if ($tenant->hasFeature('training_management')) {
            if ($isTenantAdmin || $user->hasAnyRole(['training_manager', 'training_admin'])) {
                $tabs[] = 'training';
            }
        }

        // Exams: admin only
        if ($tenant->hasFeature('exam_organization')) {
            if ($isTenantAdmin) {
                $tabs[] = 'exams';
            }
        }

        // Infrastructure: admin or infra manager
        if ($tenant->hasModule('infrastructure_module')) {
            if ($isTenantAdmin || $user->hasAnyRole(['infrastructure_manager', 'infra_admin'])) {
                $tabs[] = 'infrastructure';
            }
        }

        return $tabs;
    }

    public function isTabReadOnly(Authenticatable $user, string $tab): bool
    {
        if ($user->hasRole('admin')) {
            return false;
        }

        // Non-admin users have read-only access to tabs they can see
        return true;
    }
}
