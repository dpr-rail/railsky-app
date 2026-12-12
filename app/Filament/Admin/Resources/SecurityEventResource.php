<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SecurityEventResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\EmployeeFunctionAssignment;
use App\Models\SecurityEvent;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SecurityEventResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = SecurityEvent::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 13;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.security_event.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.security_event.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.security_event.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make(__('railsky.resources.security_event.label'))
                    ->tabs([
                        Tabs\Tab::make(__('railsky.tabs.basic_data'))
                            ->schema([
                                Section::make(__('railsky.sections.event_information'))
                                    ->schema([
                                        Forms\Components\TextInput::make('event_number')
                                            ->label(t('railsky.labels.event_number'))
                                            ->helperText(t('railsky.help.event_number_generation'))
                                            ->placeholder(__('railsky.placeholders.auto_generated'))
                                            ->unique(table: 'security_events', column: 'event_number', ignoreRecord: true)
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('title')
                                            ->label(t('railsky.labels.title'))
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\Select::make('event_type_id')
                                            ->label(t('railsky.labels.event_type'))
                                            ->relationship('eventType', 'name')
                                            ->required(),
                                        Forms\Components\Select::make('severity_level_id')
                                            ->label(t('railsky.labels.severity_level'))
                                            ->relationship('severityLevel', 'name')
                                            ->required(),
                                        Forms\Components\Select::make('csm_classification')
                                            ->label(t('railsky.labels.csm_classification'))
                                            ->options(SecurityEvent::CSM_CLASSIFICATIONS)
                                            ->required(),
                                        Forms\Components\Select::make('event_status_id')
                                            ->label(t('railsky.fields.status'))
                                            ->relationship('eventStatus', 'name')
                                            ->required(),
                                    ])->columns(2),

                                Section::make(__('railsky.sections.time_and_place'))
                                    ->schema([
                                        Forms\Components\DatePicker::make('occurrence_date')
                                            ->label(t('railsky.labels.occurrence_date'))
                                            ->required(),
                                        Forms\Components\TimePicker::make('occurrence_time')
                                            ->label(t('railsky.labels.occurrence_time'))
                                            ->required(),
                                        Forms\Components\TextInput::make('location')
                                            ->label(t('railsky.labels.location'))
                                            ->required()
                                            ->maxLength(255),
                                    ])->columns(3),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.description'))
                            ->schema([
                                Section::make(__('railsky.sections.event_description'))
                                    ->schema([
                                        Forms\Components\Textarea::make('description')
                                            ->label(t('railsky.fields.description'))
                                            ->required()
                                            ->rows(5),
                                        Forms\Components\Textarea::make('immediate_actions_taken')
                                            ->label(t('railsky.labels.immediate_actions_taken'))
                                            ->rows(4),
                                    ]),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.responsibilities'))
                            ->schema([
                                Section::make(__('railsky.sections.responsibilities'))
                                    ->schema([
                                        Forms\Components\Select::make('reported_by_employee_id')
                                            ->label(t('railsky.labels.reported_by'))
                                            ->relationship('reportedByEmployee', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                                            ->searchable(['first_name', 'last_name', 'employee_number'])
                                            ->required(),
                                        Forms\Components\Select::make('assigned_to_employee_id')
                                            ->label(t('railsky.labels.assigned_to'))
                                            ->relationship('assignedToEmployee', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                                            ->searchable(['first_name', 'last_name', 'employee_number']),
                                        Forms\Components\Toggle::make('follow_up_required')
                                            ->label(t('railsky.labels.follow_up_required'))
                                            ->reactive(),
                                        Forms\Components\DatePicker::make('follow_up_date')
                                            ->label(t('railsky.labels.follow_up_date'))
                                            ->visible(fn (callable $get) => $get('follow_up_required')),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.investigation'))
                            ->schema([
                                Section::make(__('railsky.sections.investigation_findings'))
                                    ->schema([
                                        Forms\Components\Textarea::make('investigation_findings')
                                            ->label(t('railsky.labels.investigation_findings'))
                                            ->rows(4),
                                        Forms\Components\Textarea::make('corrective_actions')
                                            ->label(t('railsky.labels.corrective_actions'))
                                            ->rows(4),
                                        Forms\Components\Textarea::make('preventive_actions')
                                            ->label(t('railsky.labels.preventive_actions'))
                                            ->rows(4),
                                        Forms\Components\Repeater::make('witness_statements')
                                            ->label(t('railsky.labels.witness_statements'))
                                            ->schema([
                                                Forms\Components\TextInput::make('witness_name')
                                                    ->label(t('railsky.labels.witness_name'))
                                                    ->required(),
                                                Forms\Components\Textarea::make('statement')
                                                    ->label(t('railsky.labels.statement'))
                                                    ->required()
                                                    ->rows(3),
                                            ])
                                            ->columns(1)
                                            ->collapsible(),
                                    ]),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.involved_persons'))
                            ->schema([
                                Section::make(__('railsky.sections.persons_involved_in_event'))
                                    ->schema([
                                        Forms\Components\Repeater::make('involved_persons')
                                            ->label(t('railsky.labels.involved_persons'))
                                            ->relationship('involvedPersons')
                                            ->schema([
                                                Forms\Components\Select::make('employee_id')
                                                    ->label(t('railsky.labels.person'))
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
                                                Forms\Components\Select::make('involvement_type')
                                                    ->label(t('railsky.labels.involvement_type'))
                                                    ->options([
                                                        'directly_involved' => __('railsky.options.involvement_type.directly_involved'),
                                                        'witness' => __('railsky.options.involvement_type.witness'),
                                                        'affected' => __('railsky.options.involvement_type.affected'),
                                                        'responsible' => __('railsky.options.involvement_type.responsible'),
                                                        'supervisor' => __('railsky.options.involvement_type.supervisor'),
                                                        'other' => __('railsky.options.involvement_type.other'),
                                                    ])
                                                    ->required(),
                                                Forms\Components\Select::make('responsibility_level')
                                                    ->label(t('railsky.labels.responsibility_level'))
                                                    ->options([
                                                        'not_responsible' => __('railsky.options.responsibility_level.not_responsible'),
                                                        'partially_responsible' => __('railsky.options.responsibility_level.partially_responsible'),
                                                        'fully_responsible' => __('railsky.options.responsibility_level.fully_responsible'),
                                                        'unknown' => __('railsky.options.responsibility_level.unknown'),
                                                    ])
                                                    ->default('unknown')
                                                    ->required(),
                                                Forms\Components\Textarea::make('role_description')
                                                    ->label(t('railsky.labels.role_description'))
                                                    ->rows(2),
                                                Forms\Components\Textarea::make('actions_taken')
                                                    ->label(t('railsky.labels.actions_taken'))
                                                    ->rows(2),
                                                Forms\Components\Textarea::make('statement')
                                                    ->label(t('railsky.labels.statement'))
                                                    ->rows(3),
                                                Forms\Components\Toggle::make('statement_verified')
                                                    ->label(t('railsky.labels.statement_verified')),
                                                Forms\Components\DateTimePicker::make('statement_date')
                                                    ->label(t('railsky.labels.statement_date')),
                                                Forms\Components\Textarea::make('notes')
                                                    ->label(t('railsky.labels.notes'))
                                                    ->rows(2),
                                            ])
                                            ->columns(2)
                                            ->collapsible()
                                            ->cloneable()
                                            ->addActionLabel(__('railsky.actions.add_person')),
                                    ]),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.closure'))
                            ->schema([
                                Section::make(__('railsky.sections.event_closure'))
                                    ->schema([
                                        Forms\Components\DateTimePicker::make('closed_at')
                                            ->label(t('railsky.labels.closed_at')),
                                        Forms\Components\Select::make('closed_by_employee_id')
                                            ->label(t('railsky.labels.closed_by'))
                                            ->relationship('closedByEmployee', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                                            ->searchable(['first_name', 'last_name', 'employee_number']),
                                        Forms\Components\Repeater::make('investigation_notes')
                                            ->label(t('railsky.labels.investigation_notes'))
                                            ->schema([
                                                Forms\Components\DateTimePicker::make('timestamp')
                                                    ->label(t('railsky.labels.timestamp'))
                                                    ->default(now()),
                                                Forms\Components\TextInput::make('author')
                                                    ->label(t('railsky.labels.author'))
                                                    ->default(auth()->user()->name),
                                                Forms\Components\Textarea::make('note')
                                                    ->label(t('railsky.labels.note'))
                                                    ->required()
                                                    ->rows(3),
                                            ])
                                            ->columns(1)
                                            ->collapsible(),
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
                Tables\Columns\TextColumn::make('event_number')
                    ->label(t('railsky.labels.number_short'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->label(t('railsky.labels.title'))
                    ->searchable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('eventType.name')
                    ->label(t('railsky.labels.type')),
                Tables\Columns\TextColumn::make('severityLevel.name')
                    ->label(t('railsky.labels.severity_level')),
                Tables\Columns\TextColumn::make('eventStatus.name')
                    ->label(t('railsky.fields.status')),
                Tables\Columns\TextColumn::make('occurrence_date')
                    ->label(t('railsky.labels.date'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('assignedToEmployee.full_name')
                    ->label(t('railsky.labels.assigned_to'))
                    ->getStateUsing(fn ($record) => $record->assignedToEmployee ? $record->assignedToEmployee->first_name.' '.$record->assignedToEmployee->last_name : '-'),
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
                Tables\Filters\SelectFilter::make('event_type_id')
                    ->label(t('railsky.labels.event_type'))
                    ->relationship('eventType', 'name'),
                Tables\Filters\SelectFilter::make('severity_level_id')
                    ->label(t('railsky.labels.severity_level'))
                    ->relationship('severityLevel', 'name'),
                Tables\Filters\SelectFilter::make('event_status_id')
                    ->label(t('railsky.fields.status'))
                    ->relationship('eventStatus', 'name'),
                Tables\Filters\Filter::make('follow_up_overdue')
                    ->label(t('railsky.labels.follow_up_overdue'))
                    ->query(fn (Builder $query): Builder => $query->where('follow_up_required', true)
                        ->where('follow_up_date', '<', now())
                        ->whereHas('eventStatus', fn ($q) => $q->where('is_final_status', false))),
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
            ->defaultSort('occurrence_date', 'desc');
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
            'index' => Pages\ListSecurityEvents::route('/'),
            'create' => Pages\CreateSecurityEvent::route('/create'),
            'view' => Pages\ViewSecurityEvent::route('/{record}'),
            'edit' => Pages\EditSecurityEvent::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }
}
