<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeActionPlanResource\Pages;
use App\Models\EmployeeActionPlan;
use App\Models\EmployeeActionPlanTask;
use App\Models\Employee;
use App\Models\EmployeeSuspension;
use App\Models\Translation;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Concerns\HasSubscriptionAccess;

class EmployeeActionPlanResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = EmployeeActionPlan::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-clipboard-document-list";

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return Translation::getTranslation('railsky.resources.employee_action_plan.navigation_label', 'Action Plans');
    }

    public static function getLabel(): string
    {
        return Translation::getTranslation('railsky.resources.employee_action_plan.label', 'Action Plan');
    }

    public static function getPluralLabel(): string
    {
        return Translation::getTranslation('railsky.resources.employee_action_plan.plural_label', 'Action Plans');
    }

    public static function getNavigationGroup(): ?string
    {
        return Translation::getTranslation('railsky.navigation.groups.personnel_management', 'Personnel Management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make('Tabs')
                    ->tabs([
                        Tabs\Tab::make(Translation::getTranslation('railsky.tabs.general', 'Allgemein'))
                            ->schema([
                                Section::make(Translation::getTranslation('railsky.sections.general_information', 'General Information'))
                                    ->schema([
                                        Forms\Components\Select::make('employee_id')
                                            ->label(Translation::getTranslation('railsky.labels.employee', 'Employee'))
                                            ->relationship('employee', 'employee_number')
                                            ->getOptionLabelFromRecordUsing(fn ($record) =>
                                                "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                                            )
                                            ->searchable(['employee_number', 'first_name', 'last_name'])
                                            ->required(),

                                        Forms\Components\Select::make('employee_suspension_id')
                                            ->label(Translation::getTranslation('railsky.labels.related_suspension', 'Related Suspension'))
                                            ->relationship('suspension', 'id')
                                            ->getOptionLabelFromRecordUsing(fn ($record) =>
                                                $record->suspensionReason->name . ' (' . $record->start_date->format('d.m.Y') . ')'
                                            )
                                            ->searchable()
                                            ->nullable()
                                            ->helperText(Translation::getTranslation('railsky.help.suspension_optional', 'Optional - only if action plan is related to a suspension')),

                                        Forms\Components\TextInput::make('title')
                                            ->label(Translation::getTranslation('railsky.labels.title', 'Title'))
                                            ->required()
                                            ->maxLength(255),

                                        Forms\Components\Textarea::make('description')
                                            ->label(Translation::getTranslation('railsky.labels.description', 'Description'))
                                            ->rows(3),

                                        Forms\Components\DatePicker::make('deadline')
                                            ->label(Translation::getTranslation('railsky.labels.deadline', 'Deadline'))
                                            ->nullable()
                                            ->helperText(Translation::getTranslation('railsky.help.deadline_standalone', 'Required only for standalone action plans (not from suspension)')),

                                        Forms\Components\Select::make('status')
                                            ->label(Translation::getTranslation('railsky.labels.status', 'Status'))
                                            ->options([
                                                'pending' => Translation::getTranslation('railsky.status.pending', 'Pending'),
                                                'in_progress' => Translation::getTranslation('railsky.status.in_progress', 'In Progress'),
                                                'completed' => Translation::getTranslation('railsky.status.completed', 'Completed'),
                                                'failed' => Translation::getTranslation('railsky.status.failed', 'Failed'),
                                                'cancelled' => Translation::getTranslation('railsky.status.cancelled', 'Cancelled'),
                                            ])
                                            ->default('pending')
                                            ->required(),

                                        Forms\Components\Textarea::make('notes')
                                            ->label(Translation::getTranslation('railsky.labels.notes', 'Notes'))
                                            ->rows(3),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make(Translation::getTranslation('railsky.tabs.tasks', 'Aufgaben'))
                            ->schema([
                                Section::make(Translation::getTranslation('railsky.sections.action_plan_tasks', 'Aktionsplan-Aufgaben'))
                                    ->schema([
                                        Forms\Components\Repeater::make('tasks')
                                            ->label('')
                                            ->relationship('tasks')
                                            ->schema([
                                                Forms\Components\TextInput::make('title')
                                                    ->label(Translation::getTranslation('railsky.labels.title', 'Title'))
                                                    ->required()
                                                    ->maxLength(255)
                                                    ->columnSpan(2),

                                                Forms\Components\Textarea::make('description')
                                                    ->label(Translation::getTranslation('railsky.labels.description', 'Description'))
                                                    ->rows(2)
                                                    ->columnSpan(2),

                                                Forms\Components\Select::make('task_type')
                                                    ->label(Translation::getTranslation('railsky.labels.task_type', 'Task Type'))
                                                    ->options(EmployeeActionPlanTask::getTaskTypeOptions())
                                                    ->default(EmployeeActionPlanTask::TASK_TYPE_CUSTOM)
                                                    ->required(),

                                                Forms\Components\Select::make('priority')
                                                    ->label(Translation::getTranslation('railsky.labels.priority', 'Priority'))
                                                    ->options(EmployeeActionPlanTask::PRIORITIES)
                                                    ->default('medium')
                                                    ->required(),

                                                Forms\Components\Select::make('status')
                                                    ->label(Translation::getTranslation('railsky.labels.status', 'Status'))
                                                    ->options(EmployeeActionPlanTask::STATUSES)
                                                    ->default(EmployeeActionPlanTask::STATUS_PENDING)
                                                    ->required()
                                                    ->reactive(),

                                                Forms\Components\Select::make('assigned_to_employee_id')
                                                    ->label(Translation::getTranslation('railsky.labels.assigned_to', 'Assigned To'))
                                                    ->relationship('assignedTo', 'employee_number')
                                                    ->getOptionLabelFromRecordUsing(fn ($record) =>
                                                        "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                                                    )
                                                    ->searchable(['employee_number', 'first_name', 'last_name'])
                                                    ->nullable(),

                                                Forms\Components\Select::make('supervisor_employee_id')
                                                    ->label(Translation::getTranslation('railsky.labels.supervisor', 'Supervisor'))
                                                    ->relationship('supervisor', 'employee_number')
                                                    ->getOptionLabelFromRecordUsing(fn ($record) =>
                                                        "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                                                    )
                                                    ->searchable(['employee_number', 'first_name', 'last_name'])
                                                    ->nullable(),

                                                Forms\Components\DatePicker::make('start_date')
                                                    ->label(Translation::getTranslation('railsky.labels.start_date', 'Start Date'))
                                                    ->nullable(),

                                                Forms\Components\DatePicker::make('due_date')
                                                    ->label(Translation::getTranslation('railsky.labels.due_date', 'Due Date'))
                                                    ->nullable()
                                                    ->afterOrEqual('start_date'),

                                                Forms\Components\DatePicker::make('completed_date')
                                                    ->label(Translation::getTranslation('railsky.labels.completed_date', 'Completed Date'))
                                                    ->nullable()
                                                    ->visible(fn ($get) => in_array($get('status'), [EmployeeActionPlanTask::STATUS_COMPLETED, EmployeeActionPlanTask::STATUS_CANCELLED])),

                                                Forms\Components\TextInput::make('estimated_hours')
                                                    ->label(Translation::getTranslation('railsky.labels.estimated_hours', 'Estimated Hours'))
                                                    ->numeric()
                                                    ->nullable()
                                                    ->minValue(0),

                                                Forms\Components\TextInput::make('actual_hours')
                                                    ->label(Translation::getTranslation('railsky.labels.actual_hours', 'Actual Hours'))
                                                    ->numeric()
                                                    ->nullable()
                                                    ->minValue(0)
                                                    ->visible(fn ($get) => in_array($get('status'), [EmployeeActionPlanTask::STATUS_COMPLETED, EmployeeActionPlanTask::STATUS_CANCELLED])),

                                                Forms\Components\TextInput::make('progress_percentage')
                                                    ->label(Translation::getTranslation('railsky.labels.progress_percentage', 'Progress %'))
                                                    ->numeric()
                                                    ->nullable()
                                                    ->minValue(0)
                                                    ->maxValue(100)
                                                    ->suffix('%'),

                                                Forms\Components\Toggle::make('requires_approval')
                                                    ->label(Translation::getTranslation('railsky.labels.requires_approval', 'Requires Approval'))
                                                    ->default(false)
                                                    ->reactive(),

                                                Forms\Components\Select::make('approval_status')
                                                    ->label(Translation::getTranslation('railsky.labels.approval_status', 'Approval Status'))
                                                    ->options(EmployeeActionPlanTask::APPROVAL_STATUSES)
                                                    ->default(EmployeeActionPlanTask::APPROVAL_NOT_REQUIRED)
                                                    ->required()
                                                    ->visible(fn ($get) => $get('requires_approval')),

                                                Forms\Components\Select::make('approved_by_employee_id')
                                                    ->label(Translation::getTranslation('railsky.labels.approved_by', 'Approved By'))
                                                    ->relationship('approvedBy', 'employee_number')
                                                    ->getOptionLabelFromRecordUsing(fn ($record) =>
                                                        "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                                                    )
                                                    ->searchable(['employee_number', 'first_name', 'last_name'])
                                                    ->nullable()
                                                    ->visible(fn ($get) => $get('approval_status') === EmployeeActionPlanTask::APPROVAL_APPROVED),

                                                Forms\Components\Textarea::make('approval_notes')
                                                    ->label(Translation::getTranslation('railsky.labels.approval_notes', 'Approval Notes'))
                                                    ->rows(2)
                                                    ->columnSpan(2)
                                                    ->visible(fn ($get) => $get('requires_approval')),

                                                Forms\Components\Textarea::make('completion_notes')
                                                    ->label(Translation::getTranslation('railsky.labels.completion_notes', 'Completion Notes'))
                                                    ->rows(2)
                                                    ->columnSpan(2)
                                                    ->visible(fn ($get) => in_array($get('status'), [EmployeeActionPlanTask::STATUS_COMPLETED, EmployeeActionPlanTask::STATUS_CANCELLED])),

                                                Forms\Components\Textarea::make('verification_criteria')
                                                    ->label(Translation::getTranslation('railsky.labels.verification_criteria', 'Verification Criteria'))
                                                    ->rows(2)
                                                    ->columnSpan(2)
                                                    ->helperText(Translation::getTranslation('railsky.help.verification_criteria', 'Criteria to verify task completion')),

                                                Forms\Components\Toggle::make('is_verified')
                                                    ->label(Translation::getTranslation('railsky.labels.is_verified', 'Is Verified'))
                                                    ->default(false)
                                                    ->reactive(),

                                                Forms\Components\Select::make('verified_by_employee_id')
                                                    ->label(Translation::getTranslation('railsky.labels.verified_by', 'Verified By'))
                                                    ->relationship('verifiedBy', 'employee_number')
                                                    ->getOptionLabelFromRecordUsing(fn ($record) =>
                                                        "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                                                    )
                                                    ->searchable(['employee_number', 'first_name', 'last_name'])
                                                    ->nullable()
                                                    ->visible(fn ($get) => $get('is_verified')),
                                            ])
                                            ->orderColumn('sort_order')
                                            ->reorderable()
                                            ->collapsible()
                                            ->collapsed()
                                            ->itemLabel(function (array $state): ?string {
                                                if (!isset($state['title'])) {
                                                    return Translation::getTranslation('railsky.labels.new_task', 'Neue Aufgabe');
                                                }

                                                $label = $state['title'];

                                                // Add task type if available
                                                if (isset($state['task_type'])) {
                                                    $taskTypes = EmployeeActionPlanTask::getTaskTypeOptions();
                                                    $taskTypeLabel = $taskTypes[$state['task_type']] ?? $state['task_type'];
                                                    $label .= " [{$taskTypeLabel}]";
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
                                                        $label .= " | Fällig: " . \Carbon\Carbon::parse($dueDate)->format('d.m.Y');
                                                    }
                                                }

                                                return $label;
                                            })
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->addActionLabel(Translation::getTranslation('railsky.actions.add_task', 'Aufgabe hinzufügen'))
                                            ->afterStateUpdated(function ($state, $set, $record) {
                                                if ($record) {
                                                    $record->updateTaskCounts();
                                                    $record->refresh();
                                                }
                                            }),
                                    ]),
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
                    ->label(Translation::getTranslation('railsky.labels.employee_number', 'Employee Number'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label(Translation::getTranslation('railsky.labels.employee_name', 'Employee Name'))
                    ->searchable(['first_name', 'last_name']),

                Tables\Columns\TextColumn::make('title')
                    ->label(Translation::getTranslation('railsky.labels.title', 'Title'))
                    ->searchable()
                    ->limit(50),

                Tables\Columns\IconColumn::make('suspension')
                    ->label(Translation::getTranslation('railsky.labels.type', 'Type'))
                    ->boolean()
                    ->getStateUsing(fn ($record) => !is_null($record->employee_suspension_id))
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->falseIcon('heroicon-o-clipboard-document-list')
                    ->trueColor('danger')
                    ->falseColor('primary'),

                Tables\Columns\TextColumn::make('deadline')
                    ->label(Translation::getTranslation('railsky.labels.deadline', 'Deadline'))
                    ->date('d.m.Y')
                    ->sortable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('progress')
                    ->label(Translation::getTranslation('railsky.labels.progress', 'Progress'))
                    ->formatStateUsing(fn ($record) =>
                        $record->total_tasks > 0
                            ? "{$record->completed_tasks}/{$record->total_tasks} (" . $record->getProgressPercentage() . "%)"
                            : '0/0'
                    ),

                Tables\Columns\BadgeColumn::make('status')
                    ->label(Translation::getTranslation('railsky.labels.status', 'Status'))
                    ->colors([
                        'secondary' => 'pending',
                        'warning' => 'in_progress',
                        'success' => 'completed',
                        'danger' => 'failed',
                        'gray' => 'cancelled',
                    ])
                    ->formatStateUsing(fn ($state) => Translation::getTranslation("railsky.status.$state", ucfirst($state))),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(Translation::getTranslation('railsky.labels.created_at', 'Created'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(Translation::getTranslation('railsky.labels.status', 'Status'))
                    ->options([
                        'pending' => Translation::getTranslation('railsky.status.pending', 'Pending'),
                        'in_progress' => Translation::getTranslation('railsky.status.in_progress', 'In Progress'),
                        'completed' => Translation::getTranslation('railsky.status.completed', 'Completed'),
                        'failed' => Translation::getTranslation('railsky.status.failed', 'Failed'),
                        'cancelled' => Translation::getTranslation('railsky.status.cancelled', 'Cancelled'),
                    ]),

                Tables\Filters\Filter::make('from_suspension')
                    ->label(Translation::getTranslation('railsky.filters.from_suspension', 'From Suspension'))
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('employee_suspension_id')),

                Tables\Filters\Filter::make('standalone')
                    ->label(Translation::getTranslation('railsky.filters.standalone', 'Standalone'))
                    ->query(fn (Builder $query): Builder => $query->whereNull('employee_suspension_id')),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                    Actions\RestoreBulkAction::make(),
                    Actions\ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployeeActionPlans::route('/'),
            'create' => Pages\CreateEmployeeActionPlan::route('/create'),
            'edit' => Pages\EditEmployeeActionPlan::route('/{record}/edit'),
            'view' => Pages\ViewEmployeeActionPlan::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
