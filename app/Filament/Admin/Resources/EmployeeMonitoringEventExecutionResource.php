<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeMonitoringEventExecutionResource\Pages;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\MonitoringEventType;
use App\Models\Translation;
use App\Forms\Components\SignaturePad;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions;
use Filament\Forms;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use BackedEnum;
use App\Filament\Concerns\HasSubscriptionAccess;

class EmployeeMonitoringEventExecutionResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = EmployeeMonitoringEventExecution::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?int $navigationSort = 1;

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.navigation.monitoring_events');
    }

    public static function getModelLabel(): string
    {
        return Translation::getTranslation('railsky.resources.monitoring_event_execution', 'Überwachungsevent');
    }

    public static function getPluralModelLabel(): string
    {
        return Translation::getTranslation('railsky.resources.monitoring_event_executions', 'Überwachungsevents');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\IconColumn::make('executed_at')
                    ->label('Status')
                    ->icon(fn (EmployeeMonitoringEventExecution $record): string =>
                        $record->executed_at ? 'heroicon-o-check-circle' : 'heroicon-o-clock'
                    )
                    ->color(fn (EmployeeMonitoringEventExecution $record): string =>
                        $record->executed_at ? 'success' : 'gray'
                    )
                    ->tooltip(fn (EmployeeMonitoringEventExecution $record): string =>
                        $record->executed_at ? 'Durchgeführt' : 'Ausstehend'
                    )
                    ->alignCenter()
                    ->width('50px'),
                Tables\Columns\TextColumn::make('employeeMonitoring.employee.last_name')
                    ->label('Name')
                    ->sortable()
                    ->searchable()
                    ->limit(15),
                Tables\Columns\TextColumn::make('employeeMonitoring.employee.first_name')
                    ->label('Vorname')
                    ->sortable()
                    ->searchable()
                    ->limit(15),
                Tables\Columns\TextColumn::make('employeeMonitoring.employee.deploymentLocation.name')
                    ->label('Einsatzst.')
                    ->sortable()
                    ->searchable()
                    ->limit(15)
                    ->tooltip(fn ($record) => $record->employeeMonitoring->employee->deploymentLocation->name ?? ''),
                Tables\Columns\TextColumn::make('name')
                    ->label('Event')
                    ->sortable()
                    ->searchable()
                    ->limit(20)
                    ->wrap(),
                Tables\Columns\TextColumn::make('window_start_date')
                    ->label('Von')
                    ->date('d.m.Y')
                    ->sortable()
                    ->width('85px'),
                Tables\Columns\TextColumn::make('window_end_date')
                    ->label('Bis')
                    ->date('d.m.Y')
                    ->sortable()
                    ->color(fn (EmployeeMonitoringEventExecution $record): string =>
                        self::getWindowEndColor($record)
                    )
                    ->extraAttributes(fn (EmployeeMonitoringEventExecution $record): array => [
                        'style' => self::getWindowEndStyle($record),
                    ])
                    ->width('85px'),
                Tables\Columns\TextColumn::make('executed_at')
                    ->label('Durchgef.')
                    ->date('d.m.Y')
                    ->sortable()
                    ->placeholder('-')
                    ->width('85px'),
                Tables\Columns\TextColumn::make('planned_date')
                    ->label('Geplant')
                    ->date('d.m.Y')
                    ->sortable()
                    ->placeholder('-')
                    ->action(
                        Actions\Action::make('edit_planned_date')
                            ->visible(fn (EmployeeMonitoringEventExecution $record): bool => !$record->executed_at)
                            ->form([
                                Forms\Components\DatePicker::make('planned_date')
                                    ->label(Translation::getTranslation('railsky.fields.planned_date', 'Geplantes Datum'))
                                    ->minDate(now()->toDateString())
                                    ->native(false)
                                    ->displayFormat('d.m.Y'),
                            ])
                            ->action(function (EmployeeMonitoringEventExecution $record, array $data): void {
                                $record->update(['planned_date' => $data['planned_date']]);
                            })
                            ->modalHeading(Translation::getTranslation('railsky.actions.set_planned_date', 'Geplantes Datum festlegen'))
                            ->modalSubmitActionLabel(Translation::getTranslation('railsky.actions.save', 'Speichern'))
                    )
                    ->tooltip(fn (EmployeeMonitoringEventExecution $record): string =>
                        !$record->executed_at
                            ? Translation::getTranslation('railsky.tooltips.click_to_edit', 'Klicken zum Bearbeiten')
                            : ''
                    )
                    ->width('90px'),
                Tables\Columns\TextColumn::make('executor.full_name')
                    ->label('Zugeordnet')
                    ->sortable()
                    ->searchable(['first_name', 'last_name'])
                    ->placeholder('-')
                    ->action(
                        Actions\Action::make('assign_to_user')
                            ->visible(fn (EmployeeMonitoringEventExecution $record): bool => !$record->executed_at)
                            ->form([
                                Forms\Components\Select::make('executor_employee_id')
                                    ->label(Translation::getTranslation('railsky.fields.assigned_to', 'Zugeordnet zu'))
                                    ->relationship('executor', 'first_name')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->full_name)
                                    ->searchable(['first_name', 'last_name'])
                                    ->preload()
                                    ->nullable()
                                    ->default(fn () => auth()->user()->employee_id ?? auth()->id()),
                            ])
                            ->action(function (EmployeeMonitoringEventExecution $record, array $data): void {
                                $record->update(['executor_employee_id' => $data['executor_employee_id']]);
                            })
                            ->modalHeading(Translation::getTranslation('railsky.actions.assign_event', 'Event zuordnen'))
                            ->modalSubmitActionLabel(Translation::getTranslation('railsky.actions.save', 'Speichern'))
                    )
                    ->tooltip(fn (EmployeeMonitoringEventExecution $record): string =>
                        !$record->executed_at
                            ? Translation::getTranslation('railsky.tooltips.click_to_assign', 'Klicken zum Zuordnen')
                            : ''
                    )
                    ->limit(15),
                // Toggleable columns - hidden by default
                Tables\Columns\TextColumn::make('employeeMonitoring.monitoringCycle.name')
                    ->label('Zyklus')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('employeeMonitoring.end_date')
                    ->label('Zyklusende')
                    ->date('d.m.Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->striped()
            ->defaultSort('window_end_date', 'asc')
            ->filters([
                Tables\Filters\TernaryFilter::make('executed')
                    ->label(Translation::getTranslation('railsky.filters.execution_status', 'Durchführungsstatus'))
                    ->placeholder(Translation::getTranslation('railsky.filters.all_events', 'Alle Events'))
                    ->trueLabel(Translation::getTranslation('railsky.filters.executed_events', 'Durchgeführte Events'))
                    ->falseLabel(Translation::getTranslation('railsky.filters.pending_events', 'Noch nicht durchgeführt'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('executed_at'),
                        false: fn (Builder $query) => $query->whereNull('executed_at'),
                        blank: fn (Builder $query) => $query,
                    )
                    ->default(false),

                Tables\Filters\Filter::make('unplanned')
                    ->label(Translation::getTranslation('railsky.filters.unplanned_events', 'Ungeplante Events'))
                    ->query(fn (Builder $query): Builder => $query->whereNull('planned_date')),

                Tables\Filters\SelectFilter::make('deployment_location_id')
                    ->label(Translation::getTranslation('railsky.filters.workplace', 'Einsatzstelle'))
                    ->query(function ($query, $data) {
                        if ($data['value']) {
                            return $query->whereHas('employeeMonitoring.employee', function ($q) use ($data) {
                                $q->where('deployment_location_id', $data['value']);
                            });
                        }
                        return $query;
                    })
                    ->options(\App\Models\DeploymentLocation::pluck('name', 'id'))
                    ->searchable(),

                Tables\Filters\Filter::make('my_planned_events')
                    ->label(Translation::getTranslation('railsky.filters.my_planned_events', 'Meine geplanten Events'))
                    ->query(fn (Builder $query): Builder => $query
                        ->where('executor_employee_id', auth()->id())
                        ->whereNotNull('planned_date')
                    ),
            ])
            ->actions([
                Actions\Action::make('execute_event')
                    ->label(Translation::getTranslation('railsky.actions.execute', 'Durchführen'))
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->visible(fn (EmployeeMonitoringEventExecution $record): bool => !$record->executed_at)
                    ->modalHeading(Translation::getTranslation('railsky.actions.execute_event', 'Event durchführen'))
                    ->form(fn (EmployeeMonitoringEventExecution $record) => self::getExecuteEventFormSchema($record))
                    ->action(fn (array $data, EmployeeMonitoringEventExecution $record) => self::executeEvent($data, $record))
                    ->modalWidth('7xl')
                    ->modalSubmitActionLabel(Translation::getTranslation('railsky.actions.save', 'Speichern')),
                Actions\ViewAction::make()
                    ->label(Translation::getTranslation('railsky.actions.view', 'Ansehen')),
            ])
            ->bulkActions([]);
    }

    protected static function getWindowEndColor(EmployeeMonitoringEventExecution $record): string
    {
        $now = now();
        $windowEnd = $record->window_end_date;

        if ($record->executed_at) {
            // Grün wenn vor Ende durchgeführt, rot wenn nach Ende
            return $record->executed_at <= $windowEnd ? 'success' : 'danger';
        }

        // Nicht durchgeführt
        if ($windowEnd < $now) {
            return 'danger'; // Überschritten
        }

        $daysUntilEnd = $now->diffInDays($windowEnd, false);
        if ($daysUntilEnd <= 30) {
            return 'warning'; // 30 Tage vor Ablauf
        }

        return 'gray';
    }

    protected static function getWindowEndStyle(EmployeeMonitoringEventExecution $record): string
    {
        $now = now();
        $windowEnd = $record->window_end_date;

        if ($record->executed_at) {
            // Grün wenn vor Ende durchgeführt, rot mit weißer Schrift wenn nach Ende
            if ($record->executed_at <= $windowEnd) {
                return 'background-color: rgba(34, 197, 94, 0.2);'; // Grün transparent
            } else {
                return 'background-color: rgba(239, 68, 68, 0.2); color: white;'; // Rot transparent + weiße Schrift
            }
        }

        // Nicht durchgeführt
        if ($windowEnd < $now) {
            return 'background-color: rgba(239, 68, 68, 0.2); color: white;'; // Rot transparent + weiße Schrift
        }

        $daysUntilEnd = $now->diffInDays($windowEnd, false);
        if ($daysUntilEnd <= 30) {
            return 'background-color: rgba(251, 191, 36, 0.2);'; // Gelb transparent
        }

        return '';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployeeMonitoringEventExecutions::route('/'),
            'view' => Pages\ViewEmployeeMonitoringEventExecution::route('/{record}'),
        ];
    }

    /**
     * Get the execute event form schema
     */
    protected static function getExecuteEventFormSchema(EmployeeMonitoringEventExecution $record): array
    {
        $monitoringEvent = $record->monitoringEvent;
        $evaluationCriteria = $monitoringEvent->evaluation_criteria ?? [];

        // Sort criteria by order field
        if (!empty($evaluationCriteria)) {
            usort($evaluationCriteria, function($a, $b) {
                $orderA = $a['order'] ?? 999;
                $orderB = $b['order'] ?? 999;
                return $orderA <=> $orderB;
            });
        }

        $formFields = [
            Section::make(Translation::getTranslation('railsky.sections.execution_details', 'Durchführungsdetails'))
                ->schema([
                    Forms\Components\Select::make('executor_employee_id')
                        ->label(Translation::getTranslation('railsky.labels.executor', 'Durchführender'))
                        ->options(\App\Models\Employee::where('status', 'active')->get()->pluck('full_name', 'id'))
                        ->searchable()
                        ->required()
                        ->default(function () {
                            $user = auth()->user();
                            if ($user) {
                                $employee = \App\Models\Employee::where('user_id', $user->id)->first();
                                return $employee ? $employee->id : null;
                            }
                            return null;
                        }),
                    Forms\Components\TextInput::make('location')
                        ->label(Translation::getTranslation('railsky.labels.location', 'Ort')),
                    Forms\Components\DateTimePicker::make('executed_at')
                        ->label(Translation::getTranslation('railsky.labels.executed_at', 'Ausgeführt am'))
                        ->default(now())
                        ->required(),
                    Forms\Components\Select::make('status')
                        ->label(Translation::getTranslation('railsky.labels.status', 'Status'))
                        ->options([
                            'in_progress' => Translation::getTranslation('railsky.status.in_progress', 'In Bearbeitung'),
                            'completed' => Translation::getTranslation('railsky.status.completed', 'Abgeschlossen'),
                            'cancelled' => Translation::getTranslation('railsky.status.cancelled', 'Storniert'),
                        ])
                        ->default('completed')
                        ->required()
                        ->reactive(),
                    Forms\Components\Textarea::make('cancellation_reason')
                        ->label(Translation::getTranslation('railsky.labels.cancellation_reason', 'Begründung für Stornierung'))
                        ->required()
                        ->rows(3)
                        ->visible(fn ($get) => $get('status') === 'cancelled'),
                ])->columns(2),
        ];

        // Add evaluation criteria fields if available
        if (!empty($evaluationCriteria)) {
            $criteriaFields = [];
            foreach ($evaluationCriteria as $index => $criterion) {
                $type = $criterion['type'] ?? 'score';
                $fieldSchema = [];

                // Criterion name/label
                $fieldSchema[] = Forms\Components\Placeholder::make("criterion_{$index}_name")
                    ->label(Translation::getTranslation('railsky.labels.criterion', 'Kriterium'))
                    ->content($criterion['name'] ?? '');

                // Build field based on type
                $isRequired = $criterion['required'] ?? true;

                switch ($type) {
                    case 'score':
                        $fieldSchema[] = Forms\Components\TextInput::make("criteria.{$index}.score")
                            ->label(Translation::getTranslation('railsky.labels.score', 'Punkte'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue($criterion['max_score'] ?? 10)
                            ->default(0)
                            ->required($isRequired)
                            ->helperText(Translation::getTranslation('railsky.help.max_score', 'Max') . ': ' . ($criterion['max_score'] ?? 10));
                        break;

                    case 'likert':
                        $likertScale = $criterion['likert_scale'] ?? '5';
                        $likertOptions = self::getLikertOptions($likertScale);
                        $fieldSchema[] = Forms\Components\Radio::make("criteria.{$index}.text_value")
                            ->label(Translation::getTranslation('railsky.labels.rating', 'Bewertung'))
                            ->options($likertOptions)
                            ->required($isRequired)
                            ->inline(count($likertOptions) <= 5);
                        break;

                    case 'timestamp':
                        $fieldSchema[] = Forms\Components\DateTimePicker::make("criteria.{$index}.timestamp_value")
                            ->label(Translation::getTranslation('railsky.labels.timestamp', 'Zeitstempel'))
                            ->default(now())
                            ->required($isRequired);
                        break;

                    case 'checkbox':
                        $fieldSchema[] = Forms\Components\Checkbox::make("criteria.{$index}.boolean_value")
                            ->label(Translation::getTranslation('railsky.labels.value', 'Wert'))
                            ->required($isRequired);
                        break;

                    case 'checkbox_group':
                        $options = $criterion['options'] ?? [];
                        $fieldSchema[] = Forms\Components\CheckboxList::make("criteria.{$index}.checkbox_group_value")
                            ->label(Translation::getTranslation('railsky.labels.options', 'Optionen'))
                            ->options(array_combine($options, $options))
                            ->required($isRequired);
                        break;

                    case 'select':
                        $options = $criterion['options'] ?? [];
                        $fieldSchema[] = Forms\Components\Select::make("criteria.{$index}.text_value")
                            ->label(Translation::getTranslation('railsky.labels.selection', 'Auswahl'))
                            ->options(array_combine($options, $options))
                            ->required($isRequired);
                        break;

                    case 'radio_group':
                        $options = $criterion['options'] ?? [];
                        $fieldSchema[] = Forms\Components\Radio::make("criteria.{$index}.text_value")
                            ->label(Translation::getTranslation('railsky.labels.selection', 'Auswahl'))
                            ->options(array_combine($options, $options))
                            ->required($isRequired);
                        break;

                    case 'text':
                        $fieldSchema[] = Forms\Components\Textarea::make("criteria.{$index}.text_value")
                            ->label(Translation::getTranslation('railsky.labels.text', 'Text'))
                            ->rows(2)
                            ->required($isRequired);
                        break;

                    case 'select_with_note':
                        $options = $criterion['options'] ?? [];
                        $fieldSchema[] = Forms\Components\CheckboxList::make("criteria.{$index}.checkbox_group_value")
                            ->label(Translation::getTranslation('railsky.labels.selection', 'Auswahl'))
                            ->options(array_combine($options, $options))
                            ->required($isRequired);
                        $fieldSchema[] = Forms\Components\Textarea::make("criteria.{$index}.note_value")
                            ->label(Translation::getTranslation('railsky.labels.note', 'Bemerkung'))
                            ->rows(1);
                        break;

                    case 'signature':
                        $fieldSchema[] = SignaturePad::make("criteria.{$index}.signature_data")
                            ->label(Translation::getTranslation('railsky.labels.signature', 'Unterschrift'))
                            ->helperText(Translation::getTranslation('railsky.help.signature_pad', 'Bitte unterschreiben Sie mit der Maus oder dem Finger'))
                            ->required($isRequired)
                            ->canvasHeight(200)
                            ->penColor('#000000');
                        break;
                }

                $criteriaFields[] = Grid::make(count($fieldSchema))
                    ->schema($fieldSchema);

                // Store criterion metadata for later use
                $criteriaFields[] = Forms\Components\Hidden::make("criteria.{$index}.name")->default($criterion['name'] ?? '');
                $criteriaFields[] = Forms\Components\Hidden::make("criteria.{$index}.code")->default($criterion['code'] ?? '');
                $criteriaFields[] = Forms\Components\Hidden::make("criteria.{$index}.type")->default($type);
                if ($type === 'score') {
                    $criteriaFields[] = Forms\Components\Hidden::make("criteria.{$index}.max_score")->default($criterion['max_score'] ?? 10);
                }
            }

            $formFields[] = Section::make(Translation::getTranslation('railsky.sections.evaluation_criteria', 'Bewertungskriterien'))
                ->schema($criteriaFields)
                ->collapsible()
                ->visible(fn ($get) => $get('status') !== 'cancelled');
        }

        // Build observation and recommendation schema with templates
        $observationSchema = [];
        $recommendationSchema = [];

        // Observation templates
        $observationTemplates = $monitoringEvent->observation_templates ?? [];
        if (!empty($observationTemplates)) {
            $templateOptions = [];
            foreach ($observationTemplates as $index => $template) {
                $templateOptions[$index] = $template['label'] ?? "Template " . ($index + 1);
            }

            $observationSchema[] = Forms\Components\Select::make('observation_template_select')
                ->label(Translation::getTranslation('railsky.labels.insert_template', 'Textbaustein einfügen'))
                ->options($templateOptions)
                ->placeholder(Translation::getTranslation('railsky.placeholders.select_template', 'Textbaustein auswählen...'))
                ->reactive()
                ->afterStateUpdated(function ($state, callable $set, callable $get) use ($observationTemplates) {
                    if ($state !== null && isset($observationTemplates[$state])) {
                        $currentText = $get('observations') ?? '';
                        $templateText = $observationTemplates[$state]['text'] ?? '';

                        // Append template text with separator if there's existing content
                        $newText = $currentText
                            ? $currentText . "\n\n" . $templateText
                            : $templateText;

                        $set('observations', $newText);
                        $set('observation_template_select', null); // Reset selection
                    }
                });
        }

        $observationSchema[] = Forms\Components\Textarea::make('observations')
            ->label(Translation::getTranslation('railsky.labels.observations', 'Beobachtungen'))
            ->rows(4);

        // Recommendation templates
        $recommendationTemplates = $monitoringEvent->recommendation_templates ?? [];
        if (!empty($recommendationTemplates)) {
            $templateOptions = [];
            foreach ($recommendationTemplates as $index => $template) {
                $templateOptions[$index] = $template['label'] ?? "Template " . ($index + 1);
            }

            $recommendationSchema[] = Forms\Components\Select::make('recommendation_template_select')
                ->label(Translation::getTranslation('railsky.labels.insert_template', 'Textbaustein einfügen'))
                ->options($templateOptions)
                ->placeholder(Translation::getTranslation('railsky.placeholders.select_template', 'Textbaustein auswählen...'))
                ->reactive()
                ->afterStateUpdated(function ($state, callable $set, callable $get) use ($recommendationTemplates) {
                    if ($state !== null && isset($recommendationTemplates[$state])) {
                        $currentText = $get('recommendations') ?? '';
                        $templateText = $recommendationTemplates[$state]['text'] ?? '';

                        // Append template text with separator if there's existing content
                        $newText = $currentText
                            ? $currentText . "\n\n" . $templateText
                            : $templateText;

                        $set('recommendations', $newText);
                        $set('recommendation_template_select', null); // Reset selection
                    }
                });
        }

        $recommendationSchema[] = Forms\Components\Textarea::make('recommendations')
            ->label(Translation::getTranslation('railsky.labels.recommendations', 'Empfehlungen'))
            ->rows(3);

        $formFields[] = Section::make(Translation::getTranslation('railsky.sections.observations_recommendations', 'Beobachtungen & Empfehlungen'))
            ->schema(array_merge(
                $observationSchema,
                $recommendationSchema,
                [
                    Forms\Components\Textarea::make('notes')
                        ->label(Translation::getTranslation('railsky.labels.notes', 'Notizen'))
                        ->rows(3)
                        ->columnSpanFull(),
                ]
            ))
            ->columns(2)
            ->collapsible()
            ->visible(fn ($get) => $get('status') !== 'cancelled');

        return $formFields;
    }

    /**
     * Execute the event action
     */
    protected static function executeEvent(array $data, EmployeeMonitoringEventExecution $record): void
    {
        // Process criteria results
        $criteriaData = $data['criteria'] ?? [];
        $totalScore = 0;
        $totalMaxScore = 0;
        $overallScore = null;

        // Delete existing criteria results for this execution
        \App\Models\MonitoringEventCriteriaResult::where('employee_monitoring_event_execution_id', $record->id)->delete();

        // Save new criteria results
        if (!empty($criteriaData) && $data['status'] !== 'cancelled') {
            foreach ($criteriaData as $criterionData) {
                $type = $criterionData['type'] ?? 'score';
                $resultData = [
                    'tenant_id' => auth()->user()->tenant_id,
                    'employee_monitoring_event_execution_id' => $record->id,
                    'criteria_name' => $criterionData['name'] ?? '',
                    'criteria_code' => $criterionData['code'] ?? '',
                    'criteria_type' => $type,
                ];

                // Store value based on type
                switch ($type) {
                    case 'score':
                        if (isset($criterionData['score'])) {
                            $score = floatval($criterionData['score']);
                            $maxScore = floatval($criterionData['max_score'] ?? 10);
                            $resultData['score'] = $score;
                            $resultData['max_score'] = $maxScore;

                            $totalScore += $score;
                            $totalMaxScore += $maxScore;
                        }
                        break;

                    case 'timestamp':
                        $resultData['timestamp_value'] = $criterionData['timestamp_value'] ?? null;
                        break;

                    case 'checkbox':
                        $resultData['boolean_value'] = $criterionData['boolean_value'] ?? false;
                        break;

                    case 'checkbox_group':
                        $resultData['additional_data'] = [
                            'selected_options' => $criterionData['checkbox_group_value'] ?? []
                        ];
                        break;

                    case 'likert':
                    case 'select':
                    case 'radio_group':
                    case 'text':
                        $resultData['text_value'] = $criterionData['text_value'] ?? null;
                        break;

                    case 'select_with_note':
                        $resultData['additional_data'] = [
                            'selected_options' => $criterionData['checkbox_group_value'] ?? []
                        ];
                        $resultData['note_value'] = $criterionData['note_value'] ?? null;
                        break;

                    case 'signature':
                        // Convert base64 signature to image and store
                        if (isset($criterionData['signature_data']) && !empty($criterionData['signature_data'])) {
                            $signatureData = $criterionData['signature_data'];

                            // Extract base64 data
                            if (preg_match('/^data:image\/(\w+);base64,/', $signatureData, $matches)) {
                                $imageType = $matches[1];
                                $signatureData = substr($signatureData, strpos($signatureData, ',') + 1);
                                $signatureData = base64_decode($signatureData);

                                // Generate unique filename
                                $filename = 'monitoring-signatures/' . uniqid('signature_', true) . '.' . $imageType;

                                // Store the file
                                Storage::disk('local')->put($filename, $signatureData);

                                $resultData['text_value'] = $filename;
                            }
                        }
                        break;
                }

                \App\Models\MonitoringEventCriteriaResult::create($resultData);
            }

            // Calculate overall score as percentage (only from score-type criteria)
            if ($totalMaxScore > 0) {
                $overallScore = ($totalScore / $totalMaxScore) * 100;
            }
        }

        // Update execution record
        $updateData = [
            'executor_employee_id' => $data['executor_employee_id'],
            'location' => $data['location'],
            'executed_at' => $data['executed_at'],
            'status' => $data['status'],
            'observations' => $data['observations'] ?? null,
            'recommendations' => $data['recommendations'] ?? null,
            'notes' => ($record->notes ?? '') . ($data['status'] === 'cancelled' ? "\n\n--- Storniert ---\nGrund: " . $data['cancellation_reason'] : ''),
            'overall_score' => $overallScore,
        ];

        // Set completed_at if status is completed
        if ($data['status'] === 'completed') {
            $updateData['completed_at'] = now();
        }

        $record->update($updateData);
    }

    /**
     * Get Likert scale options based on scale type
     */
    protected static function getLikertOptions(string $scaleType): array
    {
        $options = [
            '5' => [
                '1' => Translation::getTranslation('railsky.likert.strongly_disagree', 'Stimme überhaupt nicht zu'),
                '2' => Translation::getTranslation('railsky.likert.disagree', 'Stimme nicht zu'),
                '3' => Translation::getTranslation('railsky.likert.neutral', 'Neutral'),
                '4' => Translation::getTranslation('railsky.likert.agree', 'Stimme zu'),
                '5' => Translation::getTranslation('railsky.likert.strongly_agree', 'Stimme voll zu'),
            ],
            '7' => [
                '1' => Translation::getTranslation('railsky.likert.strongly_disagree', 'Stimme überhaupt nicht zu'),
                '2' => Translation::getTranslation('railsky.likert.disagree', 'Stimme nicht zu'),
                '3' => Translation::getTranslation('railsky.likert.somewhat_disagree', 'Stimme eher nicht zu'),
                '4' => Translation::getTranslation('railsky.likert.neutral', 'Neutral'),
                '5' => Translation::getTranslation('railsky.likert.somewhat_agree', 'Stimme eher zu'),
                '6' => Translation::getTranslation('railsky.likert.agree', 'Stimme zu'),
                '7' => Translation::getTranslation('railsky.likert.strongly_agree', 'Stimme voll zu'),
            ],
            'satisfaction_5' => [
                '1' => Translation::getTranslation('railsky.likert.very_unsatisfied', 'Sehr unzufrieden'),
                '2' => Translation::getTranslation('railsky.likert.unsatisfied', 'Unzufrieden'),
                '3' => Translation::getTranslation('railsky.likert.neutral', 'Neutral'),
                '4' => Translation::getTranslation('railsky.likert.satisfied', 'Zufrieden'),
                '5' => Translation::getTranslation('railsky.likert.very_satisfied', 'Sehr zufrieden'),
            ],
            'frequency_5' => [
                '1' => Translation::getTranslation('railsky.likert.never', 'Nie'),
                '2' => Translation::getTranslation('railsky.likert.rarely', 'Selten'),
                '3' => Translation::getTranslation('railsky.likert.sometimes', 'Manchmal'),
                '4' => Translation::getTranslation('railsky.likert.often', 'Oft'),
                '5' => Translation::getTranslation('railsky.likert.always', 'Immer'),
            ],
            'quality_5' => [
                '1' => Translation::getTranslation('railsky.likert.very_poor', 'Sehr schlecht'),
                '2' => Translation::getTranslation('railsky.likert.poor', 'Schlecht'),
                '3' => Translation::getTranslation('railsky.likert.fair', 'Ausreichend'),
                '4' => Translation::getTranslation('railsky.likert.good', 'Gut'),
                '5' => Translation::getTranslation('railsky.likert.excellent', 'Ausgezeichnet'),
            ],
        ];

        return $options[$scaleType] ?? $options['5'];
    }
}
