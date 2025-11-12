<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MonitoringEventResource\Pages;
use App\Models\MonitoringEvent;
use App\Models\MonitoringCycle;
use App\Models\MonitoringEventType;
use App\Models\Translation;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Concerns\HasSubscriptionAccess;

class MonitoringEventResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = MonitoringEvent::class;
    protected static ?string $requiredModule = 'personal_management';
    protected static ?string $requiredFeature = null;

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
        return __('railsky.navigation.groups.master_data');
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

                Section::make(Translation::getTranslation('railsky.sections.evaluation_criteria', 'Bewertungskriterien'))
                    ->description(Translation::getTranslation('railsky.help.evaluation_criteria_description', 'Kriterien festlegen, die bei der Event-Durchführung bewertet werden'))
                    ->schema([
                        Forms\Components\Repeater::make('evaluation_criteria')
                            ->label(Translation::getTranslation('railsky.sections.evaluation_criteria', 'Bewertungskriterien'))
                            ->schema([
                                Forms\Components\Hidden::make('order')
                                    ->default(fn ($get, $state) => $state ?? 0),
                                Forms\Components\TextInput::make('name')
                                    ->label(Translation::getTranslation('railsky.labels.criterion_name', 'Kriteriumsname'))
                                    ->required()
                                    ->placeholder(Translation::getTranslation('railsky.placeholders.criterion_name', 'z.B. Pünktlichkeit, Sicherheitsausrüstung')),
                                Forms\Components\TextInput::make('code')
                                    ->label(Translation::getTranslation('railsky.labels.code', 'Code'))
                                    ->helperText(Translation::getTranslation('railsky.help.criterion_code', 'Eindeutiger Bezeichner (z.B. punctuality, safety_check)'))
                                    ->required()
                                    ->alphaDash(),
                                Forms\Components\Toggle::make('required')
                                    ->label(Translation::getTranslation('railsky.labels.required', 'Zwingend erforderlich'))
                                    ->helperText(Translation::getTranslation('railsky.help.criterion_required', 'Muss bei der Durchführung ausgefüllt werden'))
                                    ->default(true),
                                Forms\Components\Select::make('type')
                                    ->label(Translation::getTranslation('railsky.labels.criterion_type', 'Kriteriumstyp'))
                                    ->options([
                                        'score' => Translation::getTranslation('railsky.criterion_types.score', 'Numerische Bewertung'),
                                        'likert' => Translation::getTranslation('railsky.criterion_types.likert', 'Likert-Skala'),
                                        'timestamp' => Translation::getTranslation('railsky.criterion_types.timestamp', 'Zeitstempel'),
                                        'checkbox' => Translation::getTranslation('railsky.criterion_types.checkbox', 'Checkbox (Ja/Nein)'),
                                        'checkbox_group' => Translation::getTranslation('railsky.criterion_types.checkbox_group', 'Checkbox-Gruppe (Mehrfachauswahl)'),
                                        'select' => Translation::getTranslation('railsky.criterion_types.select', 'Auswahl (Dropdown)'),
                                        'radio_group' => Translation::getTranslation('railsky.criterion_types.radio_group', 'Radio-Gruppe (Einzelauswahl)'),
                                        'text' => Translation::getTranslation('railsky.criterion_types.text', 'Freitext'),
                                        'select_with_note' => Translation::getTranslation('railsky.criterion_types.select_with_note', 'Auswahl mit Bemerkung'),
                                        'signature' => Translation::getTranslation('railsky.criterion_types.signature', 'Unterschrift'),
                                    ])
                                    ->default('score')
                                    ->required()
                                    ->reactive(),
                                Forms\Components\TextInput::make('max_score')
                                    ->label(Translation::getTranslation('railsky.labels.max_score', 'Maximale Punktzahl'))
                                    ->numeric()
                                    ->default(10)
                                    ->visible(fn ($get) => $get('type') === 'score'),
                                Forms\Components\Select::make('likert_scale')
                                    ->label(Translation::getTranslation('railsky.labels.likert_scale_type', 'Likert-Skala-Typ'))
                                    ->options([
                                        '5' => Translation::getTranslation('railsky.likert_scale_types.5', '5-Punkte-Skala (Stimme nicht zu bis Stimme zu)'),
                                        '7' => Translation::getTranslation('railsky.likert_scale_types.7', '7-Punkte-Skala'),
                                        'satisfaction_5' => Translation::getTranslation('railsky.likert_scale_types.satisfaction_5', '5-Punkte-Zufriedenheit (Sehr unzufrieden bis Sehr zufrieden)'),
                                        'frequency_5' => Translation::getTranslation('railsky.likert_scale_types.frequency_5', '5-Punkte-Häufigkeit (Nie bis Immer)'),
                                        'quality_5' => Translation::getTranslation('railsky.likert_scale_types.quality_5', '5-Punkte-Qualität (Sehr schlecht bis Ausgezeichnet)'),
                                    ])
                                    ->default('5')
                                    ->visible(fn ($get) => $get('type') === 'likert'),
                                Forms\Components\TagsInput::make('options')
                                    ->label(Translation::getTranslation('railsky.labels.options', 'Optionen'))
                                    ->helperText(Translation::getTranslation('railsky.help.options_input', 'Optionen eingeben und nach jeder Option Enter drücken'))
                                    ->placeholder(Translation::getTranslation('railsky.placeholders.options', 'Option 1, Option 2, ...'))
                                    ->visible(fn ($get) => in_array($get('type'), ['checkbox_group', 'select', 'radio_group', 'select_with_note'])),
                                Forms\Components\Textarea::make('description')
                                    ->label(Translation::getTranslation('railsky.labels.description', 'Beschreibung/Anweisungen'))
                                    ->rows(2)
                                    ->placeholder(Translation::getTranslation('railsky.placeholders.criterion_description', 'Optional: Beschreiben Sie, was bewertet werden soll')),
                            ])
                            ->columns(2)
                            ->collapsible()
                            ->reorderable()
                            ->addActionLabel(Translation::getTranslation('railsky.actions.add_criterion', 'Kriterium hinzufügen'))
                            ->defaultItems(0),
                    ]),

                Section::make(Translation::getTranslation('railsky.sections.instructions_templates', 'Anweisungen & Textbausteine'))
                    ->schema([
                        Forms\Components\Textarea::make('instructions')
                            ->label(Translation::getTranslation('railsky.labels.instructions', 'Anweisungen'))
                            ->rows(4)
                            ->helperText(__('railsky.help.event_instructions')),

                        Forms\Components\Repeater::make('observation_templates')
                            ->label(Translation::getTranslation('railsky.labels.observation_templates', 'Textbausteine für Beobachtungen'))
                            ->schema([
                                Forms\Components\TextInput::make('label')
                                    ->label(Translation::getTranslation('railsky.labels.template_label', 'Bezeichnung'))
                                    ->required()
                                    ->placeholder(Translation::getTranslation('railsky.placeholders.template_label', 'z.B. Standardbeobachtung, Sicherheitshinweis')),
                                Forms\Components\Textarea::make('text')
                                    ->label(Translation::getTranslation('railsky.labels.template_text', 'Text'))
                                    ->required()
                                    ->rows(3)
                                    ->placeholder(Translation::getTranslation('railsky.placeholders.template_text', 'Der vordefinierte Text...')),
                            ])
                            ->columns(1)
                            ->collapsible()
                            ->addActionLabel(Translation::getTranslation('railsky.actions.add_template', 'Textbaustein hinzufügen'))
                            ->defaultItems(0),

                        Forms\Components\Repeater::make('recommendation_templates')
                            ->label(Translation::getTranslation('railsky.labels.recommendation_templates', 'Textbausteine für Empfehlungen'))
                            ->schema([
                                Forms\Components\TextInput::make('label')
                                    ->label(Translation::getTranslation('railsky.labels.template_label', 'Bezeichnung'))
                                    ->required()
                                    ->placeholder(Translation::getTranslation('railsky.placeholders.template_label', 'z.B. Nachschulung, Wiederholung')),
                                Forms\Components\Textarea::make('text')
                                    ->label(Translation::getTranslation('railsky.labels.template_text', 'Text'))
                                    ->required()
                                    ->rows(3)
                                    ->placeholder(Translation::getTranslation('railsky.placeholders.template_text', 'Der vordefinierte Text...')),
                            ])
                            ->columns(1)
                            ->collapsible()
                            ->addActionLabel(Translation::getTranslation('railsky.actions.add_template', 'Textbaustein hinzufügen'))
                            ->defaultItems(0),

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