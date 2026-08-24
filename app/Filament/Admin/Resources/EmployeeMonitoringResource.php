<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeMonitoringResource\Pages;
use App\Filament\Concerns\HasActiveDivisionScope;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\EmployeeMonitoring;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployeeMonitoringResource extends Resource
{
    use HasActiveDivisionScope, HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = EmployeeMonitoring::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-eye';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 7;

    public static function canAccess(array $parameters = []): bool
    {
        // Allow access for users with HR, monitoring, or tenant admin permissions
        // Temporarily allow all authenticated users for testing
        return auth()->check();
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.employee_monitoring.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.employee_monitoring.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.employee_monitoring.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.cycle_assignment'))
                    ->description(t('railsky.help.cycle_assignment_description'))
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label(t('railsky.labels.employee'))
                            ->relationship('employee', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                            ->searchable(['first_name', 'last_name', 'employee_number'])
                            ->required(),
                        Forms\Components\Select::make('monitoring_cycle_id')
                            ->label(t('railsky.labels.monitoring_cycle'))
                            ->relationship('monitoringCycle', 'name')
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                if ($state) {
                                    $cycle = \App\Models\MonitoringCycle::find($state);
                                    if ($cycle) {
                                        $set('monitoring_type', 'cycle_based');
                                        $set('status', 'pending');

                                        // Calculate end date based on cycle duration and start date
                                        $startDate = $get('start_date') ?: now();
                                        if ($cycle->frequency_months) {
                                            $endDate = \Carbon\Carbon::parse($startDate)->addMonths($cycle->frequency_months);
                                            $set('end_date', $endDate->format('Y-m-d'));
                                        }
                                    }
                                }
                            }),
                        Forms\Components\Hidden::make('monitoring_type')
                            ->default('cycle_based'),
                        Forms\Components\Select::make('status')
                            ->label(t('railsky.fields.status'))
                            ->options([
                                'pending' => __('railsky.options.monitoring_status.pending'),
                                'active' => __('railsky.options.monitoring_status.active'),
                                'completed' => __('railsky.options.monitoring_status.completed'),
                                'cancelled' => __('railsky.options.monitoring_status.cancelled'),
                            ])
                            ->default('pending')
                            ->required(),
                        Forms\Components\DatePicker::make('start_date')
                            ->label(t('railsky.labels.start_date'))
                            ->default(now())
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                $cycleId = $get('monitoring_cycle_id');
                                if ($state && $cycleId) {
                                    $cycle = \App\Models\MonitoringCycle::find($cycleId);
                                    if ($cycle && $cycle->frequency_months) {
                                        $endDate = \Carbon\Carbon::parse($state)->addMonths($cycle->frequency_months);
                                        $set('end_date', $endDate->format('Y-m-d'));
                                    }
                                }
                            }),
                        Forms\Components\DatePicker::make('end_date')
                            ->label(t('railsky.labels.end_date_auto_calculated'))
                            ->disabled()
                            ->dehydrated()
                            ->helperText(t('railsky.help.auto_calculated_end_date')),
                    ])->columns(2),

                Forms\Components\Placeholder::make('cycle_events_preview')
                    ->hiddenLabel()
                    ->content(function (callable $get) {
                        $monitoringCycleId = $get('monitoring_cycle_id');
                        $startDate = $get('start_date');

                        if (! $monitoringCycleId || ! $startDate) {
                            return new \Illuminate\Support\HtmlString('
                                <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg border border-blue-200 dark:border-blue-800">
                                    <p class="text-blue-800 dark:text-blue-200 text-sm">
                                        💡 <strong>'.__('railsky.labels.tip').':</strong> '.__('railsky.messages.select_monitoring_cycle_preview').'
                                    </p>
                                </div>
                            ');
                        }

                        // Load monitoring cycle and generate simplified preview
                        $monitoringCycle = \App\Models\MonitoringCycle::with('events.eventType')->find($monitoringCycleId);
                        if (! $monitoringCycle) {
                            return new \Illuminate\Support\HtmlString('<p class="text-gray-500">'.__('railsky.messages.monitoring_cycle_not_found').'</p>');
                        }

                        $events = $monitoringCycle->events;
                        if ($events->isEmpty()) {
                            return new \Illuminate\Support\HtmlString('
                                <div class="bg-yellow-50 dark:bg-yellow-900/20 p-4 rounded-lg border border-yellow-200 dark:border-yellow-800">
                                    <p class="text-yellow-800 dark:text-yellow-200 text-sm">
                                        ⚠️ <strong>'.__('railsky.labels.notice').':</strong> '.__('railsky.messages.no_events_in_cycle').'
                                    </p>
                                </div>
                            ');
                        }

                        $startDateCarbon = \Carbon\Carbon::parse($startDate);
                        $endDateCarbon = \Carbon\Carbon::parse($startDate)->addMonths($monitoringCycle->frequency_months ?? 12);

                        // Create a temporary EmployeeMonitoring to simulate event generation
                        $tempEmployeeMonitoring = new \App\Models\EmployeeMonitoring([
                            'monitoring_cycle_id' => $monitoringCycleId,
                            'start_date' => $startDateCarbon,
                            'end_date' => $endDateCarbon,
                        ]);
                        $tempEmployeeMonitoring->monitoringCycle = $monitoringCycle;

                        // Use the SAME logic as ManageMonitoringCycleEvents - copy the working implementation
                        $timelineEvents = collect();
                        $totalDays = $startDateCarbon->diffInDays($endDateCarbon);

                        foreach ($events as $event) {
                            // Generate occurrences using the same method as the working page
                            $occurrences = static::generateEventOccurrences($event, $startDateCarbon, $endDateCarbon);

                            foreach ($occurrences as $occurrence) {
                                $timelineEvents->push([
                                    'event' => $event,
                                    'dueDate' => $occurrence['dueDate']->toDateString(),
                                    'windowStart' => $occurrence['windowStart']->toDateString(),
                                    'windowEnd' => $occurrence['windowEnd']->toDateString(),
                                    'occurrence' => $occurrence['occurrence'],
                                ]);
                            }
                        }

                        // Timeline events are already in the correct format above

                        $uniqueId = uniqid();

                        $html = '
                            <div class="space-y-4">
                                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">'.__('railsky.labels.planned_events').' ('.count($timelineEvents).')</h3>

                                <div class="overflow-hidden border-2 border-gray-400 dark:border-gray-500 rounded-lg shadow-lg">
                                    <table class="min-w-full divide-y-2 divide-gray-400 dark:divide-gray-500">
                                        <thead class="bg-gray-50 dark:bg-gray-800">
                                            <tr>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider border-r-2 border-gray-400">'.__('railsky.labels.event').'</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider border-r-2 border-gray-400">'.__('railsky.labels.type').'</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider border-r-2 border-gray-400">'.__('railsky.labels.due_date').'</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider border-r-2 border-gray-400">'.__('railsky.labels.time_window').'</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">'.__('railsky.fields.status').'</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">';

                        foreach ($timelineEvents as $timelineEvent) {
                            $event = $timelineEvent['event'];
                            $eventName = $event->name.($timelineEvent['occurrence'] > 1 ? ' ('.$timelineEvent['occurrence'].'.)' : '');
                            $eventType = $event->eventType->name ?? __('railsky.labels.unknown');
                            $dueDate = \Carbon\Carbon::parse($timelineEvent['dueDate'])->format('d.m.Y');
                            $windowStart = \Carbon\Carbon::parse($timelineEvent['windowStart'])->format('d.m.Y');
                            $windowEnd = \Carbon\Carbon::parse($timelineEvent['windowEnd'])->format('d.m.Y');
                            $windowText = $windowStart.' - '.$windowEnd;

                            $html .= '
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100 border-r border-gray-200 dark:border-gray-700">'.htmlspecialchars($eventName).'</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700">'.htmlspecialchars($eventType).'</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700">'.$dueDate.'</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700">'.$windowText.'</td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100">
                                            '.__('railsky.options.event_status.planned').'
                                        </span>
                                    </td>
                                </tr>';
                        }

                        $html .= '
                                        </tbody>
                                    </table>
                                </div>
                            </div>';

                        return new \Illuminate\Support\HtmlString($html);
                    })
                    ->reactive()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => static::scopeToActiveDivision($query))
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_number')
                    ->label(t('railsky.labels.employee_number'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label(t('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->employee->first_name.' '.$record->employee->last_name)
                    ->searchable(['employee.first_name', 'employee.last_name']),
                Tables\Columns\TextColumn::make('monitoringCycle.name')
                    ->label(t('railsky.labels.cycle'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('monitoringCycle.frequency_months')
                    ->label(t('railsky.labels.cycle_duration'))
                    ->formatStateUsing(fn ($state) => $state ? "{$state} ".__('railsky.labels.months') : '-'),
                Tables\Columns\SelectColumn::make('status')
                    ->label(t('railsky.fields.status'))
                    ->options([
                        'pending' => __('railsky.options.monitoring_status.pending'),
                        'active' => __('railsky.options.monitoring_status.active'),
                        'completed' => __('railsky.options.monitoring_status.completed'),
                        'cancelled' => __('railsky.options.monitoring_status.cancelled'),
                    ]),
                Tables\Columns\TextColumn::make('start_date')
                    ->label(t('railsky.labels.from'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label(t('railsky.labels.to'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('performance_score')
                    ->label(t('railsky.labels.score'))
                    ->numeric(decimalPlaces: 1)
                    ->suffix(' / 100'),
                Tables\Columns\IconColumn::make('follow_up_required')
                    ->label(t('railsky.labels.follow_up'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(t('railsky.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('employee_id')
                    ->label(t('railsky.labels.employee'))
                    ->relationship('employee', 'last_name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                    ->searchable(['first_name', 'last_name', 'employee_number'])
                    ->preload()
                    ->indicateUsing(function (array $data): ?string {
                        if (! $data['value']) {
                            return null;
                        }
                        $employee = \App\Models\Employee::find($data['value']);

                        return $employee ? __('railsky.labels.employee').": {$employee->full_name}" : null;
                    }),
                Tables\Filters\SelectFilter::make('monitoring_type')
                    ->label(t('railsky.labels.monitoring_type'))
                    ->options([
                        'performance' => __('railsky.options.monitoring_type.performance'),
                        'safety' => __('railsky.options.monitoring_type.safety'),
                        'competency' => __('railsky.options.monitoring_type.competency'),
                        'behavioral' => __('railsky.options.monitoring_type.behavioral'),
                        'training' => __('railsky.options.monitoring_type.training'),
                        'medical' => __('railsky.options.monitoring_type.medical'),
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->label(t('railsky.fields.status'))
                    ->options([
                        'scheduled' => __('railsky.options.event_status.scheduled'),
                        'in_progress' => __('railsky.options.action_plan_status.in_progress'),
                        'pending_review' => __('railsky.options.event_status.pending_review'),
                        'completed' => __('railsky.options.monitoring_status.completed'),
                        'cancelled' => __('railsky.options.monitoring_status.cancelled'),
                    ]),
                Tables\Filters\Filter::make('overdue')
                    ->label(t('railsky.labels.overdue'))
                    ->query(fn (Builder $query): Builder => $query->where('end_date', '<', now())
                        ->whereNotIn('status', ['completed', 'cancelled'])),
                Tables\Filters\Filter::make('follow_up_overdue')
                    ->label(t('railsky.labels.follow_up_overdue'))
                    ->query(fn (Builder $query): Builder => $query->where('follow_up_required', true)
                        ->where('follow_up_date', '<', now())
                        ->where('status', '!=', 'completed')),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\Action::make('manage_events')
                    ->label(t('railsky.actions.manage_events'))
                    ->icon('heroicon-o-calendar-days')
                    ->color('info')
                    ->url(fn (EmployeeMonitoring $record): string => static::getUrl('events', ['record' => $record->id])
                    ),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('start_date', 'desc');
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
            'index' => Pages\ListEmployeeMonitorings::route('/'),
            'create' => Pages\CreateEmployeeMonitoring::route('/create'),
            'view' => Pages\ViewEmployeeMonitoring::route('/{record}'),
            'edit' => Pages\EditEmployeeMonitoring::route('/{record}/edit'),
            'events' => Pages\ManageEmployeeMonitoringEvents::route('/{record}/events'),
            'timeline' => Pages\EmployeeMonitoringTimeline::route('/{record}/timeline'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('employee', function ($query) {});
    }

    // Copied EXACTLY from ManageMonitoringCycleEvents - working methods
    protected static function generateEventOccurrences($event, $startDate, $endDate)
    {
        $occurrences = collect();

        if (! $event->is_recurring) {
            // Single occurrence
            $dueDate = $event->calculateDueDate($startDate, $endDate);
            if ($dueDate) {
                $occurrences->push([
                    'dueDate' => $dueDate,
                    'windowStart' => static::calculateWindowStart($event, $startDate, $endDate),
                    'windowEnd' => static::calculateWindowEnd($event, $startDate, $endDate),
                    'occurrence' => 1,
                ]);
            }
        } else {
            // Multiple occurrences based on recurrence pattern
            switch ($event->recurrence_pattern) {
                case 'yearly':
                    $occurrences = static::generateYearlyOccurrences($event, $startDate, $endDate);
                    break;
                case 'monthly':
                    $occurrences = static::generateMonthlyOccurrences($event, $startDate, $endDate);
                    break;
                default:
                    // Fallback to single occurrence
                    $dueDate = $event->calculateDueDate($startDate, $endDate);
                    if ($dueDate) {
                        $occurrences->push([
                            'dueDate' => $dueDate,
                            'windowStart' => static::calculateWindowStart($event, $startDate, $endDate),
                            'windowEnd' => static::calculateWindowEnd($event, $startDate, $endDate),
                            'occurrence' => 1,
                        ]);
                    }
            }
        }

        return $occurrences;
    }

    protected static function generateYearlyOccurrences($event, $startDate, $endDate)
    {
        $occurrences = collect();

        // For absolute events, use calendar years, not cycle years
        $startYear = $startDate->year;
        $endYear = $endDate->year;

        for ($calendarYear = $startYear; $calendarYear <= $endYear; $calendarYear++) {
            // Calculate date for this calendar year
            $dueDate = $event->calculateAbsoluteDateForYear($calendarYear);

            if (! $dueDate || $dueDate->lt($startDate) || $dueDate->gt($endDate)) {
                continue;
            }

            // Calculate window start for this calendar year
            $windowStartDate = null;
            if ($event->absolute_window_start_month) {
                $windowStartDate = $event->calculateAbsoluteWindowStartDateForYear($calendarYear);
            }

            // If no specific window start configured, use cycle start as fallback
            if (! $windowStartDate || $windowStartDate->lt($startDate)) {
                $windowStartDate = $startDate;
            }

            // Calculate window end (should be the due date for absolute events)
            $windowEnd = $dueDate;

            $occurrences->push([
                'dueDate' => $dueDate,
                'windowStart' => $windowStartDate,
                'windowEnd' => $windowEnd,
                'occurrence' => $calendarYear - $startYear + 1,
            ]);
        }

        return $occurrences;
    }

    protected static function generateMonthlyOccurrences($event, $startDate, $endDate)
    {
        $occurrences = collect();
        $totalMonths = $startDate->diffInMonths($endDate);

        for ($month = 0; $month < $totalMonths; $month++) {
            $monthStartDate = $startDate->copy()->addMonths($month);
            $monthEndDate = $startDate->copy()->addMonths($month + 1);

            // Don't exceed cycle end date
            if ($monthStartDate->gt($endDate)) {
                break;
            }
            if ($monthEndDate->gt($endDate)) {
                $monthEndDate = $endDate;
            }

            $dueDate = $event->calculateDueDate($monthStartDate, $monthEndDate);
            if ($dueDate && $dueDate->lte($endDate)) {
                $occurrences->push([
                    'dueDate' => $dueDate,
                    'windowStart' => static::calculateWindowStart($event, $monthStartDate, $monthEndDate),
                    'windowEnd' => static::calculateWindowEnd($event, $monthStartDate, $monthEndDate),
                    'occurrence' => $month + 1,
                ]);
            }
        }

        return $occurrences;
    }

    protected static function generateEventDescriptions($events, $startDate, $endDate)
    {
        $descriptions = [];

        foreach ($events as $event) {
            $windowStart = static::calculateWindowStart($event, $startDate, $endDate);
            $windowEnd = static::calculateWindowEnd($event, $startDate, $endDate);

            // Calculate days from cycle start/end
            $windowStartDays = $startDate->diffInDays($windowStart);
            $windowEndDays = $startDate->diffInDays($windowEnd);
            $daysBeforeEnd = $endDate->diffInDays($windowEnd);

            $description = '';

            // Window start description
            if ($event->scheduling_type === 'absolute') {
                if ($event->absolute_window_start_month) {
                    $description .= __('railsky.labels.time_window').' '.__('railsky.labels.from')." {$windowStart->format('d.m.Y')}";
                } else {
                    $description .= __('railsky.labels.time_window').' '.__('railsky.labels.from').' '.__('railsky.labels.due_date')." ({$windowStart->format('d.m.Y')})";
                }
            } else {
                // Relative event
                if ($event->window_start_type === 'relative_days' && $event->window_start_days !== null) {
                    $description .= __('railsky.labels.time_window').' '.__('railsky.labels.from').' '.__('railsky.labels.day')." {$event->window_start_days}";
                } elseif ($event->window_start_type === 'absolute_date' && $event->window_start_absolute_month) {
                    $description .= __('railsky.labels.time_window').' '.__('railsky.labels.from')." {$windowStart->format('d.m.Y')}";
                } elseif ($event->due_after_days) {
                    $description .= __('railsky.labels.time_window').' '.__('railsky.labels.from').' '.__('railsky.labels.day')." {$event->due_after_days}";
                } else {
                    $description .= __('railsky.labels.time_window').' '.__('railsky.labels.immediately');
                }
            }

            // Window end description
            if ($event->scheduling_type === 'absolute') {
                $description .= ' - '.__('railsky.labels.until')." {$windowEnd->format('d.m.Y')}";
            } else {
                if ($event->due_before_days) {
                    $description .= ' - '.__('railsky.labels.until')." {$event->due_before_days} ".__('railsky.labels.days_before_end');
                } else {
                    $description .= ' - '.__('railsky.labels.until_end');
                }
            }

            // Duration if available
            if ($windowStart && $windowEnd) {
                $durationDays = $windowStart->diffInDays($windowEnd);
                if ($durationDays > 0) {
                    $description .= " ({$durationDays} ".__('railsky.labels.days').')';
                }
            }

            $descriptions[$event->id] = $description;
        }

        return $descriptions;
    }

    protected static function calculateWindowStart($event, $startDate, $endDate)
    {
        $theoreticalWindowStart = null;
        $windowEnd = static::calculateWindowEnd($event, $startDate, $endDate);

        // For absolute scheduling, first check if user defined absolute window start dates
        if ($event->scheduling_type === 'absolute') {
            $absoluteWindowStart = $event->calculateAbsoluteWindowStartDate($startDate, $endDate);
            if ($absoluteWindowStart) {
                $theoreticalWindowStart = $absoluteWindowStart;
            } elseif ($event->due_after_days) {
                // Fallback: use due_after_days if available
                $theoreticalWindowStart = $startDate->copy()->addDays($event->due_after_days);
            } else {
                // Default fallback for absolute events: window starts at cycle start
                return $startDate;
            }
        } else {
            // For relative scheduling, check for user-defined window start configuration
            if ($event->window_start_type) {
                switch ($event->window_start_type) {
                    case 'relative_days':
                        if ($event->window_start_days !== null) {
                            $theoreticalWindowStart = $startDate->copy()->addDays($event->window_start_days);
                        }
                        break;

                    case 'absolute_date':
                        if ($event->window_start_absolute_month) {
                            $windowStartDate = static::calculateRelativeAbsoluteWindowStart($event, $startDate, $endDate);
                            if ($windowStartDate) {
                                $theoreticalWindowStart = $windowStartDate;
                            }
                        }
                        break;
                }
            } elseif ($event->due_after_days) {
                // Fallback: For relative scheduling, calculate based on due_after_days
                $theoreticalWindowStart = $startDate->copy()->addDays($event->due_after_days);
            } else {
                return $startDate;
            }
        }

        // Apply cycle boundary logic:
        // 1. If theoretical window start is before period start, use period start
        // 2. If theoretical window start is after window end, use period start (invalid window)
        if ($theoreticalWindowStart) {
            if ($theoreticalWindowStart->lt($startDate)) {
                return $startDate;
            }

            if ($windowEnd && $theoreticalWindowStart->gt($windowEnd)) {
                return $startDate;
            }
        }

        return $theoreticalWindowStart ?: $startDate;
    }

    protected static function calculateWindowEnd($event, $startDate, $endDate)
    {
        // For absolute scheduling (specific dates), the window ends at the due date
        if ($event->scheduling_type === 'absolute') {
            $dueDate = $event->calculateDueDate($startDate, $endDate);

            return $dueDate ? $dueDate : $endDate;
        }

        // For relative scheduling, calculate based on due_before_days
        $windowEnd = $endDate;
        if ($event->due_before_days) {
            $windowEnd = $endDate->copy()->subDays($event->due_before_days);
        }

        return $windowEnd;
    }

    protected static function calculateRelativeAbsoluteWindowStart($event, $startDate, $endDate)
    {
        // For relative events with absolute window start dates,
        // calculate the closest matching date within the monitoring period
        $targetYear = $startDate->year;

        // Try the start year first
        $windowStartDate = static::calculateAbsoluteWindowStartForYear($event, $targetYear);

        // If the date is before the monitoring start, try the next year
        if ($windowStartDate && $windowStartDate->lt($startDate)) {
            $nextYearDate = static::calculateAbsoluteWindowStartForYear($event, $targetYear + 1);
            if ($nextYearDate && $nextYearDate->lte($endDate)) {
                $windowStartDate = $nextYearDate;
            }
        }

        // If the date is after the monitoring end, try the previous year
        if ($windowStartDate && $windowStartDate->gt($endDate)) {
            $prevYearDate = static::calculateAbsoluteWindowStartForYear($event, $targetYear - 1);
            if ($prevYearDate && $prevYearDate->gte($startDate)) {
                $windowStartDate = $prevYearDate;
            }
        }

        // Return null if the calculated date is outside the monitoring period
        if ($windowStartDate && $windowStartDate->between($startDate, $endDate)) {
            return $windowStartDate;
        }

        return null;
    }

    protected static function calculateAbsoluteWindowStartForYear($event, $year)
    {
        if (! $event->window_start_absolute_month) {
            return null;
        }

        try {
            switch ($event->window_start_absolute_day_type) {
                case 'date':
                    if ($event->window_start_absolute_day) {
                        return \Carbon\Carbon::createFromDate($year, $event->window_start_absolute_month, $event->window_start_absolute_day);
                    }
                    break;

                case 'relative_weekday':
                    if ($event->window_start_absolute_weekday !== null && $event->window_start_absolute_week_occurrence) {
                        // Use simple Carbon date manipulation for nth weekday
                        $firstDay = \Carbon\Carbon::createFromDate($year, $event->window_start_absolute_month, 1);
                        $targetWeekday = $event->window_start_absolute_weekday; // 1=Monday, 7=Sunday
                        $occurrence = $event->window_start_absolute_week_occurrence;

                        // Find first occurrence of target weekday
                        $firstOccurrence = $firstDay->copy()->next($targetWeekday);
                        if ($firstOccurrence->month != $event->window_start_absolute_month) {
                            $firstOccurrence = $firstDay->copy()->previous($targetWeekday)->next($targetWeekday);
                        }

                        // Calculate nth occurrence
                        if ($occurrence > 0) {
                            return $firstOccurrence->addWeeks($occurrence - 1);
                        } else { // -1 means last occurrence
                            $lastDay = $firstDay->copy()->endOfMonth();

                            return $lastDay->previous($targetWeekday);
                        }
                    }
                    break;
            }

            // Fallback: First day of the month if no specific date rules
            return \Carbon\Carbon::createFromDate($year, $event->window_start_absolute_month, 1);

        } catch (\Exception $e) {
            return null;
        }
    }
}
