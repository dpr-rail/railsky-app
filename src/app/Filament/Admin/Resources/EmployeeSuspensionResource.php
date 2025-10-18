<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;

use App\Filament\Admin\Resources\EmployeeSuspensionResource\Pages;
use App\Models\EmployeeSuspension;
use App\Models\Employee;
use App\Models\SuspensionReason;
use App\Models\EmployeeActionPlanTask;
use App\Models\ActionPlanTaskType;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;

class EmployeeSuspensionResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = EmployeeSuspension::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-no-symbol";

    protected static ?string $navigationLabel = null;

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
                Tabs::make('Mitarbeitersperrung Details')
                    ->tabs([
                        Tabs\Tab::make('Grunddaten')
                            ->schema([
                                Section::make('Sperrungsdetails')
                                    ->schema([
                                        Forms\Components\Select::make('employee_id')
                                            ->label('Mitarbeiter')
                                            ->relationship('employee', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                                            ->searchable(['first_name', 'last_name', 'employee_number'])
                                            ->required(),
                                        Forms\Components\Select::make('suspension_reason_id')
                                            ->label('Sperrgrund')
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
                                            ->label('Gesperrt von')
                                            ->relationship('suspendedBy', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                                            ->searchable(['first_name', 'last_name', 'employee_number'])
                                            ->required(),
                                        Forms\Components\Select::make('status')
                                            ->label('Status')
                                            ->options(EmployeeSuspension::STATUSES)
                                            ->default('pending')
                                            ->required(),
                                        Forms\Components\Select::make('severity_level')
                                            ->label('Schweregrad')
                                            ->options(EmployeeSuspension::SEVERITY_LEVELS)
                                            ->required(),
                                        Forms\Components\Toggle::make('is_active')
                                            ->label('Aktiv')
                                            ->default(true),
                                    ])->columns(2),

                                Section::make('Zeitraum')
                                    ->schema([
                                        Forms\Components\DatePicker::make('start_date')
                                            ->label('Startdatum')
                                            ->required()
                                            ->default(now()),
                                        Forms\Components\DatePicker::make('end_date')
                                            ->label('Enddatum')
                                            ->after('start_date'),
                                        Forms\Components\DatePicker::make('review_date')
                                            ->label('Überprüfungsdatum'),
                                        Forms\Components\DatePicker::make('appeal_period_end')
                                            ->label('Ende Einspruchsfrist'),
                                    ])->columns(2),

                                Section::make('Formelle Details')
                                    ->schema([
                                        Forms\Components\TextInput::make('suspension_order_number')
                                            ->label('Sperrungsverfügung Nr.')
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('decision_authority')
                                            ->label('Entscheidungsinstanz')
                                            ->maxLength(255),
                                        Forms\Components\Select::make('incident_type')
                                            ->label('Art des Vorfalls')
                                            ->options(EmployeeSuspension::getAvailableIncidentTypes())
                                            ->nullable()
                                            ->reactive()
                                            ->afterStateUpdated(function ($state, callable $set) {
                                                $set('incident_id', null);
                                                $set('underlying_incident', null);
                                            }),
                                        Forms\Components\Select::make('incident_id')
                                            ->label('Spezifischer Vorfall')
                                            ->options(function (callable $get) {
                                                $incidentType = $get('incident_type');
                                                $employeeId = $get('employee_id');

                                                if (!$incidentType || !$employeeId) {
                                                    return [];
                                                }

                                                switch ($incidentType) {
                                                    case 'medical_examination':
                                                        return \App\Models\MedicalExamination::where('employee_id', $employeeId)
                                                            ->orderBy('examination_date', 'desc')
                                                            ->get()
                                                            ->mapWithKeys(function ($exam) {
                                                                return [$exam->id => "{$exam->examination_type} - " . $exam->examination_date->format('d.m.Y')];
                                                            });

                                                    case 'employee_monitoring_event_execution':
                                                        return \App\Models\EmployeeMonitoringEventExecution::whereHas('employeeMonitoring', function ($query) use ($employeeId) {
                                                                $query->where('employee_id', $employeeId);
                                                            })
                                                            ->orderBy('planned_date', 'desc')
                                                            ->get()
                                                            ->mapWithKeys(function ($event) {
                                                                $date = $event->planned_date ? $event->planned_date->format('d.m.Y') : 'Kein Datum';
                                                                return [$event->id => "{$event->name} - {$date}"];
                                                            });

                                                    case 'security_event':
                                                        return \App\Models\SecurityEvent::whereHas('involvedPersons', function ($query) use ($employeeId) {
                                                                $query->where('employee_id', $employeeId);
                                                            })
                                                            ->orderBy('occurrence_date', 'desc')
                                                            ->get()
                                                            ->mapWithKeys(function ($event) {
                                                                $date = $event->occurrence_date ? $event->occurrence_date->format('d.m.Y') : 'Kein Datum';
                                                                return [$event->id => "{$event->title} - {$date}"];
                                                            });

                                                    default:
                                                        return [];
                                                }
                                            })
                                            ->searchable()
                                            ->visible(fn (callable $get) => $get('incident_type') && $get('incident_type') !== 'manual'),
                                        Forms\Components\TextInput::make('underlying_incident')
                                            ->label('Beschreibung des Vorfalls')
                                            ->maxLength(255)
                                            ->visible(fn (callable $get) => !$get('incident_type') || $get('incident_type') === 'manual')
                                            ->required(fn (callable $get) => !$get('incident_type') || $get('incident_type') === 'manual'),
                                    ])->columns(3),
                            ]),

                        Tabs\Tab::make('Details')
                            ->schema([
                                Section::make('Beschreibung')
                                    ->schema([
                                        Forms\Components\Textarea::make('description')
                                            ->label('Beschreibung')
                                            ->rows(4),
                                    ]),

                                Section::make('Aktionsplan')
                                    ->schema([
                                        Forms\Components\Textarea::make('action_plan')
                                            ->label('Allgemeine Aktionsplan-Beschreibung')
                                            ->rows(3)
                                            ->helperText(__('railsky.help.action_plan_description')),
                                        Forms\Components\Textarea::make('conditions_for_reinstatement')
                                            ->label('Bedingungen für Wiedereinsetzung')
                                            ->rows(3),
                                    ])->columns(2),

                                Section::make('Aktionsplan Details')
                                    ->description('Details des zugeordneten strukturierten Aktionsplans')
                                    ->schema([
                                        Forms\Components\Placeholder::make('action_plan_title')
                                            ->label('Aktionsplan Titel')
                                            ->content(fn ($record) => $record->actionPlan?->title ?? 'Kein Aktionsplan erstellt'),

                                        Forms\Components\Placeholder::make('action_plan_status')
                                            ->label('Aktionsplan Status')
                                            ->content(function ($record) {
                                                if (!$record->actionPlan) {
                                                    return '-';
                                                }
                                                $statusLabels = [
                                                    'pending' => 'Ausstehend',
                                                    'in_progress' => 'In Bearbeitung',
                                                    'completed' => 'Abgeschlossen',
                                                    'failed' => 'Fehlgeschlagen',
                                                    'cancelled' => 'Abgebrochen',
                                                ];
                                                return $statusLabels[$record->actionPlan->status] ?? $record->actionPlan->status;
                                            }),

                                        Forms\Components\Placeholder::make('action_plan_progress')
                                            ->label('Fortschritt')
                                            ->content(function ($record) {
                                                if (!$record->actionPlan) {
                                                    return '-';
                                                }
                                                $total = $record->actionPlan->total_tasks;
                                                $completed = $record->actionPlan->completed_tasks;
                                                $percentage = $total > 0 ? $record->actionPlan->getProgressPercentage() : 0;
                                                return "{$completed}/{$total} Aufgaben ({$percentage}%)";
                                            }),

                                        Forms\Components\Placeholder::make('action_plan_deadline')
                                            ->label('Frist')
                                            ->content(fn ($record) => $record->actionPlan?->deadline?->format('d.m.Y') ?? '-'),

                                        Forms\Components\Placeholder::make('action_plan_created')
                                            ->label('Erstellt am')
                                            ->content(fn ($record) => $record->actionPlan?->created_at?->format('d.m.Y H:i') ?? '-'),

                                        Forms\Components\Placeholder::make('action_plan_updated')
                                            ->label('Aktualisiert am')
                                            ->content(fn ($record) => $record->actionPlan?->updated_at?->format('d.m.Y H:i') ?? '-'),
                                    ])
                                    ->columns(3)
                                    ->visible(fn ($record) => $record && $record->actionPlan),

                                Section::make('Aktionsplan-Aufgaben')
                                    ->description('Strukturierte Aufgaben mit Verantwortlichkeiten, Fristen und Genehmigungsworkflow')
                                    ->schema([
                                        Forms\Components\Repeater::make('actionPlanTasks')
                                            ->label('')
                                            ->schema([
                                                Forms\Components\TextInput::make('title')
                                                    ->label('Aufgabe')
                                                    ->required()
                                                    ->columnSpan(2),
                                                Forms\Components\Select::make('action_plan_task_type_id')
                                                    ->label('Typ')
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
                                                    ->label('Beschreibung')
                                                    ->rows(2)
                                                    ->columnSpanFull(),
                                                Forms\Components\Select::make('priority')
                                                    ->label('Priorität')
                                                    ->options(EmployeeActionPlanTask::PRIORITIES)
                                                    ->default('medium'),
                                                Forms\Components\Select::make('status')
                                                    ->label('Status')
                                                    ->options(EmployeeActionPlanTask::STATUSES)
                                                    ->default('pending'),
                                                Forms\Components\DatePicker::make('due_date')
                                                    ->label('Fällig am'),
                                                Forms\Components\TextInput::make('estimated_hours')
                                                    ->label('Geschätzte Stunden')
                                                    ->numeric()
                                                    ->step(0.5),
                                                Forms\Components\Select::make('assigned_to_employee_id')
                                                    ->label('Zugewiesen an')
                                                    ->options(function () {
                                                        return \App\Models\Employee::orderBy('employee_number')
                                                            ->get()
                                                            ->mapWithKeys(fn ($employee) => [
                                                                $employee->id => "{$employee->employee_number} - {$employee->first_name} {$employee->last_name}"
                                                            ]);
                                                    })
                                                    ->searchable(),
                                                Forms\Components\Select::make('supervisor_employee_id')
                                                    ->label('Supervisor')
                                                    ->options(function () {
                                                        return \App\Models\Employee::orderBy('employee_number')
                                                            ->get()
                                                            ->mapWithKeys(fn ($employee) => [
                                                                $employee->id => "{$employee->employee_number} - {$employee->first_name} {$employee->last_name}"
                                                            ]);
                                                    })
                                                    ->searchable(),
                                                Forms\Components\Toggle::make('requires_approval')
                                                    ->label('Genehmigung erforderlich')
                                                    ->reactive(),
                                                Forms\Components\Select::make('approval_status')
                                                    ->label('Genehmigungsstatus')
                                                    ->options(EmployeeActionPlanTask::APPROVAL_STATUSES)
                                                    ->default('not_required')
                                                    ->visible(fn (callable $get) => $get('requires_approval')),
                                                Forms\Components\TextInput::make('progress_percentage')
                                                    ->label('Fortschritt (%)')
                                                    ->numeric()
                                                    ->minValue(0)
                                                    ->maxValue(100)
                                                    ->step(5)
                                                    ->default(0),
                                                Forms\Components\Textarea::make('completion_notes')
                                                    ->label('Abschlussnotizen')
                                                    ->rows(2)
                                                    ->visible(fn (callable $get) => in_array($get('status'), ['completed', 'in_progress']))
                                                    ->columnSpanFull(),
                                            ])
                                            ->collapsed()
                                            ->itemLabel(function (array $state): ?string {
                                                if (!isset($state['title'])) {
                                                    return 'Neue Aufgabe';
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
                                                    $label .= " | Priorität: {$priorityLabel}";
                                                }

                                                // Add due date if available
                                                if (isset($state['due_date']) && $state['due_date']) {
                                                    $dueDate = $state['due_date'];
                                                    if ($dueDate instanceof \Carbon\Carbon) {
                                                        $label .= " | Fällig: " . $dueDate->format('d.m.Y');
                                                    } elseif (is_string($dueDate)) {
                                                        try {
                                                            $label .= " | Fällig: " . \Carbon\Carbon::parse($dueDate)->format('d.m.Y');
                                                        } catch (\Exception $e) {
                                                            // Ignore parsing errors
                                                        }
                                                    }
                                                }

                                                return $label;
                                            })
                                            ->orderColumn('sort_order')
                                            ->reorderableWithButtons()
                                            ->addActionLabel('Aufgabe hinzufügen')
                                            ->collapsible()
                                            ->columns(3)
                                            ->saveRelationshipsUsing(function ($component, $state, $record) {
                                                // Stelle sicher, dass ein ActionPlan existiert
                                                if (!$record->actionPlan) {
                                                    $actionPlan = $record->actionPlan()->create([
                                                        'employee_id' => $record->employee_id,
                                                        'title' => 'Maßnahmenplan für Sperrung',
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

                                Section::make('Dokumentenreferenzen')
                                    ->schema([
                                        Forms\Components\Repeater::make('document_references')
                                            ->label('Dokumentenreferenzen')
                                            ->schema([
                                                Forms\Components\TextInput::make('title')
                                                    ->label('Titel')
                                                    ->required(),
                                                Forms\Components\TextInput::make('reference')
                                                    ->label('Referenz')
                                                    ->required(),
                                                Forms\Components\Textarea::make('description')
                                                    ->label('Beschreibung')
                                                    ->rows(2),
                                            ])
                                            ->columns(2)
                                            ->collapsible(),
                                    ]),
                            ]),

                        Tabs\Tab::make('Aufhebung')
                            ->schema([
                                Section::make('Aufhebungsdetails')
                                    ->schema([
                                        Forms\Components\DateTimePicker::make('lifted_date')
                                            ->label('Aufgehoben am'),
                                        Forms\Components\Select::make('lifted_by_employee_id')
                                            ->label('Aufgehoben von')
                                            ->relationship('liftedBy', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                                            ->searchable(['first_name', 'last_name', 'employee_number']),
                                        Forms\Components\Textarea::make('lift_reason')
                                            ->label('Grund der Aufhebung')
                                            ->rows(3),
                                        Forms\Components\Textarea::make('notes')
                                            ->label('Notizen')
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
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_number')
                    ->label('Mitarbeiter Nr.')
                    ->searchable(),
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label('Name')
                    ->getStateUsing(fn ($record) => $record->employee->first_name . ' ' . $record->employee->last_name)
                    ->searchable(['employee.first_name', 'employee.last_name']),
                Tables\Columns\TextColumn::make('suspensionReason.name')
                    ->label('Sperrgrund')
                    ->searchable(),
                Tables\Columns\TextColumn::make('incident_display')
                    ->label('Zugrundeliegender Vorfall')
                    ->getStateUsing(fn ($record) => $record->getIncidentDisplayName())
                    ->wrap()
                    ->limit(50),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'warning' => 'pending',
                        'danger' => 'active',
                        'success' => 'lifted',
                        'secondary' => ['expired', 'appealed'],
                    ]),
                Tables\Columns\BadgeColumn::make('severity_level')
                    ->label('Schweregrad')
                    ->colors([
                        'success' => 'low',
                        'warning' => 'medium',
                        'danger' => ['high', 'critical'],
                    ]),
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Von')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label('Bis')
                    ->date()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktiv')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Erstellt am')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(EmployeeSuspension::STATUSES),
                Tables\Filters\SelectFilter::make('severity_level')
                    ->label('Schweregrad')
                    ->options(EmployeeSuspension::SEVERITY_LEVELS),
                Tables\Filters\Filter::make('active')
                    ->label('Aktive Sperrungen')
                    ->query(fn (Builder $query): Builder => $query->active()),
                Tables\Filters\Filter::make('expired')
                    ->label('Abgelaufene Sperrungen')
                    ->query(fn (Builder $query): Builder => $query->expired()),
                Tables\Filters\Filter::make('requiring_review')
                    ->label('Überprüfung erforderlich')
                    ->query(fn (Builder $query): Builder => $query->requiringReview()),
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
            ->whereHas('employee', function ($query) {
                $query->where('tenant_id', auth()->user()?->tenant_id);
            });
    }
}