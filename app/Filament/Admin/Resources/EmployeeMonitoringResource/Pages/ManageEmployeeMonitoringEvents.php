<?php

namespace App\Filament\Admin\Resources\EmployeeMonitoringResource\Pages;

use App\Filament\Admin\Resources\EmployeeMonitoringResource;
use App\Models\Employee;
use App\Models\MonitoringEvent;
use App\Models\MonitoringEventCriteriaResult;
use App\Models\Translation;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Tables;
use Filament\Tables\Table;

class ManageEmployeeMonitoringEvents extends ManageRelatedRecords
{
    protected static string $resource = EmployeeMonitoringResource::class;

    protected static string $relationship = 'eventExecutions';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    public function getTitle(): string
    {
        return "Manage Events for {$this->getOwnerRecord()->employee->first_name} {$this->getOwnerRecord()->employee->last_name}";
    }

    public static function getNavigationLabel(): string
    {
        return 'Events';
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Due Date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('window_start_date')
                    ->label('Window Start')
                    ->date()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('window_end_date')
                    ->label('Window End')
                    ->date()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('event_type')
                    ->label('Event Type')
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Event Name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'allocated' => 'info',
                        'scheduled' => 'gray',
                        'in_progress' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        'overdue' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('planned_date')
                    ->label('Planned Date')
                    ->date()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('score')
                    ->label('Score')
                    ->numeric(decimalPlaces: 1)
                    ->placeholder('-'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'allocated' => 'Allocated',
                        'scheduled' => 'Scheduled',
                        'in_progress' => 'In Progress',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                        'overdue' => 'Overdue',
                    ]),
                Tables\Filters\SelectFilter::make('event_type')
                    ->label('Event Type'),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->label('Add Event')
                    ->form([
                        Forms\Components\Select::make('monitoring_event_id')
                            ->label('Event Template')
                            ->options(function () {
                                return MonitoringEvent::where('monitoring_cycle_id', $this->getOwnerRecord()->monitoring_cycle_id)
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state) {
                                    $event = MonitoringEvent::find($state);
                                    if ($event) {
                                        $set('event_type', $event->eventType->name ?? '');
                                        $set('name', $event->name);

                                        // Calculate planned date
                                        $ownerRecord = $this->getOwnerRecord();
                                        $startDate = \Carbon\Carbon::parse($ownerRecord->start_date);
                                        $endDate = \Carbon\Carbon::parse($ownerRecord->end_date);
                                        $plannedDate = $event->calculateDueDate($startDate, $endDate);

                                        if ($plannedDate) {
                                            $set('due_date', $plannedDate->format('Y-m-d'));
                                        }
                                    }
                                }
                            }),
                        Forms\Components\TextInput::make('event_type')
                            ->label('Event Type')
                            ->disabled(),
                        Forms\Components\TextInput::make('name')
                            ->label('Event Name')
                            ->required(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Due Date')
                            ->required(),
                        Forms\Components\DatePicker::make('window_start_date')
                            ->label('Window Start Date'),
                        Forms\Components\DatePicker::make('window_end_date')
                            ->label('Window End Date'),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'allocated' => 'Allocated',
                                'scheduled' => 'Scheduled',
                                'in_progress' => 'In Progress',
                                'completed' => 'Completed',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('allocated'),
                        Forms\Components\Textarea::make('notes')
                            ->label('Notes')
                            ->rows(3),
                    ])
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['employee_monitoring_id'] = $this->getOwnerRecord()->id;

