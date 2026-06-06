<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Employee;
use App\Models\EmployeeQualification;
use App\Models\MedicalExamination;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PersonnelStatsWidget extends BaseWidget
{
    public static function canView(): bool
    {
        return current_module_context() === 'personnel';
    }

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        // In multi-tenant system with separate databases, no tenant_id needed
        $totalEmployees = Employee::count();
        $activeEmployees = Employee::where('status', 'active')->count();

        $expiringQualifications = EmployeeQualification::whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [now(), now()->addDays(30)])
            ->count();

        $overdueMedicals = MedicalExamination::where('next_examination_date', '<', now())
            ->count();

        return [
            Stat::make(__('railsky.widgets.stats.total_employees'), $totalEmployees)
                ->description(__('railsky.widgets.stats.total_employees_desc'))
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),

            Stat::make(__('railsky.widgets.stats.active_employees'), $activeEmployees)
                ->description(__('railsky.widgets.stats.active_employees_desc'))
                ->descriptionIcon('heroicon-o-user')
                ->color('success'),

            Stat::make(__('railsky.widgets.stats.expiring_qualifications'), $expiringQualifications)
                ->description(__('railsky.widgets.stats.expiring_qualifications_desc'))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($expiringQualifications > 0 ? 'warning' : 'success'),

            Stat::make(__('railsky.widgets.stats.overdue_medicals'), $overdueMedicals)
                ->description(__('railsky.widgets.stats.overdue_medicals_desc'))
                ->descriptionIcon('heroicon-m-heart')
                ->color($overdueMedicals > 0 ? 'danger' : 'success'),
        ];
    }
}
