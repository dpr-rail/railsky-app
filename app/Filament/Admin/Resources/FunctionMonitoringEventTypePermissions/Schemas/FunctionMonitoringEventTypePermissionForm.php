<?php

namespace App\Filament\Admin\Resources\FunctionMonitoringEventTypePermissions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FunctionMonitoringEventTypePermissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Function & Event Type')
                    ->description('Select the employee function and monitoring event type for this permission')
                    ->schema([
                        Select::make('employee_function_id')
                            ->label('Employee Function')
                            ->relationship('employeeFunction', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        Select::make('monitoring_event_type_id')
                            ->label('Monitoring Event Type')
                            ->relationship('monitoringEventType', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Permissions')
                    ->description('Configure what this function can do with this event type')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Toggle::make('can_view')
                                    ->label('Can View Events')
                                    ->helperText('Can see events of this type in lists and dashboards')
                                    ->default(true)
                                    ->inline(false),
                                Toggle::make('can_execute')
                                    ->label('Can Execute Events')
                                    ->helperText('Can perform and complete events of this type')
                                    ->default(true)
                                    ->inline(false),
                                Toggle::make('can_plan')
                                    ->label('Can Plan Events')
                                    ->helperText('Can schedule events for themselves')
                                    ->default(false)
                                    ->inline(false),
                                Toggle::make('can_plan_for_others')
                                    ->label('Can Plan for Others')
                                    ->helperText('Can schedule events for other employees with same function')
                                    ->default(false)
                                    ->inline(false),
                            ]),
                    ]),
            ]);
    }
}