                        return $data;
                    }),
            ])
            ->actions([
                Actions\Action::make('schedule')
                    ->label('Schedule Event')
                    ->icon('heroicon-o-calendar')
                    ->color('info')
                    ->form([
                        Forms\Components\DateTimePicker::make('planned_date')
                            ->label('Planned Date')
                            ->required()
                            ->default(now())
                            ->helperText('Setting a planned date will change the status to "Scheduled"'),
                    ])
                    ->action(function (array $data, $record) {
                        $record->update([
                            'planned_date' => $data['planned_date'],
                            'status' => 'scheduled',
                        ]);
                    })
                    ->visible(fn ($record) => $record->status === 'allocated'),
                Actions\EditAction::make()
                    ->form([
                        Forms\Components\TextInput::make('name')
                            ->label('Event Name')
                            ->required(),
                        Forms\Components\TextInput::make('event_type')
                            ->label('Event Type')
                            ->required(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Due Date')
                            ->required(),
                        Forms\Components\DatePicker::make('window_start_date')
                            ->label('Window Start Date'),
                        Forms\Components\DatePicker::make('window_end_date')
                            ->label('Window End Date'),
                        Forms\Components\DateTimePicker::make('planned_date')
                            ->label('Planned Date')
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                // Automatically change status from 'allocated' to 'scheduled' when planned_date is set
                                if ($state && $get('status') === 'allocated') {
                                    $set('status', 'scheduled');
                                }
                            }),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'allocated' => 'Allocated',
                                'scheduled' => 'Scheduled',
                                'in_progress' => 'In Progress',
                                'completed' => 'Completed',
                                'cancelled' => 'Cancelled',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('score')
                            ->label('Score')
                            ->numeric()
                            ->step(0.1)
                            ->visible(fn ($get) => $get('status') === 'completed'),
                        Forms\Components\Textarea::make('observations')
                            ->label('Observations')
                            ->rows(4)
                            ->visible(fn ($get) => in_array($get('status'), ['completed', 'in_progress'])),
                        Forms\Components\Textarea::make('recommendations')
                            ->label('Recommendations')
                            ->rows(3)
                            ->visible(fn ($get) => $get('status') === 'completed'),
                        Forms\Components\Textarea::make('notes')
                            ->label('Notes')
                            ->rows(3),
                    ]),
                Actions\Action::make('execute')
                    ->label(Translation::getTranslation('railsky.actions.execute_event', 'Event ausführen'))
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->form(function ($record) {
                        $monitoringEvent = $record->monitoringEvent;
                        $evaluationCriteria = $monitoringEvent->evaluation_criteria ?? [];

                        // Sort criteria by order field
                        if (! empty($evaluationCriteria)) {
                            usort($evaluationCriteria, function ($a, $b) {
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
                                        ->options(Employee::where('status', 'active')->get()->pluck('full_name', 'id'))
                                        ->searchable()
                                        ->required(),
                                    Forms\Components\TextInput::make('location')
                                        ->label(Translation::getTranslation('railsky.labels.location', 'Ort'))
                                        ->required(),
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
                        if (! empty($evaluationCriteria)) {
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
                                            ->helperText(Translation::getTranslation('railsky.help.max_score', 'Max').': '.($criterion['max_score'] ?? 10));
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
                        if (! empty($observationTemplates)) {
                            $templateOptions = [];
                            foreach ($observationTemplates as $index => $template) {
                                $templateOptions[$index] = $template['label'] ?? 'Template '.($index + 1);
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
                                            ? $currentText."\n\n".$templateText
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
                        if (! empty($recommendationTemplates)) {
                            $templateOptions = [];
                            foreach ($recommendationTemplates as $index => $template) {
                                $templateOptions[$index] = $template['label'] ?? 'Template '.($index + 1);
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
                                            ? $currentText."\n\n".$templateText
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
                    })
                    ->action(function (array $data, $record) {
                        // Process criteria results
                        $criteriaData = $data['criteria'] ?? [];
                        $totalScore = 0;
                        $totalMaxScore = 0;
                        $overallScore = null;

                        // Delete existing criteria results for this execution
                        MonitoringEventCriteriaResult::where('employee_monitoring_event_execution_id', $record->id)->delete();

                        // Save new criteria results
                        if (! empty($criteriaData) && $data['status'] !== 'cancelled') {
                            foreach ($criteriaData as $criterionData) {
                                $type = $criterionData['type'] ?? 'score';
                                $resultData = [
                                    'tenant_id' => current_tenant_id(),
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
                                            'selected_options' => $criterionData['checkbox_group_value'] ?? [],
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
                                            'selected_options' => $criterionData['checkbox_group_value'] ?? [],
                                        ];
                                        $resultData['note_value'] = $criterionData['note_value'] ?? null;
                                        break;
                                }

                                MonitoringEventCriteriaResult::create($resultData);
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
                            'notes' => ($record->notes ?? '').($data['status'] === 'cancelled' ? "\n\n--- Storniert ---\nGrund: ".$data['cancellation_reason'] : ''),
                            'overall_score' => $overallScore,
                        ];

                        // Set completed_at if status is completed
                        if ($data['status'] === 'completed') {
                            $updateData['completed_at'] = now();
                        }

                        $record->update($updateData);
                    })
                    ->visible(fn ($record) => in_array($record->status, ['allocated', 'scheduled', 'in_progress']))
                    ->modalWidth('7xl'),
                Actions\Action::make('substitute')
                    ->label('Substitute Event')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->form([
                        Forms\Components\Select::make('new_monitoring_event_id')
                            ->label('New Event Template')
                            ->options(function () {
                                return MonitoringEvent::where('monitoring_cycle_id', $this->getOwnerRecord()->monitoring_cycle_id)
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->required(),
                        Forms\Components\Textarea::make('substitution_reason')
                            ->label('Reason for Substitution')
                            ->required()
                            ->placeholder('e.g., Employee acquired new competency B'),
                    ])
                    ->action(function (array $data, $record) {
                        $newEvent = MonitoringEvent::find($data['new_monitoring_event_id']);

                        // Update the event execution
                        $record->update([
                            'monitoring_event_id' => $newEvent->id,
                            'event_type' => $newEvent->eventType->name ?? '',
                            'name' => $newEvent->name,
                            'notes' => ($record->notes ?? '')."\n\n--- Event Substituted ---\n".
                                      'Reason: '.$data['substitution_reason']."\n".
                                      'Date: '.now()->format('Y-m-d H:i:s'),
                        ]);
                    })
                    ->visible(fn ($record) => ! in_array($record->status, ['completed', 'in_progress'])),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('view_timeline')
                ->label('Timeline anzeigen')
                ->icon('heroicon-o-chart-bar')
                ->color('info')
                ->url(fn (): string => static::getResource()::getUrl('timeline', ['record' => $this->getOwnerRecord()->id])),
            Actions\Action::make('back')
                ->label('Back to Monitoring')
                ->url(fn (): string => static::getResource()::getUrl('view', ['record' => $this->getOwnerRecord()->id])),
        ];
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
