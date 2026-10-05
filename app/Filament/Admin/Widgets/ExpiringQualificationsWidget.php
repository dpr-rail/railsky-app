<?php

namespace App\Filament\Admin\Widgets;

use App\Models\EmployeeQualification;
use App\Services\OperationalDivisionAccessService;
use Filament\Actions\Action;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class ExpiringQualificationsWidget extends BaseWidget
{
    public static function canView(): bool
    {
        return current_module_context() === 'personnel';
    }

    protected static ?string $heading = null;

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public function getHeading(): string
    {
        return __('railsky.widgets.expiring_qualifications.title');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                app(OperationalDivisionAccessService::class)->scopeQuery(
                    EmployeeQualification::query()
                        ->whereNotNull('expiry_date')
                        ->whereBetween('expiry_date', [now(), now()->addDays(60)])
                        ->orderBy('expiry_date', 'asc'),
                    'employee.operational_division_id'
                )
            )
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_number')
                    ->label(t('railsky.widgets.expiring_qualifications.employee_number'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('employee.first_name')
                    ->label(t('railsky.widgets.expiring_qualifications.first_name')),
                Tables\Columns\TextColumn::make('employee.last_name')
                    ->label(t('railsky.widgets.expiring_qualifications.last_name'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('qualificationType.name_de')
                    ->label(t('railsky.widgets.expiring_qualifications.qualification'))
                    ->wrap(),
                Tables\Columns\TextColumn::make('certificate_number')
                    ->label(t('railsky.widgets.expiring_qualifications.certificate_number')),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label(t('railsky.widgets.expiring_qualifications.expires'))
                    ->date()
                    ->color(fn ($record) => match (true) {
                        $record->expiry_date->isPast() => 'danger',
                        $record->expiry_date->diffInDays() <= 14 => 'danger',
                        $record->expiry_date->diffInDays() <= 30 => 'warning',
                        default => 'warning'
                    })
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label(t('railsky.widgets.expiring_qualifications.days_remaining'))
                    ->formatStateUsing(fn ($record) => $record->expiry_date->diffInDays(now(), false).' '.__('railsky.widgets.expiring_qualifications.days'))
                    ->color(fn ($record) => match (true) {
                        $record->expiry_date->isPast() => 'danger',
                        $record->expiry_date->diffInDays() <= 14 => 'danger',
                        $record->expiry_date->diffInDays() <= 30 => 'warning',
                        default => 'warning'
                    }),
            ])
            ->recordActions([
                Action::make('contact_employee')
                    ->label(t('railsky.widgets.expiring_qualifications.contact'))
                    ->icon('heroicon-o-envelope')
                    ->url(fn ($record) => "mailto:{$record->employee->email}?subject=Qualifikation%20läuft%20ab&body=Ihre%20Qualifikation%20{$record->qualificationType->name_de}%20läuft%20am%20{$record->expiry_date->format('d.m.Y')}%20ab.")
                    ->openUrlInNewTab(),
            ])
            ->emptyStateHeading(t('railsky.widgets.expiring_qualifications.no_expiring'))
            ->emptyStateDescription(t('railsky.widgets.expiring_qualifications.all_current'))
            ->emptyStateIcon('heroicon-o-academic-cap');
    }
}
