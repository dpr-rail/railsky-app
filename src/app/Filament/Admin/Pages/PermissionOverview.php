<?php

namespace App\Filament\Admin\Pages;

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
    use InteractsWithTable;

    protected string $view = 'filament.admin.pages.permission-overview';

    protected static ?int $navigationSort = 102;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return 'heroicon-o-view-columns';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.administration');
    }

    public static function getNavigationLabel(): string
    {
        return 'Permission Overview';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(FunctionMonitoringEventTypePermission::query())
            ->columns([
                TextColumn::make('employeeFunction.name')
                    ->label('Employee Function')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('monitoringEventType.name')
                    ->label('Event Type')
                    ->searchable()
                    ->sortable(),

                IconColumn::make('can_view')
                    ->label('View')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->alignCenter(),

                IconColumn::make('can_execute')
                    ->label('Execute')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->alignCenter(),

                IconColumn::make('can_plan')
                    ->label('Plan')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->alignCenter(),

                IconColumn::make('can_plan_for_others')
                    ->label('Plan for Others')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->alignCenter(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('employee_function_id')
                    ->label('Function')
                    ->options(EmployeeFunction::all()->pluck('name', 'id'))
                    ->searchable(),

                SelectFilter::make('monitoring_event_type_id')
                    ->label('Event Type')
                    ->options(MonitoringEventType::all()->pluck('name', 'id'))
                    ->searchable(),

                SelectFilter::make('can_execute')
                    ->label('Can Execute')
                    ->options([
                        1 => 'Yes',
                        0 => 'No',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (isset($data['value'])) {
                            $query->where('can_execute', (bool) $data['value']);
                        }
                    }),

                SelectFilter::make('can_plan')
                    ->label('Can Plan')
                    ->options([
                        1 => 'Yes',
                        0 => 'No',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (isset($data['value'])) {
                            $query->where('can_plan', (bool) $data['value']);
                        }
                    }),
            ])
            ->actions([
                Actions\EditAction::make()
                    ->form([
                        Select::make('employee_function_id')
                            ->label('Employee Function')
                            ->options(EmployeeFunction::all()->pluck('name', 'id'))
                            ->required()
                            ->disabled(),

                        Select::make('monitoring_event_type_id')
                            ->label('Monitoring Event Type')
                            ->options(MonitoringEventType::all()->pluck('name', 'id'))
                            ->required()
                            ->disabled(),

                        Toggle::make('can_view')
                            ->label('Can View Events')
                            ->inline(false),

                        Toggle::make('can_execute')
                            ->label('Can Execute Events')
                            ->inline(false),

                        Toggle::make('can_plan')
                            ->label('Can Plan Events')
                            ->inline(false),

                        Toggle::make('can_plan_for_others')
                            ->label('Can Plan for Others')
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
                ->label('Bulk Permission Management')
                ->icon('heroicon-o-cog-6-tooth')
                ->url(route('filament.admin.pages.bulk-permission-management'))
                ->color('primary'),
        ];
    }
}
