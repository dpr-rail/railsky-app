<?php

namespace App\Reporting;

use App\Models\User;
use App\Services\ModuleAccessService;

/**
 * The module dashboards a report can be pinned to: personnel, infrastructure and
 * reports. A dashboard is offered only if its module is enabled and the user may
 * use it — the same rule the top-bar module switcher applies.
 */
final class DashboardTargets
{
    /** Context key => installed module code. */
    public const MODULES = [
        'personnel' => 'personal_management',
        'infrastructure' => 'infrastructure_module',
        'reports' => 'report_builder',
    ];

    /** @return list<string> */
    public static function available(?User $user = null): array
    {
        $access = app(ModuleAccessService::class);

        return array_values(array_filter(
            array_keys(self::MODULES),
            fn (string $key) => $access->isModuleEnabled(self::MODULES[$key])
                && $access->userCanAccessResourceGroup(self::MODULES[$key]),
        ));
    }
}
