<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MonitoringEventResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\MonitoringCycle;
use App\Models\MonitoringEvent;
use App\Models\MonitoringEventType;
use App\Models\Translation;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class MonitoringEventResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = MonitoringEvent::class;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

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
                Section::make(__('railsky.sections.event_details'))
                    ->schema([
                        Forms\Components\Select::make('monitoring_cycle_id')
                            ->label(__('railsky.labels.monitoring_cycle'))
                            ->options(MonitoringCycle::pluck('name', 'id')->toArray())
                            ->required(),
                        Forms\Components\Select::make('monitoring_event_type_id')
                            ->label(__('railsky.labels.event_type'))
                            ->options(MonitoringEventType::pluck('name', 'id')->toArray())
                            ->required(),
                        Forms\Components\TextInput::make('name')
                            ->label(__('railsky.fields.name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label(__('railsky.fields.description'))
                            ->rows(3),
                        Forms\Components\Toggle::make('is_mandatory')
                            ->label(__('railsky.labels.mandatory'))
                            ->default(false),
                    ])->columns(2),

                Section::make(__('railsky.sections.timing_configuration'))
                    ->description(__('railsky.help.timing_configuration_description'))
                    ->schema([
                        Forms\Components\Select::make('scheduling_type')
                            ->label(__('railsky.labels.scheduling_type'))
                            ->options([
                                'relative' => __('railsky.options.scheduling_type.relative'),
                                'absolute' => __('railsky.options.scheduling_type.absolute'),
                                'hybrid' => __('railsky.options.scheduling_type.hybrid'),
                            ])
                            ->default('relative')
                            ->reactive(),

                        // Relative scheduling fields
                        Forms\Components\TextInput::make('due_after_days')
                            ->label(__('railsky.labels.due_date_earliest'))
                            ->helperText(__('railsky.help.event_due_earliest'))
                            ->numeric()
                            ->minValue(0)
                            ->visible(fn ($get) => in_array($get('scheduling_type'), ['relative', 'hybrid'])),
                        Forms\Components\TextInput::make('due_before_days')
                            ->label(__('railsky.labels.due_date_latest'))
                            ->helperText(__('railsky.help.event_completion_deadline'))
                            ->numeric()
                            ->minValue(0)
                            ->visible(fn ($get) => in_array($get('scheduling_type'), ['relative', 'hybrid'])),

                        // Relative window start configuration
                        Section::make(__('railsky.sections.window_start_configuration'))
                            ->description(__('railsky.help.window_start_configuration'))
                            ->visible(fn ($get) => in_array($get('scheduling_type'), ['relative', 'hybrid']))
                            ->schema([
                                Forms\Components\Select::make('window_start_type')
                                    ->label(__('railsky.labels.window_start_type'))
                                    ->options([
                                        'relative_days' => __('railsky.options.window_start_type.relative_days'),
                                        'absolute_date' => __('railsky.options.window_start_type.absolute_date'),
                                    ])
                                    ->reactive(),

                                Forms\Components\TextInput::make('window_start_days')
                                    ->label(__('railsky.labels.window_start_days'))
                                    ->helperText(__('railsky.help.days_after_cycle_start'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->visible(fn ($get) => $get('window_start_type') === 'relative_days'),

                                Forms\Components\Select::make('window_start_absolute_month')
                                    ->label(__('railsky.labels.window_start_month'))
                                    ->options([
                                        1 => __('railsky.options.months.january'), 2 => __('railsky.options.months.february'), 3 => __('railsky.options.months.march'), 4 => __('railsky.options.months.april'),
                                        5 => __('railsky.options.months.may'), 6 => __('railsky.options.months.june'), 7 => __('railsky.options.months.july'), 8 => __('railsky.options.months.august'),
                                        9 => __('railsky.options.months.september'), 10 => __('railsky.options.months.october'), 11 => __('railsky.options.months.november'), 12 => __('railsky.options.months.december'),
                                    ])
                                    ->visible(fn ($get) => $get('window_start_type') === 'absolute_date')
                                    ->reactive(),

                                Forms\Components\Select::make('window_start_absolute_day_type')
                                    ->label(__('railsky.labels.window_start_date_type'))
                                    ->options([
                                        'date' => __('railsky.options.date_type.fixed_date'),
                                        'relative_weekday' => __('railsky.options.date_type.relative_weekday'),
                                    ])
                                    ->visible(fn ($get) => $get('window_start_type') === 'absolute_date' && $get('window_start_absolute_month'))
                                    ->reactive(),

                                Forms\Components\TextInput::make('window_start_absolute_day')
                                    ->label(__('railsky.labels.window_start_day'))
                                    ->helperText(__('railsky.help.day_of_month'))
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(31)
                                    ->visible(fn ($get) => $get('window_start_type') === 'absolute_date' && $get('window_start_absolute_day_type') === 'date'),

                                Forms\Components\Select::make('window_start_absolute_weekday')
                                    ->label(__('railsky.labels.window_start_weekday'))
                                    ->options([
                                        1 => __('railsky.options.weekdays.monday'), 2 => __('railsky.options.weekdays.tuesday'), 3 => __('railsky.options.weekdays.wednesday'), 4 => __('railsky.options.weekdays.thursday'),
                                        5 => __('railsky.options.weekdays.friday'), 6 => __('railsky.options.weekdays.saturday'), 7 => __('railsky.options.weekdays.sunday'),
                                    ])
                                    ->visible(fn ($get) => $get('window_start_type') === 'absolute_date' && $get('window_start_absolute_day_type') === 'relative_weekday'),

                                Forms\Components\Select::make('window_start_absolute_week_occurrence')
                                    ->label(__('railsky.labels.window_start_week_occurrence'))
                                    ->options([
                                        1 => __('railsky.options.week_occurrence.first'),
                                        2 => __('railsky.options.week_occurrence.second'),
                                        3 => __('railsky.options.week_occurrence.third'),
                                        4 => __('railsky.options.week_occurrence.fourth'),
                                        -1 => __('railsky.options.week_occurrence.last'),
                                    ])
                                    ->visible(fn ($get) => $get('window_start_type') === 'absolute_date' && $get('window_start_absolute_day_type') === 'relative_weekday'),
                            ]),

                        // Absolute scheduling fields
                        Forms\Components\Select::make('absolute_month')
                            ->label(__('railsky.labels.fixed_month'))
                            ->options([
                                1 => __('railsky.options.months.january'), 2 => __('railsky.options.months.february'), 3 => __('railsky.options.months.march'), 4 => __('railsky.options.months.april'),
                                5 => __('railsky.options.months.may'), 6 => __('railsky.options.months.june'), 7 => __('railsky.options.months.july'), 8 => __('railsky.options.months.august'),
                                9 => __('railsky.options.months.september'), 10 => __('railsky.options.months.october'), 11 => __('railsky.options.months.november'), 12 => __('railsky.options.months.december'),
                            ])
                            ->visible(fn ($get) => in_array($get('scheduling_type'), ['absolute', 'hybrid'])),

                        Forms\Components\Select::make('absolute_day_type')
                            ->label(__('railsky.labels.date_type'))
                            ->options([
                                'date' => __('railsky.options.date_type.fixed_date'),
                                'relative_weekday' => __('railsky.options.date_type.relative_weekday'),
                            ])
                            ->visible(fn ($get) => in_array($get('scheduling_type'), ['absolute', 'hybrid']))
                            ->reactive(),

                        Forms\Components\TextInput::make('absolute_day')
                            ->label(__('railsky.labels.day_of_month'))
                            ->helperText(__('railsky.help.day_of_month'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(31)
                            ->visible(fn ($get) => $get('absolute_day_type') === 'date'),

                        Forms\Components\Select::make('absolute_weekday')
                            ->label(__('railsky.labels.weekday'))
                            ->options([
                                1 => __('railsky.options.weekdays.monday'), 2 => __('railsky.options.weekdays.tuesday'), 3 => __('railsky.options.weekdays.wednesday'), 4 => __('railsky.options.weekdays.thursday'),
                                5 => __('railsky.options.weekdays.friday'), 6 => __('railsky.options.weekdays.saturday'), 7 => __('railsky.options.weekdays.sunday'),
                            ])
                            ->visible(fn ($get) => $get('absolute_day_type') === 'relative_weekday'),

                        Forms\Components\Select::make('absolute_week_occurrence')
                            ->label(__('railsky.labels.week_occurrence'))
                            ->options([
                                1 => __('railsky.options.week_occurrence.first'),
                                2 => __('railsky.options.week_occurrence.second'),
                                3 => __('railsky.options.week_occurrence.third'),
                                4 => __('railsky.options.week_occurrence.fourth'),
                                -1 => __('railsky.options.week_occurrence.last'),
                            ])
                            ->visible(fn ($get) => $get('absolute_day_type') === 'relative_weekday'),

                        // Absolute window start fields
                        Section::make(__('railsky.sections.time_window_start_optional'))
                            ->description(__('railsky.help.time_window_start_description'))
                            ->visible(fn ($get) => in_array($get('scheduling_type'), ['absolute', 'hybrid']))
                            ->schema([
                                Forms\Components\Select::make('absolute_window_start_month')
                                    ->label(__('railsky.labels.window_start_month'))
                                    ->options([
                                        1 => __('railsky.options.months.january'), 2 => __('railsky.options.months.february'), 3 => __('railsky.options.months.march'), 4 => __('railsky.options.months.april'),
                                        5 => __('railsky.options.months.may'), 6 => __('railsky.options.months.june'), 7 => __('railsky.options.months.july'), 8 => __('railsky.options.months.august'),
                                        9 => __('railsky.options.months.september'), 10 => __('railsky.options.months.october'), 11 => __('railsky.options.months.november'), 12 => __('railsky.options.months.december'),
                                    ])
                                    ->reactive(),

                                Forms\Components\Select::make('absolute_window_start_day_type')
                                    ->label(__('railsky.labels.window_start_date_type'))
                                    ->options([
                                        'date' => __('railsky.options.date_type.fixed_date'),
                                        'relative_weekday' => __('railsky.options.date_type.relative_weekday'),
                                    ])
                                    ->visible(fn ($get) => $get('absolute_window_start_month'))
                                    ->reactive(),

                                Forms\Components\TextInput::make('absolute_window_start_day')
                                    ->label(__('railsky.labels.window_start_day'))
                                    ->helperText(__('railsky.help.day_of_month'))
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(31)
                                    ->visible(fn ($get) => $get('absolute_window_start_day_type') === 'date'),

                                Forms\Components\Select::make('absolute_window_start_weekday')
                                    ->label(__('railsky.labels.window_start_weekday'))
                                    ->options([
                                        1 => __('railsky.options.weekdays.monday'), 2 => __('railsky.options.weekdays.tuesday'), 3 => __('railsky.options.weekdays.wednesday'), 4 => __('railsky.options.weekdays.thursday'),
                                        5 => __('railsky.options.weekdays.friday'), 6 => __('railsky.options.weekdays.saturday'), 7 => __('railsky.options.weekdays.sunday'),
                                    ])
                                    ->visible(fn ($get) => $get('absolute_window_start_day_type') === 'relative_weekday'),

                                Forms\Components\Select::make('absolute_window_start_week_occurrence')
                                    ->label(__('railsky.labels.window_start_week_occurrence'))
                                    ->options([
                                        1 => __('railsky.options.week_occurrence.first'),
                                        2 => __('railsky.options.week_occurrence.second'),
                                        3 => __('railsky.options.week_occurrence.third'),
                                        4 => __('railsky.options.week_occurrence.fourth'),
                                        -1 => __('railsky.options.week_occurrence.last'),
                                    ])
                                    ->visible(fn ($get) => $get('absolute_window_start_day_type') === 'relative_weekday'),
                            ]),

                        // Recurrence settings
                        Forms\Components\Toggle::make('is_recurring')
                            ->label(__('railsky.labels.recurring_event'))
                            ->helperText(__('railsky.help.create_multiple_occurrences'))
                            ->visible(fn ($get) => in_array($get('scheduling_type'), ['absolute', 'hybrid']))
                            ->reactive(),

                        Forms\Components\Select::make('recurrence_pattern')
                            ->label(__('railsky.labels.recurrence_pattern'))
                            ->options([
                                'yearly' => __('railsky.options.recurrence_pattern.yearly'),
                                'monthly' => __('railsky.options.recurrence_pattern.monthly'),
                                'custom' => __('railsky.options.recurrence_pattern.custom'),
                            ])
                            ->default('yearly')
                            ->visible(fn ($get) => $get('is_recurring')),

                        Forms\Components\TextInput::make('max_occurrences')
                            ->label(__('railsky.labels.max_occurrences'))
                            ->helperText(__('railsky.help.limit_occurrences'))
                            ->numeric()
                            ->minValue(1)
                            ->visible(fn ($get) => $get('is_recurring')),

                        // Common fields
                        Forms\Components\TextInput::make('duration_minutes')
                            ->label(__('railsky.labels.expected_duration_minutes'))
                            ->helperText(__('railsky.help.expected_duration'))
                            ->numeric()
                            ->minValue(1),
                        Forms\Components\Toggle::make('allows_early_completion')
                            ->label(__('railsky.labels.allow_early_completion'))
                            ->helperText(__('railsky.help.early_completion_allowed'))
                            ->default(true),
                        Forms\Components\TextInput::make('reminder_days_before')
                            ->label(__('railsky.labels.reminder_days_before'))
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
                            ->label(__('railsky.labels.required_documentation'))
                            ->schema([
                                Forms\Components\TextInput::make('document_type')
                                    ->label(__('railsky.labels.document_type'))
                                    ->required(),
                                Forms\Components\TextInput::make('description')
                                    ->label(__('railsky.fields.description')),
                                Forms\Components\Toggle::make('is_mandatory')
                                    ->label(__('railsky.labels.mandatory'))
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
                    ->label(__('railsky.fields.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('monitoringCycle.name')
                    ->label(__('railsky.labels.monitoring_cycle'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('eventType.name')
                    ->label(__('railsky.labels.event_type'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_mandatory')
                    ->label(__('railsky.labels.mandatory'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('time_window')
                    ->label(__('railsky.labels.time_window'))
                    ->getStateUsing(fn ($record) => $record->getTimeWindowDescription())
                    ->wrap(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('monitoring_cycle_id')
                    ->label(__('railsky.labels.monitoring_cycle'))
                    ->options(MonitoringCycle::pluck('name', 'id')->toArray()),
                Tables\Filters\SelectFilter::make('monitoring_event_type_id')
                    ->label(__('railsky.labels.event_type'))
                    ->options(MonitoringEventType::pluck('name', 'id')->toArray()),
                Tables\Filters\TernaryFilter::make('is_mandatory')
                    ->label(__('railsky.labels.mandatory')),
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
