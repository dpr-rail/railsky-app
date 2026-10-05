<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Employee;
use App\Models\EmployeeQualification;
use App\Models\MedicalExamination;
use App\Services\OperationalDivisionAccessService;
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
        // Same data basis as the lists: the divisions the user may access (or the one they picked).
        $scope = app(OperationalDivisionAccessService::class);

        $totalEmployees = $scope->scopeQuery(Employee::query(), 'operational_division_id')->count();
        $activeEmployees = $scope->scopeQuery(Employee::where('status', 'active'), 'operational_division_id')->count();

        $expiringQualifications = $scope->scopeQuery(
            EmployeeQualification::whereNotNull('expiry_date')->whereBetween('expiry_date', [now(), now()->addDays(30)]),
            'employee.operational_division_id'
        )->count();

        $overdueMedicals = $scope->scopeQuery(
            MedicalExamination::where('next_examination_date', '<', now()),
            'employee.operational_division_id'
        )->count();

        return [
            Stat::make(__('railsky.widgets.stats.total_employees'), $totalEmployees)
                ->description(t('railsky.widgets.stats.total_employees_desc'))
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),

            Stat::make(__('railsky.widgets.stats.active_employees'), $activeEmployees)
                ->description(t('railsky.widgets.stats.active_employees_desc'))
                ->descriptionIcon('heroicon-o-user')
                ->color('success'),

            Stat::make(__('railsky.widgets.stats.expiring_qualifications'), $expiringQualifications)
                ->description(t('railsky.widgets.stats.expiring_qualifications_desc'))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($expiringQualifications > 0 ? 'warning' : 'success'),

            Stat::make(__('railsky.widgets.stats.overdue_medicals'), $overdueMedicals)
                ->description(t('railsky.widgets.stats.overdue_medicals_desc'))
                ->descriptionIcon('heroicon-m-heart')
                ->color($overdueMedicals > 0 ? 'danger' : 'success'),
        ];
    }
}
