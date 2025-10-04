<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MonitoringEventResource\Pages;
use App\Models\MonitoringEvent;
use App\Models\MonitoringCycle;
use App\Models\MonitoringEventType;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;

class MonitoringEventResource extends Resource
{
    protected static ?string $model = MonitoringEvent::class;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-calendar-days";

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.monitoring_event.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.monitoring_event.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.monitoring_event.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.administration');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Event Details')
                    ->schema([
                        Forms\Components\Select::make('monitoring_cycle_id')
                            ->label('Monitoring Cycle')
                            ->options(MonitoringCycle::pluck('name', 'id')->toArray())
                            ->required(),
                        Forms\Components\Select::make('monitoring_event_type_id')
                            ->label('Event Type')
                            ->options(MonitoringEventType::pluck('name', 'id')->toArray())
                            ->required(),
                        Forms\Components\TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label('Description')
                            ->rows(3),
                        Forms\Components\Toggle::make('is_mandatory')
                            ->label('Mandatory')
                            ->default(false),
                    ])->columns(2),

                Section::make('Timing Configuration')
                    ->description('Define when this event should be scheduled within the monitoring period')
                    ->schema([
                        Forms\Components\Select::make('scheduling_type')
                            ->label('Scheduling Type')
                            ->options([
                                'relative' => 'Relative to monitoring period',
                                'absolute' => 'Fixed absolute date',
                                'hybrid' => 'Absolute date with fallback'
                            ])
                            ->default('relative')
                            ->reactive(),

                        // Relative scheduling fields
                        Forms\Components\TextInput::make('due_after_days')
                            ->label('Due Date - Earliest (Days)')
                            ->helperText(__('railsky.help.event_due_earliest'))
                            ->numeric()
                            ->minValue(0)
                            ->visible(fn ($get) => in_array($get('scheduling_type'), ['relative', 'hybrid'])),
                        Forms\Components\TextInput::make('due_before_days')
                            ->label('Due Date - Latest (Days)')
                            ->helperText(__('railsky.help.event_completion_deadline'))
                            ->numeric()
                            ->minValue(0)
                            ->visible(fn ($get) => in_array($get('scheduling_type'), ['relative', 'hybrid'])),

                        // Relative window start configuration
                        Section::make('Time Window Start Configuration (Optional)')
                            ->description('Define when the time window starts for this relative event. If not defined, uses earliest due date (due_after_days).')
                            ->visible(fn ($get) => in_array($get('scheduling_type'), ['relative', 'hybrid']))
                            ->schema([
                                Forms\Components\Select::make('window_start_type')
                                    ->label('Window Start Type')
                                    ->options([
                                        'relative_days' => 'Relative to cycle start (days)',
                                        'absolute_date' => 'Fixed absolute date'
                                    ])
                                    ->reactive(),

                                Forms\Components\TextInput::make('window_start_days')
                                    ->label('Window Start Days')
                                    ->helperText(__('railsky.help.days_after_cycle_start'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->visible(fn ($get) => $get('window_start_type') === 'relative_days'),

                                Forms\Components\Select::make('window_start_absolute_month')
                                    ->label('Window Start Month')
                                    ->options([
                                        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                                    ])
                                    ->visible(fn ($get) => $get('window_start_type') === 'absolute_date')
                                    ->reactive(),

                                Forms\Components\Select::make('window_start_absolute_day_type')
                                    ->label('Window Start Date Type')
                                    ->options([
                                        'date' => 'Fixed date (e.g., 1st of month)',
                                        'relative_weekday' => 'Relative weekday (e.g., 1st Monday)'
                                    ])
                                    ->visible(fn ($get) => $get('window_start_type') === 'absolute_date' && $get('window_start_absolute_month'))
                                    ->reactive(),

                                Forms\Components\TextInput::make('window_start_absolute_day')
                                    ->label('Window Start Day')
                                    ->helperText(__('railsky.help.day_of_month'))
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(31)
                                    ->visible(fn ($get) => $get('window_start_type') === 'absolute_date' && $get('window_start_absolute_day_type') === 'date'),

                                Forms\Components\Select::make('window_start_absolute_weekday')
                                    ->label('Window Start Weekday')
                                    ->options([
                                        1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
                                        5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'
                                    ])
                                    ->visible(fn ($get) => $get('window_start_type') === 'absolute_date' && $get('window_start_absolute_day_type') === 'relative_weekday'),

                                Forms\Components\Select::make('window_start_absolute_week_occurrence')
                                    ->label('Window Start Week Occurrence')
                                    ->options([
                                        1 => '1st occurrence',
                                        2 => '2nd occurrence',
                                        3 => '3rd occurrence',
                                        4 => '4th occurrence',
                                        -1 => 'Last occurrence'
                                    ])
                                    ->visible(fn ($get) => $get('window_start_type') === 'absolute_date' && $get('window_start_absolute_day_type') === 'relative_weekday'),
                            ]),

                        // Absolute scheduling fields
                        Forms\Components\Select::make('absolute_month')
                            ->label('Fixed Month')
                            ->options([
                                1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                            ])
                            ->visible(fn ($get) => in_array($get('scheduling_type'), ['absolute', 'hybrid'])),

                        Forms\Components\Select::make('absolute_day_type')
                            ->label('Date Type')
                            ->options([
                                'date' => 'Fixed date (e.g., 15th of month)',
                                'relative_weekday' => 'Relative weekday (e.g., 2nd Saturday)'
                            ])
                            ->visible(fn ($get) => in_array($get('scheduling_type'), ['absolute', 'hybrid']))
                            ->reactive(),

                        Forms\Components\TextInput::make('absolute_day')
                            ->label('Day of Month')
                            ->helperText(__('railsky.help.day_of_month'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(31)
                            ->visible(fn ($get) => $get('absolute_day_type') === 'date'),

                        Forms\Components\Select::make('absolute_weekday')
                            ->label('Weekday')
                            ->options([
                                1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
                                5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'
                            ])
                            ->visible(fn ($get) => $get('absolute_day_type') === 'relative_weekday'),

                        Forms\Components\Select::make('absolute_week_occurrence')
                            ->label('Week Occurrence')
                            ->options([
                                1 => '1st occurrence',
                                2 => '2nd occurrence',
                                3 => '3rd occurrence',
                                4 => '4th occurrence',
                                -1 => 'Last occurrence'
                            ])
                            ->visible(fn ($get) => $get('absolute_day_type') === 'relative_weekday'),

                        // Absolute window start fields
                        Section::make('Time Window Start (Optional)')
                            ->description('Define when the time window starts for this absolute event. If not defined, defaults to due date or relative timing.')
                            ->visible(fn ($get) => in_array($get('scheduling_type'), ['absolute', 'hybrid']))
                            ->schema([
                                Forms\Components\Select::make('absolute_window_start_month')
                                    ->label('Window Start Month')
                                    ->options([
                                        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                                    ])
                                    ->reactive(),

                                Forms\Components\Select::make('absolute_window_start_day_type')
                                    ->label('Window Start Date Type')
                                    ->options([
                                        'date' => 'Fixed date (e.g., 1st of month)',
                                        'relative_weekday' => 'Relative weekday (e.g., 1st Monday)'
                                    ])
                                    ->visible(fn ($get) => $get('absolute_window_start_month'))
                                    ->reactive(),

                                Forms\Components\TextInput::make('absolute_window_start_day')
                                    ->label('Window Start Day')
                                    ->helperText(__('railsky.help.day_of_month'))
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(31)
                                    ->visible(fn ($get) => $get('absolute_window_start_day_type') === 'date'),

                                Forms\Components\Select::make('absolute_window_start_weekday')
                                    ->label('Window Start Weekday')
                                    ->options([
                                        1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
                                        5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'
                                    ])
                                    ->visible(fn ($get) => $get('absolute_window_start_day_type') === 'relative_weekday'),

                                Forms\Components\Select::make('absolute_window_start_week_occurrence')
                                    ->label('Window Start Week Occurrence')
                                    ->options([
                                        1 => '1st occurrence',
                                        2 => '2nd occurrence',
                                        3 => '3rd occurrence',
                                        4 => '4th occurrence',
                                        -1 => 'Last occurrence'
                                    ])
                                    ->visible(fn ($get) => $get('absolute_window_start_day_type') === 'relative_weekday'),
                            ]),

                        // Recurrence settings
                        Forms\Components\Toggle::make('is_recurring')
                            ->label('Recurring Event')
                            ->helperText(__('railsky.help.create_multiple_occurrences'))
                            ->visible(fn ($get) => in_array($get('scheduling_type'), ['absolute', 'hybrid']))
                            ->reactive(),

                        Forms\Components\Select::make('recurrence_pattern')
                            ->label('Recurrence Pattern')
                            ->options([
                                'yearly' => 'Yearly (same date/weekday each year)',
                                'monthly' => 'Monthly (same date/weekday each month)',
                                'custom' => 'Custom interval'
                            ])
                            ->default('yearly')
                            ->visible(fn ($get) => $get('is_recurring')),

                        Forms\Components\TextInput::make('max_occurrences')
                            ->label('Maximum Occurrences')
                            ->helperText(__('railsky.help.limit_occurrences'))
                            ->numeric()
                            ->minValue(1)
                            ->visible(fn ($get) => $get('is_recurring')),

                        // Common fields
                        Forms\Components\TextInput::make('duration_minutes')
                            ->label('Expected Duration (Minutes)')
                            ->helperText(__('railsky.help.expected_duration'))
                            ->numeric()
                            ->minValue(1),
                        Forms\Components\Toggle::make('allows_early_completion')
                            ->label('Allow Early Completion')
                            ->helperText(__('railsky.help.early_completion_allowed'))
                            ->default(true),
                        Forms\Components\TextInput::make('reminder_days_before')
                            ->label('Reminder (Days Before)')
                            ->helperText(__('railsky.help.reminder_days_before'))
                            ->numeric()
                            ->minValue(1),
                    ])->columns(2),

                Section::make('Evaluation Criteria')
                    ->schema([
                        Forms\Components\Repeater::make('evaluation_criteria')
                            ->label('Evaluation Criteria')
                            ->schema([
                                Forms\Components\TextInput::make('criterion')
                                    ->label('Criterion')
                                    ->required(),
                                Forms\Components\Select::make('rating_type')
                                    ->label('Rating Type')
                                    ->options([
                                        'numeric' => 'Numeric Scale (1-10)',
                                        'likert_5' => 'Likert 5-Point Scale',
                                        'performance' => 'Performance Scale',
                                        'presence' => 'Present/Not Present',
                                        'custom' => 'Custom Scale',
                                    ])
                                    ->default('numeric'),
                                Forms\Components\TextInput::make('weight')
                                    ->label('Weight (%)')
                                    ->numeric()
                                    ->default(100),
                                Forms\Components\Textarea::make('description')
                                    ->label('Description')
                                    ->rows(2),
                            ])
                            ->columns(2)
                            ->collapsible(),
                    ]),

                Section::make('Instructions and Documentation')
                    ->schema([
                        Forms\Components\Textarea::make('instructions')
                            ->label('Instructions')
                            ->rows(4)
                            ->helperText(__('railsky.help.event_instructions')),
                        Forms\Components\Repeater::make('required_documentation')
                            ->label('Required Documentation')
                            ->schema([
                                Forms\Components\TextInput::make('document_type')
                                    ->label('Document Type')
                                    ->required(),
                                Forms\Components\TextInput::make('description')
                                    ->label('Description'),
                                Forms\Components\Toggle::make('is_mandatory')
                                    ->label('Mandatory')
                                    ->default(true),
                            ])
                            ->columns(2)
                            ->collapsible(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('monitoringCycle.name')
                    ->label('Monitoring Cycle')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('eventType.name')
                    ->label('Event Type')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_mandatory')
                    ->label('Mandatory')
                    ->boolean(),
                Tables\Columns\TextColumn::make('time_window')
                    ->label('Time Window')
                    ->getStateUsing(fn ($record) => $record->getTimeWindowDescription())
                    ->wrap(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('monitoring_cycle_id')
                    ->label('Monitoring Cycle')
                    ->options(MonitoringCycle::pluck('name', 'id')->toArray()),
                Tables\Filters\SelectFilter::make('monitoring_event_type_id')
                    ->label('Event Type')
                    ->options(MonitoringEventType::pluck('name', 'id')->toArray()),
                Tables\Filters\TernaryFilter::make('is_mandatory')
                    ->label('Mandatory'),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMonitoringEvents::route('/'),
            'create' => Pages\CreateMonitoringEvent::route('/create'),
            'view' => Pages\ViewMonitoringEvent::route('/{record}'),
            'edit' => Pages\EditMonitoringEvent::route('/{record}/edit'),
        ];
    }
}