<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\EmployeeFunction;
use App\Models\FunctionMonitoringEventTypePermission;
use App\Models\MonitoringEventType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Pages\Page;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PermissionOverview extends Page implements HasTable
{
    use HasModuleAccess, InteractsWithTable;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected string $view = 'filament.admin.pages.permission-overview';

    protected static ?int $navigationSort = 102;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return 'heroicon-o-view-columns';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.pages.permission_overview.navigation_label');
    }

    public function getTitle(): string
    {
        return __('railsky.pages.permission_overview.navigation_label');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(FunctionMonitoringEventTypePermission::query())
            ->columns([
                TextColumn::make('employeeFunction.name')
                    ->label(t('railsky.admin.permission_overview.fields.function'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('monitoringEventType.name')
                    ->label(t('railsky.admin.permission_overview.fields.event_type'))
                    ->searchable()
                    ->sortable(),

                IconColumn::make('can_view')
                    ->label(t('railsky.admin.permission_overview.fields.can_view'))
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->alignCenter(),

                IconColumn::make('can_execute')
                    ->label(t('railsky.admin.permission_overview.fields.can_execute'))
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->alignCenter(),

                IconColumn::make('can_plan')
                    ->label(t('railsky.admin.permission_overview.fields.can_plan'))
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->alignCenter(),

                IconColumn::make('can_plan_for_others')
                    ->label(t('railsky.admin.permission_overview.fields.can_plan_for_others'))
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->alignCenter(),

                TextColumn::make('created_at')
                    ->label(t('railsky.fields.created_at'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label(t('railsky.fields.updated_at'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('employee_function_id')
                    ->label(t('railsky.admin.permission_overview.fields.function'))
                    ->options(EmployeeFunction::all()->pluck('name', 'id'))
                    ->searchable(),

                SelectFilter::make('monitoring_event_type_id')
                    ->label(t('railsky.admin.permission_overview.fields.event_type'))
                    ->options(MonitoringEventType::all()->pluck('name', 'id'))
                    ->searchable(),

                SelectFilter::make('can_execute')
                    ->label(t('railsky.admin.permission_overview.fields.can_execute'))
                    ->options([
                        1 => __('railsky.admin.permission_overview.options.yes'),
                        0 => __('railsky.admin.permission_overview.options.no'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (isset($data['value'])) {
                            $query->where('can_execute', (bool) $data['value']);
                        }
                    }),

                SelectFilter::make('can_plan')
                    ->label(t('railsky.admin.permission_overview.fields.can_plan'))
                    ->options([
                        1 => __('railsky.admin.permission_overview.options.yes'),
                        0 => __('railsky.admin.permission_overview.options.no'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (isset($data['value'])) {
                            $query->where('can_plan', (bool) $data['value']);
                        }
                    }),
            ])
            ->recordActions([
                Actions\EditAction::make()
                    ->form([
                        Select::make('employee_function_id')
                            ->label(t('railsky.admin.permission_overview.fields.function'))
                            ->options(EmployeeFunction::all()->pluck('name', 'id'))
                            ->required()
                            ->disabled(),

                        Select::make('monitoring_event_type_id')
                            ->label(t('railsky.admin.permission_overview.fields.event_type'))
                            ->options(MonitoringEventType::all()->pluck('name', 'id'))
                            ->required()
                            ->disabled(),

                        Toggle::make('can_view')
                            ->label(t('railsky.admin.permission_overview.fields.can_view_events'))
                            ->inline(false),

                        Toggle::make('can_execute')
                            ->label(t('railsky.admin.permission_overview.fields.can_execute_events'))
                            ->inline(false),

                        Toggle::make('can_plan')
                            ->label(t('railsky.admin.permission_overview.fields.can_plan_events'))
                            ->inline(false),

                        Toggle::make('can_plan_for_others')
                            ->label(t('railsky.admin.permission_overview.fields.can_plan_for_others'))
                            ->inline(false),
                    ])
                    ->modalWidth('md'),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make()
                        ->requiresConfirmation(),
                ]),
            ])
            ->defaultSort('employeeFunction.name')
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('bulk_manage')
                ->label(t('railsky.admin.permission_overview.actions.bulk_permission_management'))
                ->icon('heroicon-o-cog-6-tooth')
                ->url(route('filament.admin.pages.bulk-permission-management'))
                ->color('primary'),
        ];
    }
}
