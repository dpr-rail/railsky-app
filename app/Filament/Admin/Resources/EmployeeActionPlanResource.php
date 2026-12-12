<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeActionPlanResource\Pages;
use App\Filament\Concerns\HasActiveDivisionScope;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\EmployeeActionPlan;
use App\Models\EmployeeActionPlanTask;
use App\Models\EmployeeFunctionAssignment;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class EmployeeActionPlanResource extends Resource
{
    use HasActiveDivisionScope, HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = EmployeeActionPlan::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 14;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.employee_action_plan.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.employee_action_plan.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.employee_action_plan.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make('Tabs')
                    ->tabs([
                        Tabs\Tab::make(__('railsky.tabs.general'))
                            ->schema([
                                Section::make(__('railsky.sections.general_information'))
                                    ->schema([
                                        Forms\Components\Select::make('employee_id')
                                            ->label(t('railsky.labels.employee'))
                                            ->relationship('employee', 'employee_number')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                                            )
                                            ->searchable(['employee_number', 'first_name', 'last_name'])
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

                                        Forms\Components\Select::make('employee_suspension_id')
                                            ->label(t('railsky.labels.related_suspension'))
                                            ->relationship('suspension', 'id')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->suspensionReason->name.' ('.$record->start_date->format('d.m.Y').')'
                                            )
                                            ->searchable()
                                            ->nullable()
                                            ->helperText(t('railsky.help.suspension_optional')),

                                        Forms\Components\TextInput::make('title')
                                            ->label(t('railsky.labels.title'))
                                            ->required()
                                            ->maxLength(255),

                                        Forms\Components\Textarea::make('description')
                                            ->label(t('railsky.labels.description'))
                                            ->rows(3),

                                        Forms\Components\DatePicker::make('deadline')
                                            ->label(t('railsky.labels.deadline'))
                                            ->nullable()
                                            ->helperText(t('railsky.help.deadline_standalone')),

                                        Forms\Components\Select::make('status')
                                            ->label(t('railsky.labels.status'))
                                            ->options([
                                                'pending' => __('railsky.status.pending'),
                                                'in_progress' => __('railsky.status.in_progress'),
                                                'completed' => __('railsky.status.completed'),
                                                'failed' => __('railsky.status.failed'),
                                                'cancelled' => __('railsky.status.cancelled'),
                                            ])
                                            ->default('pending')
                                            ->required(),

                                        Forms\Components\Textarea::make('notes')
                                            ->label(t('railsky.labels.notes'))
                                            ->rows(3),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.tasks'))
                            ->schema([
                                Section::make(__('railsky.sections.action_plan_tasks'))
                                    ->schema([
                                        Forms\Components\Repeater::make('tasks')
                                            ->hiddenLabel()
                                            ->relationship('tasks')
                                            ->orderColumn('sort_order')
                                            ->schema([
                                                Forms\Components\TextInput::make('title')
                                                    ->label(t('railsky.labels.title'))
                                                    ->required()
                                                    ->maxLength(255)
                                                    ->columnSpan(2),

                                                Forms\Components\Textarea::make('description')
                                                    ->label(t('railsky.labels.description'))
                                                    ->rows(2)
                                                    ->columnSpan(2),

                                                Forms\Components\Select::make('task_type')
                                                    ->label(t('railsky.labels.task_type'))
                                                    ->options(EmployeeActionPlanTask::getTaskTypeOptions())
                                                    ->default(EmployeeActionPlanTask::TASK_TYPE_CUSTOM)
                                                    ->required(),

                                                Forms\Components\Select::make('priority')
                                                    ->label(t('railsky.labels.priority'))
                                                    ->options(EmployeeActionPlanTask::PRIORITIES)
                                                    ->default('medium')
                                                    ->required(),

                                                Forms\Components\Select::make('status')
                                                    ->label(t('railsky.labels.status'))
                                                    ->options(EmployeeActionPlanTask::STATUSES)
                                                    ->default(EmployeeActionPlanTask::STATUS_PENDING)
                                                    ->required()
                                                    ->reactive(),

                                                Forms\Components\Select::make('assigned_to_employee_id')
                                                    ->label(t('railsky.labels.assigned_to'))
                                                    ->relationship('assignedTo', 'employee_number')
                                                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                                                    )
                                                    ->searchable(['employee_number', 'first_name', 'last_name'])
                                                    ->nullable(),

                                                Forms\Components\Select::make('supervisor_employee_id')
                                                    ->label(t('railsky.labels.supervisor'))
                                                    ->relationship('supervisor', 'employee_number')
                                                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                                                    )
                                                    ->searchable(['employee_number', 'first_name', 'last_name'])
                                                    ->nullable(),

                                                Forms\Components\DatePicker::make('start_date')
                                                    ->label(t('railsky.labels.start_date'))
                                                    ->nullable(),

                                                Forms\Components\DatePicker::make('due_date')
                                                    ->label(t('railsky.labels.due_date'))
                                                    ->nullable()
                                                    ->afterOrEqual('start_date'),

                                                Forms\Components\DatePicker::make('completed_date')
                                                    ->label(t('railsky.labels.completed_date'))
                                                    ->nullable()
                                                    ->visible(fn ($get) => in_array($get('status'), [EmployeeActionPlanTask::STATUS_COMPLETED, EmployeeActionPlanTask::STATUS_CANCELLED])),

                                                Forms\Components\TextInput::make('estimated_hours')
                                                    ->label(t('railsky.labels.estimated_hours'))
                                                    ->numeric()
                                                    ->nullable()
                                                    ->minValue(0),

                                                Forms\Components\TextInput::make('actual_hours')
                                                    ->label(t('railsky.labels.actual_hours'))
                                                    ->numeric()
                                                    ->nullable()
                                                    ->minValue(0)
                                                    ->visible(fn ($get) => in_array($get('status'), [EmployeeActionPlanTask::STATUS_COMPLETED, EmployeeActionPlanTask::STATUS_CANCELLED])),

                                                Forms\Components\TextInput::make('progress_percentage')
                                                    ->label(t('railsky.labels.progress_percentage'))
                                                    ->numeric()
                                                    ->nullable()
                                                    ->minValue(0)
                                                    ->maxValue(100)
                                                    ->suffix('%'),

                                                Forms\Components\Toggle::make('requires_approval')
                                                    ->label(t('railsky.labels.requires_approval'))
                                                    ->default(false)
                                                    ->reactive(),

                                                Forms\Components\Select::make('approval_status')
                                                    ->label(t('railsky.labels.approval_status'))
                                                    ->options(EmployeeActionPlanTask::APPROVAL_STATUSES)
                                                    ->default(EmployeeActionPlanTask::APPROVAL_NOT_REQUIRED)
                                                    ->required()
                                                    ->visible(fn ($get) => $get('requires_approval')),

                                                Forms\Components\Select::make('approved_by_employee_id')
                                                    ->label(t('railsky.labels.approved_by'))
                                                    ->relationship('approvedBy', 'employee_number')
                                                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                                                    )
                                                    ->searchable(['employee_number', 'first_name', 'last_name'])
                                                    ->nullable()
                                                    ->visible(fn ($get) => $get('approval_status') === EmployeeActionPlanTask::APPROVAL_APPROVED),

                                                Forms\Components\Textarea::make('approval_notes')
                                                    ->label(t('railsky.labels.approval_notes'))
                                                    ->rows(2)
                                                    ->columnSpan(2)
                                                    ->visible(fn ($get) => $get('requires_approval')),

                                                Forms\Components\Textarea::make('completion_notes')
                                                    ->label(t('railsky.labels.completion_notes'))
                                                    ->rows(2)
                                                    ->columnSpan(2)
                                                    ->visible(fn ($get) => in_array($get('status'), [EmployeeActionPlanTask::STATUS_COMPLETED, EmployeeActionPlanTask::STATUS_CANCELLED])),

                                                Forms\Components\Textarea::make('verification_criteria')
                                                    ->label(t('railsky.labels.verification_criteria'))
                                                    ->rows(2)
                                                    ->columnSpan(2)
                                                    ->helperText(t('railsky.help.verification_criteria')),

                                                Forms\Components\Toggle::make('is_verified')
                                                    ->label(t('railsky.labels.is_verified'))
                                                    ->default(false)
                                                    ->reactive(),

                                                Forms\Components\Select::make('verified_by_employee_id')
                                                    ->label(t('railsky.labels.verified_by'))
                                                    ->relationship('verifiedBy', 'employee_number')
                                                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}"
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
                                                if (! isset($state['title'])) {
                                                    return __('railsky.labels.new_task');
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
                                                    if ($dueDate instanceof Carbon) {
                                                        $label .= ' | Fällig: '.$dueDate->format('d.m.Y');
                                                    } elseif (is_string($dueDate)) {
                                                        $label .= ' | Fällig: '.Carbon::parse($dueDate)->format('d.m.Y');
                                                    }
                                                }

                                                return $label;
                                            })
                                            ->columns(2)
                                            ->defaultItems(0)
                                            ->addActionLabel(__('railsky.actions.add_task'))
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
            ->modifyQueryUsing(fn (Builder $query): Builder => static::scopeToActiveDivision($query))
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_number')
                    ->label(t('railsky.labels.employee_number'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label(t('railsky.labels.employee_name'))
                    ->searchable(['first_name', 'last_name']),

                Tables\Columns\TextColumn::make('title')
                    ->label(t('railsky.labels.title'))
                    ->searchable()
                    ->limit(50),

                Tables\Columns\IconColumn::make('suspension')
                    ->label(t('railsky.labels.type'))
                    ->boolean()
                    ->getStateUsing(fn ($record) => ! is_null($record->employee_suspension_id))
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->falseIcon('heroicon-o-clipboard-document-list')
                    ->trueColor('danger')
                    ->falseColor('primary'),

                Tables\Columns\TextColumn::make('deadline')
                    ->label(t('railsky.labels.deadline'))
                    ->date('d.m.Y')
                    ->sortable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('progress')
                    ->label(t('railsky.labels.progress'))
                    ->formatStateUsing(fn ($record) => $record->total_tasks > 0
                            ? "{$record->completed_tasks}/{$record->total_tasks} (".$record->getProgressPercentage().'%)'
                            : '0/0'
                    ),

                Tables\Columns\BadgeColumn::make('status')
                    ->label(t('railsky.labels.status'))
                    ->colors([
                        'secondary' => 'pending',
                        'warning' => 'in_progress',
                        'success' => 'completed',
                        'danger' => 'failed',
                        'gray' => 'cancelled',
                    ])
                    ->formatStateUsing(fn ($state) => __("railsky.status.$state")),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(t('railsky.labels.created_at'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(t('railsky.labels.status'))
                    ->options([
                        'pending' => __('railsky.status.pending'),
                        'in_progress' => __('railsky.status.in_progress'),
                        'completed' => __('railsky.status.completed'),
                        'failed' => __('railsky.status.failed'),
                        'cancelled' => __('railsky.status.cancelled'),
                    ]),

                Tables\Filters\Filter::make('from_suspension')
                    ->label(t('railsky.filters.from_suspension'))
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('employee_suspension_id')),

                Tables\Filters\Filter::make('standalone')
                    ->label(t('railsky.filters.standalone'))
                    ->query(fn (Builder $query): Builder => $query->whereNull('employee_suspension_id')),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->recordActions([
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
