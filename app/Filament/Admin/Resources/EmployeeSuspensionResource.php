<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeSuspensionResource\Pages;
use App\Filament\Concerns\HasActiveDivisionScope;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\ActionPlanTaskType;
use App\Models\Employee;
use App\Models\EmployeeActionPlanTask;
use App\Models\EmployeeFunctionAssignment;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\EmployeeSuspension;
use App\Models\MedicalExamination;
use App\Models\SecurityEvent;
use App\Models\SuspensionReason;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployeeSuspensionResource extends Resource
{
    use HasActiveDivisionScope, HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = EmployeeSuspension::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-no-symbol';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 12;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.employee_suspension.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.employee_suspension.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.employee_suspension.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make(__('railsky.resources.employee_suspension.label'))
                    ->tabs([
                        Tabs\Tab::make(__('railsky.tabs.basic_data'))
                            ->schema([
                                Section::make(__('railsky.sections.suspension_details'))
                                    ->schema([
                                        Forms\Components\Select::make('employee_id')
                                            ->label(t('railsky.labels.employee'))
                                            ->relationship('employee', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                                            ->searchable(['first_name', 'last_name', 'employee_number'])
                                            ->live()
                                            ->required(),
                                        Forms\Components\Select::make('employee_function_assignment_id')
                                            ->label(t('railsky.labels.affected_function'))
                                            ->helperText(t('railsky.help.affected_function'))
                                            ->options(fn (callable $get) => $get('employee_id')
                                                ? EmployeeFunctionAssignment::where('employee_id', $get('employee_id'))
                                                    ->active()
                                                    ->with('employeeFunction')
                                                    ->get()
                                                    ->pluck('employeeFunction.display_name', 'id')
                                                    ->all()
                                                : [])
                                            ->nullable(),
                                        Forms\Components\Select::make('suspension_reason_id')
                                            ->label(t('railsky.labels.suspension_reason'))
                                            ->relationship('suspensionReason', 'name')
                                            ->required()
                                            ->reactive()
                                            ->afterStateUpdated(function ($state, callable $set) {
                                                if ($state) {
                                                    $reason = SuspensionReason::find($state);
                                                    if ($reason) {
                                                        $set('severity_level', $reason->severity_level);
                                                        $set('action_plan', $reason->template_action_plan);
                                                        $set('conditions_for_reinstatement', $reason->template_conditions);
                                                        if ($reason->default_duration_days) {
                                                            $set('end_date', now()->addDays($reason->default_duration_days)->format('Y-m-d'));
                                                        }
                                                        if ($reason->appeal_allowed && $reason->appeal_period_days) {
                                                            $set('appeal_period_end', now()->addDays($reason->appeal_period_days)->format('Y-m-d'));
                                                        }
                                                        if ($reason->automatic_review_interval_days) {
                                                            $set('review_date', now()->addDays($reason->automatic_review_interval_days)->format('Y-m-d'));
                                                        }
                                                    }
                                                }
                                            }),
                                        Forms\Components\Select::make('suspended_by_employee_id')
                                            ->label(t('railsky.labels.suspended_by'))
                                            ->relationship('suspendedBy', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                                            ->searchable(['first_name', 'last_name', 'employee_number'])
                                            ->default(fn () => auth()->user()?->employee_id)
                                            ->required(),
                                        Forms\Components\Select::make('status')
                                            ->label(t('railsky.fields.status'))
                                            ->options(EmployeeSuspension::STATUSES)
                                            ->default('pending')
                                            ->required(),
                                        Forms\Components\Select::make('severity_level')
                                            ->label(t('railsky.labels.severity_level'))
                                            ->options(EmployeeSuspension::SEVERITY_LEVELS)
                                            ->required(),
                                        // No separate "active" toggle: is_active is fully derived
                                        // from status ("Aktiv" ⇒ true, everything else ⇒ false) —
                                        // see EmployeeSuspension::booted(). A second manual control
                                        // that always agreed with status anyway just asked "what's
                                        // the difference?" without ever having one.
                                    ])->columns(2),

                                Section::make(__('railsky.sections.time_period'))
                                    ->schema([
                                        Forms\Components\DatePicker::make('start_date')
                                            ->label(t('railsky.labels.start_date'))
                                            ->required()
                                            ->default(now()),
                                        Forms\Components\DatePicker::make('end_date')
                                            ->label(t('railsky.labels.end_date'))
                                            ->after('start_date'),
                                        Forms\Components\DatePicker::make('review_date')
                                            ->label(t('railsky.labels.review_date')),
                                        Forms\Components\DatePicker::make('appeal_period_end')
                                            ->label(t('railsky.labels.appeal_period_end')),
                                    ])->columns(2),

                                Section::make(__('railsky.sections.formal_details'))
                                    ->schema([
                                        Forms\Components\TextInput::make('suspension_order_number')
                                            ->label(t('railsky.labels.suspension_order_number'))
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('decision_authority')
                                            ->label(t('railsky.labels.decision_authority'))
                                            ->maxLength(255),
                                        Forms\Components\Select::make('incident_type')
                                            ->label(t('railsky.labels.incident_type'))
                                            ->options(EmployeeSuspension::getAvailableIncidentTypes())
                                            ->nullable()
                                            ->reactive()
                                            ->afterStateUpdated(function ($state, callable $set) {
                                                $set('incident_id', null);
                                                $set('underlying_incident', null);
                                            }),
                                        Forms\Components\Select::make('incident_id')
                                            ->label(t('railsky.labels.specific_incident'))
                                            ->options(function (callable $get) {
                                                $incidentType = $get('incident_type');
                                                $employeeId = $get('employee_id');

                                                if (! $incidentType || ! $employeeId) {
                                                    return [];
                                                }

                                                switch ($incidentType) {
                                                    case 'medical_examination':
                                                        return MedicalExamination::where('employee_id', $employeeId)
                                                            ->orderBy('examination_date', 'desc')
                                                            ->get()
                                                            ->mapWithKeys(function ($exam) {
                                                                return [$exam->id => "{$exam->examination_type} - ".$exam->examination_date->format('d.m.Y')];
                                                            });

                                                    case 'employee_monitoring_event_execution':
                                                        return EmployeeMonitoringEventExecution::whereHas('employeeMonitoring', function ($query) use ($employeeId) {
                                                            $query->where('employee_id', $employeeId);
                                                        })
                                                            ->orderBy('planned_date', 'desc')
                                                            ->get()
                                                            ->mapWithKeys(function ($event) {
                                                                $date = $event->planned_date ? $event->planned_date->format('d.m.Y') : __('railsky.labels.no_date');

                                                                return [$event->id => "{$event->name} - {$date}"];
                                                            });

                                                    case 'security_event':
                                                        return SecurityEvent::whereHas('involvedPersons', function ($query) use ($employeeId) {
                                                            $query->where('employee_id', $employeeId);
                                                        })
                                                            ->orderBy('occurrence_date', 'desc')
                                                            ->get()
                                                            ->mapWithKeys(function ($event) {
                                                                $date = $event->occurrence_date ? $event->occurrence_date->format('d.m.Y') : __('railsky.labels.no_date');

                                                                return [$event->id => "{$event->title} - {$date}"];
                                                            });

                                                    default:
                                                        return [];
                                                }
                                            })
                                            ->searchable()
                                            ->visible(fn (callable $get) => $get('incident_type') && $get('incident_type') !== 'manual'),
                                        Forms\Components\TextInput::make('underlying_incident')
                                            ->label(t('railsky.labels.incident_description'))
                                            ->maxLength(255)
                                            ->visible(fn (callable $get) => ! $get('incident_type') || $get('incident_type') === 'manual')
                                            ->required(fn (callable $get) => ! $get('incident_type') || $get('incident_type') === 'manual'),
                                    ])->columns(3),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.details'))
                            ->schema([
                                Section::make(__('railsky.sections.description'))
                                    ->schema([
                                        Forms\Components\Textarea::make('description')
                                            ->label(t('railsky.fields.description'))
                                            ->rows(4),
                                    ]),

                                Section::make(__('railsky.sections.action_plan'))
                                    ->schema([
                                        Forms\Components\Textarea::make('action_plan')
                                            ->label(t('railsky.labels.general_action_plan_description'))
                                            ->rows(3)
                                            ->helperText(t('railsky.help.action_plan_description')),
                                        Forms\Components\Textarea::make('conditions_for_reinstatement')
                                            ->label(t('railsky.labels.conditions_for_reinstatement'))
                                            ->rows(3),
                                    ])->columns(2),

                                Section::make(__('railsky.sections.action_plan_details'))
                                    ->description(t('railsky.help.action_plan_details'))
                                    ->schema([
                                        Forms\Components\Placeholder::make('action_plan_title')
                                            ->label(t('railsky.labels.action_plan_title'))
                                            ->content(fn ($record) => $record->actionPlan?->title ?? __('railsky.labels.no_action_plan')),

                                        Forms\Components\Placeholder::make('action_plan_status')
                                            ->label(t('railsky.labels.action_plan_status'))
                                            ->content(function ($record) {
                                                if (! $record->actionPlan) {
                                                    return '-';
                                                }
                                                $statusLabels = [
                                                    'pending' => __('railsky.options.action_plan_status.pending'),
                                                    'in_progress' => __('railsky.options.action_plan_status.in_progress'),
                                                    'completed' => __('railsky.options.action_plan_status.completed'),
                                                    'failed' => __('railsky.options.action_plan_status.failed'),
                                                    'cancelled' => __('railsky.options.action_plan_status.cancelled'),
                                                ];

                                                return $statusLabels[$record->actionPlan->status] ?? $record->actionPlan->status;
                                            }),

                                        Forms\Components\Placeholder::make('action_plan_progress')
                                            ->label(t('railsky.labels.progress'))
                                            ->content(function ($record) {
                                                if (! $record->actionPlan) {
                                                    return '-';
                                                }
                                                $total = $record->actionPlan->total_tasks;
                                                $completed = $record->actionPlan->completed_tasks;
                                                $percentage = $total > 0 ? $record->actionPlan->getProgressPercentage() : 0;

                                                return "{$completed}/{$total} ".__('railsky.labels.tasks')." ({$percentage}%)";
                                            }),

                                        Forms\Components\Placeholder::make('action_plan_deadline')
                                            ->label(t('railsky.labels.deadline'))
                                            ->content(fn ($record) => $record->actionPlan?->deadline?->format('d.m.Y') ?? '-'),

                                        Forms\Components\Placeholder::make('action_plan_created')
                                            ->label(t('railsky.fields.created_at'))
                                            ->content(fn ($record) => $record->actionPlan?->created_at?->format('d.m.Y H:i') ?? '-'),

                                        Forms\Components\Placeholder::make('action_plan_updated')
                                            ->label(t('railsky.fields.updated_at'))
                                            ->content(fn ($record) => $record->actionPlan?->updated_at?->format('d.m.Y H:i') ?? '-'),
                                    ])
                                    ->columns(3)
                                    ->visible(fn ($record) => $record && $record->actionPlan),

                                Section::make(__('railsky.sections.action_plan_tasks'))
                                    ->description(t('railsky.help.action_plan_tasks'))
                                    ->schema([
                                        Forms\Components\Repeater::make('actionPlanTasks')
                                            ->hiddenLabel()
                                            ->schema([
                                                Forms\Components\TextInput::make('title')
                                                    ->label(t('railsky.labels.task'))
                                                    ->required()
                                                    ->columnSpan(2),
                                                Forms\Components\Select::make('action_plan_task_type_id')
                                                    ->label(t('railsky.labels.type'))
                                                    ->options(function () {
                                                        return ActionPlanTaskType::active()
                                                            ->orderBy('sort_order')
                                                            ->orderBy('name')
                                                            ->get()
                                                            ->pluck('display_name', 'id');
                                                    })
                                                    ->searchable()
                                                    ->required()
                                                    ->reactive()
                                                    ->afterStateUpdated(function ($state, callable $set) {
                                                        if ($state) {
                                                            $taskType = ActionPlanTaskType::find($state);
                                                            if ($taskType) {
                                                                $set('estimated_hours', $taskType->default_estimated_hours);
                                                                $set('requires_approval', $taskType->requires_approval_by_default);
                                                            }
                                                        }
                                                    }),
                                                Forms\Components\Textarea::make('description')
                                                    ->label(t('railsky.fields.description'))
                                                    ->rows(2)
                                                    ->columnSpanFull(),
                                                Forms\Components\Select::make('priority')
                                                    ->label(t('railsky.labels.priority'))
                                                    ->options(EmployeeActionPlanTask::PRIORITIES)
                                                    ->default('medium'),
                                                Forms\Components\Select::make('status')
                                                    ->label(t('railsky.fields.status'))
                                                    ->options(EmployeeActionPlanTask::STATUSES)
                                                    ->default('pending'),
                                                Forms\Components\DatePicker::make('due_date')
                                                    ->label(t('railsky.labels.due_date')),
                                                Forms\Components\TextInput::make('estimated_hours')
                                                    ->label(t('railsky.labels.estimated_hours'))
                                                    ->numeric()
                                                    ->step(0.5),
                                                Forms\Components\Select::make('assigned_to_employee_id')
                                                    ->label(t('railsky.labels.assigned_to'))
                                                    ->options(function () {
                                                        return Employee::orderBy('employee_number')
                                                            ->get()
                                                            ->mapWithKeys(fn ($employee) => [
                                                                $employee->id => "{$employee->employee_number} - {$employee->first_name} {$employee->last_name}",
                                                            ]);
                                                    })
                                                    ->searchable(),
                                                Forms\Components\Select::make('supervisor_employee_id')
                                                    ->label(t('railsky.labels.supervisor'))
                                                    ->options(function () {
                                                        return Employee::orderBy('employee_number')
                                                            ->get()
                                                            ->mapWithKeys(fn ($employee) => [
                                                                $employee->id => "{$employee->employee_number} - {$employee->first_name} {$employee->last_name}",
                                                            ]);
                                                    })
                                                    ->searchable(),
                                                Forms\Components\Toggle::make('requires_approval')
                                                    ->label(t('railsky.labels.requires_approval'))
                                                    ->reactive(),
                                                Forms\Components\Select::make('approval_status')
                                                    ->label(t('railsky.labels.approval_status'))
                                                    ->options(EmployeeActionPlanTask::APPROVAL_STATUSES)
                                                    ->default('not_required')
                                                    ->visible(fn (callable $get) => $get('requires_approval')),
                                                Forms\Components\TextInput::make('progress_percentage')
                                                    ->label(t('railsky.labels.progress_percentage'))
                                                    ->numeric()
                                                    ->minValue(0)
                                                    ->maxValue(100)
                                                    ->step(5)
                                                    ->default(0),
                                                Forms\Components\Textarea::make('completion_notes')
                                                    ->label(t('railsky.labels.completion_notes'))
                                                    ->rows(2)
                                                    ->visible(fn (callable $get) => in_array($get('status'), ['completed', 'in_progress']))
                                                    ->columnSpanFull(),
                                            ])
                                            ->collapsed()
                                            ->itemLabel(function (array $state): ?string {
                                                if (! isset($state['title'])) {
                                                    return __('railsky.labels.new_task');
                                                }

                                                $label = $state['title'];

                                                // Add task type if available
                                                if (isset($state['action_plan_task_type_id'])) {
                                                    $taskType = ActionPlanTaskType::find($state['action_plan_task_type_id']);
                                                    if ($taskType) {
                                                        $label .= " [{$taskType->display_name}]";
                                                    }
                                                }

                                                // Add status if available
                                                if (isset($state['status'])) {
                                                    $statuses = EmployeeActionPlanTask::STATUSES;
                                                    $statusLabel = $statuses[$state['status']] ?? $state['status'];
                                                    $label .= " - {$statusLabel}";
                                                }

                                                // Add priority if available
                                                if (isset($state['priority'])) {
                                                    $priorities = EmployeeActionPlanTask::PRIORITIES;
                                                    $priorityLabel = $priorities[$state['priority']] ?? $state['priority'];
                                                    $label .= ' | '.__('railsky.labels.priority').": {$priorityLabel}";
                                                }

                                                // Add due date if available
                                                if (isset($state['due_date']) && $state['due_date']) {
                                                    $dueDate = $state['due_date'];
                                                    if ($dueDate instanceof Carbon) {
                                                        $label .= ' | '.__('railsky.labels.due').': '.$dueDate->format('d.m.Y');
                                                    } elseif (is_string($dueDate)) {
                                                        try {
                                                            $label .= ' | '.__('railsky.labels.due').': '.Carbon::parse($dueDate)->format('d.m.Y');
                                                        } catch (\Exception $e) {
                                                            // Ignore parsing errors
                                                        }
                                                    }
                                                }

                                                return $label;
                                            })
                                            ->orderColumn('sort_order')
                                            ->reorderableWithButtons()
                                            ->addActionLabel(__('railsky.actions.add_task'))
                                            ->collapsible()
                                            ->columns(3)
                                            ->saveRelationshipsUsing(function ($component, $state, $record) {
                                                // Stelle sicher, dass ein ActionPlan existiert
                                                if (! $record->actionPlan) {
                                                    $actionPlan = $record->actionPlan()->create([
                                                        'employee_id' => $record->employee_id,
                                                        'title' => __('railsky.labels.action_plan_for_suspension'),
                                                        'status' => 'in_progress',
                                                    ]);
                                                } else {
                                                    $actionPlan = $record->actionPlan;
                                                }

                                                // Lösche bestehende Tasks
                                                $actionPlan->tasks()->delete();

                                                // Erstelle neue Tasks
                                                foreach ($state ?? [] as $index => $taskData) {
                                                    $taskData['employee_action_plan_id'] = $actionPlan->id;
                                                    $taskData['sort_order'] = $index;
                                                    $actionPlan->tasks()->create($taskData);
                                                }

                                                $actionPlan->updateTaskCounts();
                                            })
                                            ->loadStateFromRelationshipsUsing(function ($component, $record) {
                                                if ($record && $record->actionPlan) {
                                                    return $record->actionPlan->tasks()->orderBy('sort_order')->get()->toArray();
                                                }

                                                return [];
                                            }),
                                    ]),

                                Section::make(__('railsky.sections.document_references'))
                                    ->schema([
                                        Forms\Components\Repeater::make('document_references')
                                            ->label(t('railsky.labels.document_references'))
                                            ->schema([
                                                Forms\Components\TextInput::make('title')
                                                    ->label(t('railsky.labels.title'))
                                                    ->required(),
                                                Forms\Components\TextInput::make('reference')
                                                    ->label(t('railsky.labels.reference'))
                                                    ->required(),
                                                Forms\Components\Textarea::make('description')
                                                    ->label(t('railsky.fields.description'))
                                                    ->rows(2),
                                            ])
                                            ->columns(2)
                                            ->collapsible(),
                                    ]),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.lifting'))
                            ->schema([
                                Section::make(__('railsky.sections.lifting_details'))
                                    ->schema([
                                        Forms\Components\DateTimePicker::make('lifted_date')
                                            ->label(t('railsky.labels.lifted_at')),
                                        Forms\Components\Select::make('lifted_by_employee_id')
                                            ->label(t('railsky.labels.lifted_by'))
                                            ->relationship('liftedBy', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                                            ->searchable(['first_name', 'last_name', 'employee_number']),
                                        Forms\Components\Textarea::make('lift_reason')
                                            ->label(t('railsky.labels.lift_reason'))
                                            ->rows(3),
                                        Forms\Components\Textarea::make('notes')
                                            ->label(t('railsky.labels.notes'))
                                            ->rows(4),
                                    ])->columns(2),
                            ]),
                    ])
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
                Tables\Columns\TextColumn::make('suspensionReason.name')
                    ->label(t('railsky.labels.suspension_reason'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('incident_display')
                    ->label(t('railsky.labels.underlying_incident'))
                    ->getStateUsing(fn ($record) => $record->getIncidentDisplayName())
                    ->wrap()
                    ->limit(50),
                Tables\Columns\BadgeColumn::make('status')
                    ->label(t('railsky.fields.status'))
                    ->colors([
                        'warning' => 'pending',
                        'danger' => 'active',
                        'success' => 'lifted',
                        'secondary' => ['expired', 'appealed'],
                    ]),
                Tables\Columns\BadgeColumn::make('severity_level')
                    ->label(t('railsky.labels.severity_level'))
                    ->colors([
                        'success' => 'low',
                        'warning' => 'medium',
                        'danger' => ['high', 'critical'],
                    ]),
                Tables\Columns\TextColumn::make('start_date')
                    ->label(t('railsky.labels.from'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label(t('railsky.labels.to'))
                    ->date()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(t('railsky.fields.active'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(t('railsky.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(t('railsky.fields.status'))
                    ->options(EmployeeSuspension::STATUSES),
                Tables\Filters\SelectFilter::make('severity_level')
                    ->label(t('railsky.labels.severity_level'))
                    ->options(EmployeeSuspension::SEVERITY_LEVELS),
                Tables\Filters\Filter::make('active')
                    ->label(t('railsky.labels.active_suspensions'))
                    ->query(fn (Builder $query): Builder => $query->active()),
                Tables\Filters\Filter::make('expired')
                    ->label(t('railsky.labels.expired_suspensions'))
                    ->query(fn (Builder $query): Builder => $query->expired()),
                Tables\Filters\Filter::make('requiring_review')
                    ->label(t('railsky.labels.requiring_review'))
                    ->query(fn (Builder $query): Builder => $query->requiringReview()),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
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
            'index' => Pages\ListEmployeeSuspensions::route('/'),
            'create' => Pages\CreateEmployeeSuspension::route('/create'),
            'view' => Pages\ViewEmployeeSuspension::route('/{record}'),
            'edit' => Pages\EditEmployeeSuspension::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('employee', function ($query) {});
    }
}
