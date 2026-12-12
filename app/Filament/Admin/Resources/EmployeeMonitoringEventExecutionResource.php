<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeMonitoringEventExecutionResource\Pages;
use App\Filament\Concerns\HasActiveDivisionScope;
use App\Filament\Concerns\HasModuleAccess;
use App\Forms\Components\SignaturePad;
use App\Models\DeploymentLocation;
use App\Models\Employee;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\MonitoringEventCriteriaResult;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class EmployeeMonitoringEventExecutionResource extends Resource
{
    use HasActiveDivisionScope, HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = EmployeeMonitoringEventExecution::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?int $navigationSort = 8;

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
        return __('railsky.resources.monitoring_event_execution');
    }

    public static function getPluralModelLabel(): string
    {
        return __('railsky.resources.monitoring_event_executions');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => static::scopeToActiveDivision($query))
            ->columns([
                Tables\Columns\IconColumn::make('executed_at')
                    ->label(t('railsky.fields.status'))
                    ->icon(fn (EmployeeMonitoringEventExecution $record): string => $record->executed_at ? 'heroicon-o-check-circle' : 'heroicon-o-clock'
                    )
                    ->color(fn (EmployeeMonitoringEventExecution $record): string => $record->executed_at ? 'success' : 'gray'
                    )
                    ->tooltip(fn (EmployeeMonitoringEventExecution $record): string => $record->executed_at ? __('railsky.labels.executed') : __('railsky.status.pending')
                    )
                    ->alignCenter()
                    ->width('50px'),
                Tables\Columns\TextColumn::make('employeeMonitoring.employee.last_name')
                    ->label(t('railsky.fields.name'))
                    ->sortable()
                    ->searchable()
                    ->limit(15),
                Tables\Columns\TextColumn::make('employeeMonitoring.employee.first_name')
                    ->label(t('railsky.labels.first_name'))
                    ->sortable()
                    ->searchable()
                    ->limit(15),
                Tables\Columns\TextColumn::make('employeeMonitoring.employee.deploymentLocation.name')
                    ->label(t('railsky.labels.deployment_location_short'))
                    ->sortable()
                    ->searchable()
                    ->limit(15)
                    ->tooltip(fn ($record) => $record->employeeMonitoring->employee->deploymentLocation->name ?? ''),
                Tables\Columns\TextColumn::make('name')
                    ->label(t('railsky.labels.event'))
                    ->sortable()
                    ->searchable()
                    ->limit(20)
                    ->wrap(),
                Tables\Columns\TextColumn::make('window_start_date')
                    ->label(t('railsky.labels.from_short'))
                    ->date('d.m.Y')
                    ->sortable()
                    ->width('85px'),
                Tables\Columns\TextColumn::make('window_end_date')
                    ->label(t('railsky.labels.until_short'))
                    ->date('d.m.Y')
                    ->sortable()
                    ->color(fn (EmployeeMonitoringEventExecution $record): string => self::getWindowEndColor($record)
                    )
                    ->extraAttributes(fn (EmployeeMonitoringEventExecution $record): array => [
                        'style' => self::getWindowEndStyle($record),
                    ])
                    ->width('85px'),
                Tables\Columns\TextColumn::make('executed_at')
                    ->label(t('railsky.labels.executed_short'))
                    ->date('d.m.Y')
                    ->sortable()
                    ->placeholder('-')
                    ->width('85px'),
                Tables\Columns\TextColumn::make('planned_date')
                    ->label(t('railsky.labels.planned'))
                    ->date('d.m.Y')
                    ->sortable()
                    ->placeholder('-')
                    ->action(
                        Actions\Action::make('edit_planned_date')
                            ->visible(fn (EmployeeMonitoringEventExecution $record): bool => ! $record->executed_at)
                            ->form([
                                Forms\Components\DatePicker::make('planned_date')
                                    ->label(t('railsky.fields.planned_date'))
                                    ->minDate(now()->toDateString())
                                    ->native(false)
                                    ->displayFormat('d.m.Y'),
                            ])
                            ->action(function (EmployeeMonitoringEventExecution $record, array $data): void {
                                $record->update(['planned_date' => $data['planned_date']]);
                            })
                            ->modalHeading(t('railsky.actions.set_planned_date'))
                            ->modalSubmitActionLabel(__('railsky.actions.save'))
                    )
                    ->tooltip(fn (EmployeeMonitoringEventExecution $record): string => ! $record->executed_at
                            ? __('railsky.tooltips.click_to_edit')
                            : ''
                    )
                    ->width('90px'),
                Tables\Columns\TextColumn::make('executor.full_name')
                    ->label(t('railsky.labels.assigned'))
                    ->sortable()
                    ->searchable(['first_name', 'last_name'])
                    ->placeholder('-')
                    ->action(
                        Actions\Action::make('assign_to_user')
                            ->visible(fn (EmployeeMonitoringEventExecution $record): bool => ! $record->executed_at)
                            ->form([
                                Forms\Components\Select::make('executor_employee_id')
                                    ->label(t('railsky.fields.assigned_to'))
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
                            ->modalHeading(t('railsky.actions.assign_event'))
                            ->modalSubmitActionLabel(__('railsky.actions.save'))
                    )
                    ->tooltip(fn (EmployeeMonitoringEventExecution $record): string => ! $record->executed_at
                            ? __('railsky.tooltips.click_to_assign')
                            : ''
                    )
                    ->limit(15),
                // Toggleable columns - hidden by default
                Tables\Columns\TextColumn::make('employeeMonitoring.monitoringCycle.name')
                    ->label(t('railsky.labels.cycle'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('employeeMonitoring.end_date')
                    ->label(t('railsky.labels.cycle_end'))
                    ->date('d.m.Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->striped()
            ->defaultSort('window_end_date', 'asc')
            ->filters([
                Tables\Filters\TernaryFilter::make('executed')
                    ->label(t('railsky.filters.execution_status'))
                    ->placeholder(__('railsky.filters.all_events'))
                    ->trueLabel(__('railsky.filters.executed_events'))
                    ->falseLabel(__('railsky.filters.pending_events'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('executed_at'),
                        false: fn (Builder $query) => $query->whereNull('executed_at'),
                        blank: fn (Builder $query) => $query,
                    )
                    ->default(false),

                Tables\Filters\Filter::make('unplanned')
                    ->label(t('railsky.filters.unplanned_events'))
                    ->query(fn (Builder $query): Builder => $query->whereNull('planned_date')),

                Tables\Filters\SelectFilter::make('deployment_location_id')
                    ->label(t('railsky.filters.workplace'))
                    ->query(function ($query, $data) {
                        if ($data['value']) {
                            return $query->whereHas('employeeMonitoring.employee', function ($q) use ($data) {
                                $q->where('deployment_location_id', $data['value']);
                            });
                        }

                        return $query;
                    })
                    ->options(DeploymentLocation::pluck('name', 'id'))
                    ->searchable(),

                Tables\Filters\Filter::make('my_planned_events')
                    ->label(t('railsky.filters.my_planned_events'))
                    ->query(fn (Builder $query): Builder => $query
                        ->where('executor_employee_id', auth()->id())
                        ->whereNotNull('planned_date')
                    ),
            ])
            ->recordActions([
                Actions\Action::make('execute_event')
                    ->label(t('railsky.actions.execute'))
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->visible(fn (EmployeeMonitoringEventExecution $record): bool => ! $record->executed_at)
                    ->modalHeading(t('railsky.actions.execute_event'))
                    ->form(fn (EmployeeMonitoringEventExecution $record) => self::getExecuteEventFormSchema($record))
                    ->action(fn (array $data, EmployeeMonitoringEventExecution $record) => self::executeEvent($data, $record))
                    ->modalWidth('7xl')
                    ->modalSubmitActionLabel(__('railsky.actions.save')),
                Actions\ViewAction::make()
                    ->label(t('railsky.actions.view')),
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
        if (! empty($evaluationCriteria)) {
            usort($evaluationCriteria, function ($a, $b) {
                $orderA = $a['order'] ?? 999;
                $orderB = $b['order'] ?? 999;

                return $orderA <=> $orderB;
            });
        }

        $formFields = [
            Section::make(__('railsky.sections.execution_details'))
                ->schema([
                    Forms\Components\Select::make('executor_employee_id')
                        ->label(t('railsky.labels.executor'))
                        ->options(Employee::where('status', 'active')->get()->pluck('full_name', 'id'))
                        ->searchable()
                        ->required()
                        ->default(function () {
                            $user = auth()->user();
                            if ($user) {
                                $employee = Employee::where('user_id', $user->id)->first();

                                return $employee ? $employee->id : null;
                            }

                            return null;
                        }),
                    Forms\Components\TextInput::make('location')
                        ->label(t('railsky.labels.location')),
                    Forms\Components\DateTimePicker::make('executed_at')
                        ->label(t('railsky.labels.executed_at'))
                        ->default(now())
                        ->required(),
                    Forms\Components\Select::make('status')
                        ->label(t('railsky.labels.status'))
                        ->options([
                            'in_progress' => __('railsky.status.in_progress'),
                            'completed' => __('railsky.status.completed'),
                            'cancelled' => __('railsky.status.cancelled'),
                        ])
                        ->default('completed')
                        ->required()
                        ->reactive(),
                    Forms\Components\Textarea::make('cancellation_reason')
                        ->label(t('railsky.labels.cancellation_reason'))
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
                    ->label(t('railsky.labels.criterion'))
                    ->content($criterion['name'] ?? '');

                // Build field based on type
                $isRequired = $criterion['required'] ?? true;

                switch ($type) {
                    case 'score':
                        $fieldSchema[] = Forms\Components\TextInput::make("criteria.{$index}.score")
                            ->label(t('railsky.labels.score'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue($criterion['max_score'] ?? 10)
                            ->default(0)
                            ->required($isRequired)
                            ->helperText(t('railsky.help.max_score').': '.($criterion['max_score'] ?? 10));
                        break;

                    case 'likert':
                        $likertScale = $criterion['likert_scale'] ?? '5';
                        $likertOptions = self::getLikertOptions($likertScale);
                        $fieldSchema[] = Forms\Components\Radio::make("criteria.{$index}.text_value")
                            ->label(t('railsky.labels.rating'))
                            ->options($likertOptions)
                            ->required($isRequired)
                            ->inline(count($likertOptions) <= 5);
                        break;

                    case 'timestamp':
                        $fieldSchema[] = Forms\Components\DateTimePicker::make("criteria.{$index}.timestamp_value")
                            ->label(t('railsky.labels.timestamp'))
                            ->default(now())
                            ->required($isRequired);
                        break;

                    case 'checkbox':
                        $fieldSchema[] = Forms\Components\Checkbox::make("criteria.{$index}.boolean_value")
                            ->label(t('railsky.labels.value'))
                            ->required($isRequired);
                        break;

                    case 'checkbox_group':
                        $options = $criterion['options'] ?? [];
                        $fieldSchema[] = Forms\Components\CheckboxList::make("criteria.{$index}.checkbox_group_value")
                            ->label(t('railsky.labels.options'))
                            ->options(array_combine($options, $options))
                            ->required($isRequired);
                        break;

                    case 'select':
                        $options = $criterion['options'] ?? [];
                        $fieldSchema[] = Forms\Components\Select::make("criteria.{$index}.text_value")
                            ->label(t('railsky.labels.selection'))
                            ->options(array_combine($options, $options))
                            ->required($isRequired);
                        break;

                    case 'radio_group':
                        $options = $criterion['options'] ?? [];
                        $fieldSchema[] = Forms\Components\Radio::make("criteria.{$index}.text_value")
                            ->label(t('railsky.labels.selection'))
                            ->options(array_combine($options, $options))
                            ->required($isRequired);
                        break;

                    case 'text':
                        $fieldSchema[] = Forms\Components\Textarea::make("criteria.{$index}.text_value")
                            ->label(t('railsky.labels.text'))
                            ->rows(2)
                            ->required($isRequired);
                        break;

                    case 'select_with_note':
                        $options = $criterion['options'] ?? [];
                        $fieldSchema[] = Forms\Components\CheckboxList::make("criteria.{$index}.checkbox_group_value")
                            ->label(t('railsky.labels.selection'))
                            ->options(array_combine($options, $options))
                            ->required($isRequired);
                        $fieldSchema[] = Forms\Components\Textarea::make("criteria.{$index}.note_value")
                            ->label(t('railsky.labels.note'))
                            ->rows(1);
                        break;

                    case 'signature':
                        $fieldSchema[] = SignaturePad::make("criteria.{$index}.signature_data")
                            ->label(t('railsky.labels.signature'))
                            ->helperText(t('railsky.help.signature_pad'))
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

            $formFields[] = Section::make(__('railsky.sections.evaluation_criteria'))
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
                ->label(t('railsky.labels.insert_template'))
                ->options($templateOptions)
                ->placeholder(__('railsky.placeholders.select_template'))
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
            ->label(t('railsky.labels.observations'))
            ->rows(4);

        // Recommendation templates
        $recommendationTemplates = $monitoringEvent->recommendation_templates ?? [];
        if (! empty($recommendationTemplates)) {
            $templateOptions = [];
            foreach ($recommendationTemplates as $index => $template) {
                $templateOptions[$index] = $template['label'] ?? 'Template '.($index + 1);
            }

            $recommendationSchema[] = Forms\Components\Select::make('recommendation_template_select')
                ->label(t('railsky.labels.insert_template'))
                ->options($templateOptions)
                ->placeholder(__('railsky.placeholders.select_template'))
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
            ->label(t('railsky.labels.recommendations'))
            ->rows(3);

        $formFields[] = Section::make(__('railsky.sections.observations_recommendations'))
            ->schema(array_merge(
                $observationSchema,
                $recommendationSchema,
                [
                    Forms\Components\Textarea::make('notes')
                        ->label(t('railsky.labels.notes'))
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
        MonitoringEventCriteriaResult::where('employee_monitoring_event_execution_id', $record->id)->delete();

        // Save new criteria results
        if (! empty($criteriaData) && $data['status'] !== 'cancelled') {
            foreach ($criteriaData as $criterionData) {
                $type = $criterionData['type'] ?? 'score';
                $resultData = [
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

                    case 'signature':
                        // Convert base64 signature to image and store
                        if (isset($criterionData['signature_data']) && ! empty($criterionData['signature_data'])) {
                            $signatureData = $criterionData['signature_data'];

                            // Extract base64 data
                            if (preg_match('/^data:image\/(\w+);base64,/', $signatureData, $matches)) {
                                $imageType = $matches[1];
                                $signatureData = substr($signatureData, strpos($signatureData, ',') + 1);
                                $signatureData = base64_decode($signatureData);

                                // Generate unique filename
                                $filename = 'monitoring-signatures/'.uniqid('signature_', true).'.'.$imageType;

                                // Store the file
                                Storage::disk('local')->put($filename, $signatureData);

                                $resultData['text_value'] = $filename;
                            }
                        }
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
    }

    /**
     * Get Likert scale options based on scale type
     */
    protected static function getLikertOptions(string $scaleType): array
    {
        $options = [
            '5' => [
                '1' => __('railsky.likert.strongly_disagree'),
                '2' => __('railsky.likert.disagree'),
                '3' => __('railsky.likert.neutral'),
                '4' => __('railsky.likert.agree'),
                '5' => __('railsky.likert.strongly_agree'),
            ],
            '7' => [
                '1' => __('railsky.likert.strongly_disagree'),
                '2' => __('railsky.likert.disagree'),
                '3' => __('railsky.likert.somewhat_disagree'),
                '4' => __('railsky.likert.neutral'),
                '5' => __('railsky.likert.somewhat_agree'),
                '6' => __('railsky.likert.agree'),
                '7' => __('railsky.likert.strongly_agree'),
            ],
            'satisfaction_5' => [
                '1' => __('railsky.likert.very_unsatisfied'),
                '2' => __('railsky.likert.unsatisfied'),
                '3' => __('railsky.likert.neutral'),
                '4' => __('railsky.likert.satisfied'),
                '5' => __('railsky.likert.very_satisfied'),
            ],
            'frequency_5' => [
                '1' => __('railsky.likert.never'),
                '2' => __('railsky.likert.rarely'),
                '3' => __('railsky.likert.sometimes'),
                '4' => __('railsky.likert.often'),
                '5' => __('railsky.likert.always'),
            ],
            'quality_5' => [
                '1' => __('railsky.likert.very_poor'),
                '2' => __('railsky.likert.poor'),
                '3' => __('railsky.likert.fair'),
                '4' => __('railsky.likert.good'),
                '5' => __('railsky.likert.excellent'),
            ],
        ];

        return $options[$scaleType] ?? $options['5'];
    }
}
