<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SuspensionActionPlanResource\Pages;
use App\Models\SuspensionActionPlanTask;
use App\Models\EmployeeSuspension;
use App\Models\ActionPlanTaskType;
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

class SuspensionActionPlanResource extends Resource
{
    protected static ?string $model = SuspensionActionPlanTask::class;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-clipboard-document-list";

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.suspension_action_plan.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.suspension_action_plan.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.suspension_action_plan.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make('Aktionsplan Details')
                    ->tabs([
                        Tabs\Tab::make('Grunddaten')
                            ->schema([
                                Section::make('Zuordnung')
                                    ->schema([
                                        Forms\Components\Select::make('employee_suspension_id')
                                            ->label('Mitarbeitersperrung')
                                            ->relationship('employeeSuspension')
                                            ->getOptionLabelFromRecordUsing(fn ($record) =>
                                                "{$record->employee->employee_number} - {$record->employee->first_name} {$record->employee->last_name} ({$record->suspension_date})"
                                            )
                                            ->searchable()
                                            ->required(),
                                        Forms\Components\Select::make('action_plan_task_type_id')
                                            ->label('Aufgabentyp')
                                            ->relationship('taskType', 'name')
                                            ->required()
                                            ->reactive()
                                            ->afterStateUpdated(function ($state, callable $set) {
                                                if ($state) {
                                                    $taskType = ActionPlanTaskType::find($state);
                                                    if ($taskType) {
                                                        $set('estimated_hours', $taskType->default_estimated_hours);
                                                        $set('requires_approval', $taskType->requires_approval_by_default);
                                                        $set('responsible_role', $taskType->responsible_role);
                                                    }
                                                }
                                            }),
                                    ])->columns(2),

                                Section::make('Aufgabenbeschreibung')
                                    ->schema([
                                        Forms\Components\TextInput::make('task_title')
                                            ->label('Aufgabentitel')
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\Textarea::make('task_description')
                                            ->label('Beschreibung')
                                            ->rows(3),
                                        Forms\Components\Textarea::make('verification_criteria')
                                            ->label('Überprüfungskriterien')
                                            ->rows(3),
                                    ]),

                                Section::make('Verantwortlichkeit und Termine')
                                    ->schema([
                                        Forms\Components\Select::make('responsible_role')
                                            ->label('Verantwortliche Rolle')
                                            ->options(ActionPlanTaskType::RESPONSIBLE_ROLES)
                                            ->nullable(),
                                        Forms\Components\Select::make('assigned_to_employee_id')
                                            ->label('Zugewiesen an')
                                            ->relationship('assignedTo', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) =>
                                                "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                                            )
                                            ->searchable(['first_name', 'last_name', 'employee_number'])
                                            ->nullable(),
                                        Forms\Components\DatePicker::make('due_date')
                                            ->label('Fälligkeitsdatum')
                                            ->required(),
                                        Forms\Components\TextInput::make('estimated_hours')
                                            ->label('Geschätzte Stunden')
                                            ->numeric()
                                            ->step(0.5)
                                            ->minValue(0),
                                    ])->columns(2),

                                Section::make('Status und Genehmigung')
                                    ->schema([
                                        Forms\Components\Select::make('status')
                                            ->label('Status')
                                            ->options([
                                                'pending' => 'Ausstehend',
                                                'in_progress' => 'In Bearbeitung',
                                                'completed' => 'Abgeschlossen',
                                                'cancelled' => 'Abgebrochen',
                                                'overdue' => 'Überfällig',
                                            ])
                                            ->default('pending')
                                            ->required(),
                                        Forms\Components\Toggle::make('requires_approval')
                                            ->label('Genehmigung erforderlich')
                                            ->default(false),
                                        Forms\Components\DateTimePicker::make('completed_at')
                                            ->label('Abgeschlossen am')
                                            ->nullable(),
                                        Forms\Components\Select::make('approved_by_employee_id')
                                            ->label('Genehmigt von')
                                            ->relationship('approvedBy', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) =>
                                                "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                                            )
                                            ->searchable(['first_name', 'last_name', 'employee_number'])
                                            ->nullable(),
                                        Forms\Components\DateTimePicker::make('approved_at')
                                            ->label('Genehmigt am')
                                            ->nullable(),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make('Bemerkungen')
                            ->schema([
                                Section::make('Zusätzliche Informationen')
                                    ->schema([
                                        Forms\Components\Textarea::make('comments')
                                            ->label('Bemerkungen')
                                            ->rows(4),
                                        Forms\Components\Textarea::make('approval_comments')
                                            ->label('Genehmigungskommentare')
                                            ->rows(3),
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
                Tables\Columns\TextColumn::make('employeeSuspension.employee.employee_number')
                    ->label('Mitarbeiter-Nr.')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('employeeSuspension.employee.full_name')
                    ->label('Mitarbeiter')
                    ->getStateUsing(fn ($record) =>
                        $record->employeeSuspension->employee->first_name . ' ' .
                        $record->employeeSuspension->employee->last_name
                    )
                    ->searchable(['employeeSuspension.employee.first_name', 'employeeSuspension.employee.last_name']),
                Tables\Columns\TextColumn::make('taskType.display_name')
                    ->label('Aufgabentyp')
                    ->getStateUsing(fn ($record) => $record->taskType->display_name),
                Tables\Columns\TextColumn::make('task_title')
                    ->label('Aufgabe')
                    ->searchable()
                    ->limit(50),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'secondary' => 'pending',
                        'warning' => 'in_progress',
                        'success' => 'completed',
                        'danger' => 'cancelled',
                        'danger' => 'overdue',
                    ])
                    ->formatStateUsing(fn ($state) => match($state) {
                        'pending' => 'Ausstehend',
                        'in_progress' => 'In Bearbeitung',
                        'completed' => 'Abgeschlossen',
                        'cancelled' => 'Abgebrochen',
                        'overdue' => 'Überfällig',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('assignedTo.employee_number')
                    ->label('Zugewiesen an')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Fällig am')
                    ->date()
                    ->sortable(),
                Tables\Columns\IconColumn::make('requires_approval')
                    ->label('Genehmigung')
                    ->boolean(),
                Tables\Columns\TextColumn::make('estimated_hours')
                    ->label('Std.')
                    ->suffix(' h')
                    ->placeholder('-'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Ausstehend',
                        'in_progress' => 'In Bearbeitung',
                        'completed' => 'Abgeschlossen',
                        'cancelled' => 'Abgebrochen',
                        'overdue' => 'Überfällig',
                    ]),
                Tables\Filters\SelectFilter::make('action_plan_task_type_id')
                    ->label('Aufgabentyp')
                    ->relationship('taskType', 'name'),
                Tables\Filters\TernaryFilter::make('requires_approval')
                    ->label('Genehmigung erforderlich'),
                Tables\Filters\Filter::make('overdue')
                    ->label('Überfällig')
                    ->query(fn (Builder $query): Builder =>
                        $query->where('due_date', '<', now())
                              ->whereIn('status', ['pending', 'in_progress'])
                    ),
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
            ->defaultSort('due_date', 'asc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSuspensionActionPlans::route('/'),
            'create' => Pages\CreateSuspensionActionPlan::route('/create'),
            'view' => Pages\ViewSuspensionActionPlan::route('/{record}'),
            'edit' => Pages\EditSuspensionActionPlan::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['employeeSuspension.employee', 'taskType', 'assignedTo', 'approvedBy']);
    }
}