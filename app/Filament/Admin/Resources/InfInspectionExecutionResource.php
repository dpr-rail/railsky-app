<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfInspectionExecutionResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfDefect;
use App\Models\InfDefectSeverityType;
use App\Models\InfInspectionChecklistItem;
use App\Models\InfInspectionChecklistResult;
use App\Models\InfInspectionCriteriaResult;
use App\Models\InfInspectionExecution;
use App\Models\Translation;
use App\Models\User;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class InfInspectionExecutionResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $model = InfInspectionExecution::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_inspection_management';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?int $navigationSort = 11;

    public static function getNavigationLabel(): string
    {
        return __('railsky.inspection.resources.execution.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.inspection.resources.execution.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.inspection.resources.execution.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.infrastructure.navigation.inspection_management');
    }

    /**
     * Filter executions by elements of the active line.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['element.line', 'element.elementType', 'inspectionEvent', 'executor'])->withCount('defects');

        $lineAccessService = app(InfLineAccessService::class);
        $activeLine = $lineAccessService->getActiveLine();

        if ($activeLine) {
            $query->whereHas('element', fn ($q) => $q->where('line_id', $activeLine->id));
        } else {
            $accessibleLineIds = $lineAccessService->getAccessibleLines()->pluck('id');
            $query->whereHas('element', fn ($q) => $q->whereIn('line_id', $accessibleLineIds));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('element.display_name')
                    ->label(__('railsky.infrastructure.labels.element'))
                    ->searchable(['inf_elements.code', 'inf_elements.name'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('element.elementType.name')
                    ->label(__('railsky.infrastructure.labels.element_type'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('inspectionEvent.name')
                    ->label(__('railsky.inspection.resources.event.label'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('window_start_date')
                    ->label(__('railsky.inspection.labels.window_start_date'))
                    ->date('d.m.Y')
                    ->sortable()
                    ->color(fn ($record) => match (true) {
                        $record->status === InfInspectionExecution::STATUS_COMPLETED => 'success',
                        $record->is_in_window => 'primary',
                        $record->window_start_date && $record->window_start_date->isFuture() => 'gray',
                        default => null,
                    })
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('window_end_date')
                    ->label(__('railsky.inspection.labels.window_end_date'))
                    ->date('d.m.Y')
                    ->sortable()
                    ->color(fn ($record) => static::getWindowEndColor($record))
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('railsky.fields.status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        InfInspectionExecution::STATUS_SCHEDULED => 'gray',
                        InfInspectionExecution::STATUS_IN_PROGRESS => 'warning',
                        InfInspectionExecution::STATUS_COMPLETED => 'success',
                        InfInspectionExecution::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => __("railsky.inspection.options.status.{$state}")),
                Tables\Columns\TextColumn::make('result')
                    ->label(__('railsky.inspection.labels.result'))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        InfInspectionExecution::RESULT_PASSED => 'success',
                        InfInspectionExecution::RESULT_FAILED => 'danger',
                        InfInspectionExecution::RESULT_CONDITIONAL => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => $state ? __("railsky.inspection.options.result.{$state}") : '—'),
                Tables\Columns\TextColumn::make('executor.name')
                    ->label(__('railsky.inspection.labels.executor'))
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('executed_at')
                    ->label(__('railsky.inspection.labels.executed_at'))
                    ->dateTime('d.m.Y')
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('overall_score')
                    ->label(__('railsky.inspection.labels.overall_score'))
                    ->suffix('%')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('defects_count')
                    ->label(__('railsky.inspection.labels.defects_count'))
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success')
                    ->default(0),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('railsky.fields.status'))
                    ->options([
                        InfInspectionExecution::STATUS_SCHEDULED => __('railsky.inspection.options.status.scheduled'),
                        InfInspectionExecution::STATUS_IN_PROGRESS => __('railsky.inspection.options.status.in_progress'),
                        InfInspectionExecution::STATUS_COMPLETED => __('railsky.inspection.options.status.completed'),
                        InfInspectionExecution::STATUS_CANCELLED => __('railsky.inspection.options.status.cancelled'),
                    ]),
                Tables\Filters\Filter::make('overdue')
                    ->label(__('railsky.inspection.labels.overdue'))
                    ->query(fn (Builder $query) => $query->overdue())
                    ->toggle(),
            ])
            ->actions([
                Actions\Action::make('execute')
                    ->label(fn ($record) => $record->status === InfInspectionExecution::STATUS_IN_PROGRESS
                        ? __('railsky.actions.continue')
                        : __('railsky.actions.execute'))
                    ->icon('heroicon-o-play')
                    ->color('primary')
                    ->visible(fn ($record) => ! $record->isCompleted() && ! $record->isCancelled())
                    ->modalWidth('7xl')
                    ->modalHeading(fn ($record) => __('railsky.inspection.resources.execution.label').': '.$record->element->display_name)
                    ->form(fn ($record) => static::buildExecutionForm($record))
                    ->action(fn (array $data, $record) => static::saveExecution($data, $record, true))
                    ->extraModalFooterActions([
                        Actions\Action::make('save_draft')
                            ->label(__('railsky.actions.save_draft'))
                            ->color('gray')
                            ->action(fn (array $data, $record) => static::saveExecution($data, $record, false)),
                    ]),

                Actions\Action::make('schedule')
                    ->label(__('railsky.actions.schedule'))
                    ->icon('heroicon-o-calendar')
                    ->color('gray')
                    ->visible(fn ($record) => $record->isScheduled())
                    ->form([
                        Forms\Components\DatePicker::make('planned_date')
                            ->label(__('railsky.inspection.labels.planned_date'))
                            ->required()
                            ->default(fn ($record) => $record->planned_date),
                    ])
                    ->action(function (array $data, $record) {
                        $record->update(['planned_date' => $data['planned_date']]);
                        Notification::make()->success()->title(__('railsky.messages.saved'))->send();
                    }),

                Actions\Action::make('assign_executor')
                    ->label(__('railsky.inspection.labels.executor'))
                    ->icon('heroicon-o-user')
                    ->color('gray')
                    ->visible(fn ($record) => ! $record->isCompleted())
                    ->form([
                        Forms\Components\Select::make('executor_id')
                            ->label(__('railsky.inspection.labels.executor'))
                            ->options(User::orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->default(fn ($record) => $record->executor_id),
                    ])
                    ->action(function (array $data, $record) {
                        $record->update(['executor_id' => $data['executor_id']]);
                        Notification::make()->success()->title(__('railsky.messages.saved'))->send();
                    }),

                Actions\Action::make('cancel')
                    ->label(__('railsky.actions.cancel'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => ! $record->isCompleted() && ! $record->isCancelled())
                    ->form([
                        Forms\Components\Textarea::make('notes')
                            ->label(__('railsky.labels.cancellation_reason'))
                            ->rows(2),
                    ])
                    ->action(function (array $data, $record) {
                        $record->update([
                            'status' => InfInspectionExecution::STATUS_CANCELLED,
                            'notes' => $data['notes'] ?? $record->notes,
                        ]);
                        Notification::make()->warning()->title(__('railsky.inspection.options.status.cancelled'))->send();
                    }),

                Actions\Action::make('record_defect')
                    ->label(__('railsky.inspection.labels.record_defect'))
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('warning')
                    ->modalWidth('2xl')
                    ->modalHeading(__('railsky.inspection.labels.record_defect'))
                    ->form(fn ($record) => [
                        Forms\Components\TextInput::make('title')
                            ->label(__('railsky.inspection.labels.defect_title'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('severity')
                            ->label(__('railsky.inspection.labels.severity'))
                            ->options(fn () => InfDefectSeverityType::toSelectOptions())
                            ->required()
                            ->default(fn () => InfDefectSeverityType::active()->first()?->code),
                        Forms\Components\Textarea::make('description')
                            ->label(__('railsky.labels.description'))
                            ->rows(3),
                        Forms\Components\DatePicker::make('due_date')
                            ->label(__('railsky.inspection.labels.due_date'))
                            ->minDate(now()),
                        Forms\Components\Select::make('assigned_to_id')
                            ->label(__('railsky.inspection.labels.assigned_to'))
                            ->options(User::orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->placeholder('—'),
                    ])
                    ->action(function (array $data, $record) {
                        $lineId = $record->element?->line_id;
                        if (! $lineId) {
                            Notification::make()->danger()
                                ->title(__('railsky.inspection.messages.defect_no_line'))
                                ->send();

                            return;
                        }
                        InfDefect::create([
                            'inspection_execution_id' => $record->id,
                            'element_id' => $record->element_id,
                            'line_id' => $lineId,
                            'title' => $data['title'],
                            'severity' => $data['severity'],
                            'description' => $data['description'] ?? null,
                            'due_date' => $data['due_date'] ?? null,
                            'assigned_to_id' => $data['assigned_to_id'] ?? null,
                            'reported_by_id' => Auth::id(),
                            'status' => InfDefect::STATUS_OPEN,
                        ]);
                        Notification::make()->success()
                            ->title(__('railsky.inspection.messages.defect_recorded'))
                            ->send();
                    }),

                Actions\Action::make('view_defects')
                    ->label(__('railsky.inspection.labels.view_defects'))
                    ->icon('heroicon-o-list-bullet')
                    ->color('gray')
                    ->visible(fn ($record) => ($record->defects_count ?? 0) > 0)
                    ->url(fn ($record) => InfDefectResource::getUrl('index', [
                        'tableFilters[inspection_execution_id][value]' => $record->id,
                    ])),
            ])
            ->bulkActions([])
            ->defaultSort('planned_date');
    }

    /**
     * Build the execution form with criteria rendering.
     */
    protected static function buildExecutionForm($record): array
    {
        $inspectionEvent = $record->inspectionEvent;
        $evaluationCriteria = $inspectionEvent->evaluation_criteria ?? [];

        // Load existing criteria results
        $existingCriteria = InfInspectionCriteriaResult::where('inspection_execution_id', $record->id)->get();
        $criteriaByCode = $existingCriteria->keyBy('criteria_code');

        // Sort criteria by order
        if (! empty($evaluationCriteria)) {
            usort($evaluationCriteria, fn ($a, $b) => ($a['order'] ?? 999) <=> ($b['order'] ?? 999));
        }

        $currentUser = auth()->user();

        $formFields = [
            Section::make(__('railsky.inspection.sections.execution_details'))
                ->schema([
                    Forms\Components\Select::make('executor_id')
                        ->label(__('railsky.inspection.labels.executor'))
                        ->options(User::orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->default($record->executor_id ?? $currentUser->id),
                    Forms\Components\DateTimePicker::make('executed_at')
                        ->label(__('railsky.inspection.labels.executed_at'))
                        ->default($record->executed_at ?? now()),
                ])->columns(2),
        ];

        // Add evaluation criteria
        if (! empty($evaluationCriteria)) {
            $criteriaFields = [];

            foreach ($evaluationCriteria as $index => $criterion) {
                $type = $criterion['type'] ?? 'score';
                $criteriaCode = $criterion['code'] ?? '';
                $existingResult = $criteriaByCode->get($criteriaCode);

                $defaultValue = null;
                if ($existingResult) {
                    $additionalData = is_string($existingResult->additional_data)
                        ? json_decode($existingResult->additional_data, true) ?? []
                        : ($existingResult->additional_data ?? []);

                    $defaultValue = match ($type) {
                        'score' => $existingResult->score ?? null,
                        'likert', 'select', 'radio_group', 'text', 'select_with_note' => $existingResult->text_value ?? null,
                        'checkbox' => $existingResult->boolean_value ?? false,
                        'timestamp' => $existingResult->timestamp_value ?? null,
                        'checkbox_group' => $additionalData['selected_options'] ?? [],
                        'signature' => $additionalData['signature_base64'] ?? null,
                        default => null,
                    };
                }

                $fieldSchema = [
                    Forms\Components\Placeholder::make("criterion_{$index}_name")
                        ->label(Translation::getTranslation('railsky.labels.criterion', 'Kriterium'))
                        ->content($criterion['name'] ?? ''),
                ];

                $isRequired = $criterion['required'] ?? true;

                switch ($type) {
                    case 'score':
                        $fieldSchema[] = Forms\Components\TextInput::make("criteria.{$index}.score")
                            ->label(Translation::getTranslation('railsky.labels.score', 'Punkte'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue($criterion['max_score'] ?? 10)
                            ->default($defaultValue)
                            ->required($isRequired)
                            ->helperText('Max: '.($criterion['max_score'] ?? 10));
                        break;

                    case 'likert':
                        $likertScale = $criterion['likert_scale'] ?? '5';
                        $likertOptions = static::getLikertOptions($likertScale);
                        $fieldSchema[] = Forms\Components\Radio::make("criteria.{$index}.text_value")
                            ->label(Translation::getTranslation('railsky.labels.rating', 'Bewertung'))
                            ->options($likertOptions)
                            ->default($defaultValue)
                            ->required($isRequired)
                            ->inline(count($likertOptions) <= 5);
                        break;

                    case 'timestamp':
                        $fieldSchema[] = Forms\Components\DateTimePicker::make("criteria.{$index}.timestamp_value")
                            ->label(Translation::getTranslation('railsky.labels.timestamp', 'Zeitstempel'))
                            ->default($defaultValue ?? now())
                            ->required($isRequired);
                        break;

                    case 'checkbox':
                        $fieldSchema[] = Forms\Components\Checkbox::make("criteria.{$index}.boolean_value")
                            ->label(Translation::getTranslation('railsky.labels.value', 'Wert'))
                            ->default($defaultValue ?? false)
                            ->required($isRequired);
                        break;

                    case 'checkbox_group':
                        $options = $criterion['options'] ?? [];
                        $fieldSchema[] = Forms\Components\CheckboxList::make("criteria.{$index}.checkbox_group_value")
                            ->label(Translation::getTranslation('railsky.labels.options', 'Optionen'))
                            ->options(array_combine($options, $options))
                            ->default($defaultValue ?? [])
                            ->required($isRequired);
                        break;

                    case 'select':
                        $options = $criterion['options'] ?? [];
                        $fieldSchema[] = Forms\Components\Select::make("criteria.{$index}.text_value")
                            ->label(Translation::getTranslation('railsky.labels.selection', 'Auswahl'))
                            ->options(array_combine($options, $options))
                            ->default($defaultValue)
                            ->required($isRequired);
                        break;

                    case 'radio_group':
                        $options = $criterion['options'] ?? [];
                        $fieldSchema[] = Forms\Components\Radio::make("criteria.{$index}.text_value")
                            ->label(Translation::getTranslation('railsky.labels.selection', 'Auswahl'))
                            ->options(array_combine($options, $options))
                            ->default($defaultValue)
                            ->required($isRequired);
                        break;

                    case 'text':
                        $fieldSchema[] = Forms\Components\Textarea::make("criteria.{$index}.text_value")
                            ->label(Translation::getTranslation('railsky.labels.text', 'Text'))
                            ->rows(2)
                            ->default($defaultValue)
                            ->required($isRequired);
                        break;

                    case 'select_with_note':
                        $options = $criterion['options'] ?? [];
                        $noteValue = $existingResult->note_value ?? null;
                        $fieldSchema[] = Forms\Components\CheckboxList::make("criteria.{$index}.checkbox_group_value")
                            ->label(Translation::getTranslation('railsky.labels.selection', 'Auswahl'))
                            ->options(array_combine($options, $options))
                            ->default($defaultValue ?? [])
                            ->required($isRequired);
                        $fieldSchema[] = Forms\Components\Textarea::make("criteria.{$index}.note_value")
                            ->label(Translation::getTranslation('railsky.labels.note', 'Bemerkung'))
                            ->default($noteValue)
                            ->rows(1);
                        break;

                    case 'signature':
                        $hasExistingSignature = ! empty($defaultValue);
                        if ($hasExistingSignature) {
                            $fieldSchema[] = Forms\Components\Placeholder::make("criteria.{$index}.existing_signature")
                                ->label(Translation::getTranslation('railsky.labels.existing_signature', 'Vorhandene Unterschrift'))
                                ->content(new \Illuminate\Support\HtmlString(
                                    '<img src="data:image/png;base64,'.$defaultValue.'" style="max-width: 300px; border: 1px solid #ccc; padding: 5px;" />'
                                ));
                        }
                        $fieldSchema[] = Forms\Components\Textarea::make("criteria.{$index}.text_value")
                            ->label(Translation::getTranslation('railsky.labels.signature_note', 'Unterschrift'))
                            ->disabled()
                            ->default($hasExistingSignature
                                ? Translation::getTranslation('railsky.messages.signature_provided', 'Unterschrift vorhanden')
                                : Translation::getTranslation('railsky.messages.signature_pending', 'Unterschrift ausstehend'))
                            ->rows(1);
                        break;
                }

                $criteriaFields[] = Grid::make(count($fieldSchema))->schema($fieldSchema);

                // Hidden metadata fields
                $criteriaFields[] = Forms\Components\Hidden::make("criteria.{$index}.name")
                    ->default($criterion['name'] ?? '')->dehydrated(true);
                $criteriaFields[] = Forms\Components\Hidden::make("criteria.{$index}.code")
                    ->default($criterion['code'] ?? '')->dehydrated(true);
                $criteriaFields[] = Forms\Components\Hidden::make("criteria.{$index}.type")
                    ->default($type)->dehydrated(true);
                if ($type === 'score') {
                    $criteriaFields[] = Forms\Components\Hidden::make("criteria.{$index}.max_score")
                        ->default($criterion['max_score'] ?? 10)->dehydrated(true);
                }
            }

            $formFields[] = Section::make(__('railsky.inspection.sections.evaluation'))
                ->schema($criteriaFields)
                ->collapsible();
        }

        // Checklist section
        $record->loadMissing([
            'checklist.items.inspectionEvents',
            'checklistResults',
            'element.children.elementType.inspectionChecklists.items.inspectionEvents',
        ]);

        $checklist = $record->checklist;
        if ($checklist) {
            $eventId = $record->inspection_event_id;
            $existingResults = $record->checklistResults->keyBy(
                fn ($r) => "{$r->checklist_item_id}_{$r->element_id}"
            );

            $checklistSections = [];

            // Parent element items
            $parentItems = $checklist->items->filter(fn ($item) => $item->inspectionEvents->isEmpty()
                || $item->inspectionEvents->contains('id', $eventId)
            );

            if ($parentItems->isNotEmpty()) {
                $parentFields = [];
                foreach ($parentItems as $item) {
                    $parentFields = array_merge(
                        $parentFields,
                        static::buildChecklistItemFields($item, $record->element_id, $existingResults, $record->id)
                    );
                }
                $checklistSections[] = Section::make($record->element->display_name ?? $record->element->name)
                    ->schema($parentFields)
                    ->collapsible();
            }

            // Child sections per element type
            if ($record->element->children->isNotEmpty()) {
                $childrenByType = $record->element->children->groupBy('element_type_id');

                foreach ($childrenByType as $typeId => $children) {
                    $firstChild = $children->first();
                    $childChecklist = $firstChild->elementType->inspectionChecklists->first();

                    if (! $childChecklist) {
                        continue;
                    }

                    $childItems = $childChecklist->items->filter(fn ($item) => $item->inspectionEvents->isEmpty()
                        || $item->inspectionEvents->contains('id', $eventId)
                    );

                    if ($childItems->isEmpty()) {
                        continue;
                    }

                    $instanceSections = [];
                    foreach ($children as $child) {
                        $childFields = [];
                        foreach ($childItems as $item) {
                            $childFields = array_merge(
                                $childFields,
                                static::buildChecklistItemFields($item, $child->id, $existingResults, $record->id)
                            );
                        }
                        $instanceSections[] = Section::make($child->display_name ?? $child->name)
                            ->schema($childFields)
                            ->collapsible();
                    }

                    $typeName = $firstChild->elementType->name_de ?? $firstChild->elementType->name_en ?? '';
                    $checklistSections[] = Section::make("{$typeName} ({$children->count()}×)")
                        ->schema($instanceSections)
                        ->collapsible();
                }
            }

            if (! empty($checklistSections)) {
                $formFields[] = Section::make('Checkliste: '.$checklist->name)
                    ->schema($checklistSections)
                    ->collapsible();
            }
        }

        // Result section
        $formFields[] = Section::make(__('railsky.inspection.sections.result'))
            ->schema([
                Forms\Components\Select::make('result')
                    ->label(__('railsky.inspection.labels.result'))
                    ->options([
                        InfInspectionExecution::RESULT_PASSED => __('railsky.inspection.options.result.passed'),
                        InfInspectionExecution::RESULT_FAILED => __('railsky.inspection.options.result.failed'),
                        InfInspectionExecution::RESULT_CONDITIONAL => __('railsky.inspection.options.result.conditional'),
                    ])
                    ->default($record->result),
                Forms\Components\Textarea::make('observations')
                    ->label(__('railsky.inspection.labels.observations'))
                    ->default($record->observations)
                    ->rows(4),
                Forms\Components\Textarea::make('notes')
                    ->label(__('railsky.labels.notes'))
                    ->default($record->notes)
                    ->rows(3),
            ])
            ->columns(2);

        return $formFields;
    }

    /**
     * Save execution with criteria results.
     */
    protected static function saveExecution(array $data, $record, bool $isComplete): void
    {
        $inspectionEvent = $record->inspectionEvent;
        $evaluationCriteria = $inspectionEvent->evaluation_criteria ?? [];

        $criteriaData = $data['criteria'] ?? [];
        $totalScore = 0;
        $totalMaxScore = 0;
        $overallScore = null;

        // Delete existing criteria results
        InfInspectionCriteriaResult::where('inspection_execution_id', $record->id)->delete();

        // Save criteria results
        if (! empty($criteriaData)) {
            foreach ($criteriaData as $index => $criterionData) {
                $criterionMeta = $evaluationCriteria[$index] ?? [];
                $type = $criterionMeta['type'] ?? $criterionData['type'] ?? 'score';

                $resultData = [
                    'inspection_execution_id' => $record->id,
                    'criteria_name' => $criterionMeta['name'] ?? $criterionData['name'] ?? '',
                    'criteria_code' => $criterionMeta['code'] ?? $criterionData['code'] ?? '',
                    'criteria_type' => $type,
                ];

                switch ($type) {
                    case 'score':
                        if (isset($criterionData['score'])) {
                            $score = floatval($criterionData['score']);
                            $maxScore = floatval($criterionMeta['max_score'] ?? $criterionData['max_score'] ?? 10);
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
                        $resultData['additional_data'] = ['selected_options' => $criterionData['checkbox_group_value'] ?? []];
                        break;
                    case 'likert':
                    case 'select':
                    case 'radio_group':
                    case 'text':
                        $resultData['text_value'] = $criterionData['text_value'] ?? null;
                        break;
                    case 'select_with_note':
                        $resultData['additional_data'] = ['selected_options' => $criterionData['checkbox_group_value'] ?? []];
                        $resultData['note_value'] = $criterionData['note_value'] ?? null;
                        break;
                }

                InfInspectionCriteriaResult::create($resultData);
            }

            if ($totalMaxScore > 0) {
                $overallScore = round(($totalScore / $totalMaxScore) * 100, 2);
            }
        }

        // Save checklist results
        $record->loadMissing(['element']);
        foreach ($data as $key => $value) {
            if (! str_starts_with($key, 'cl_') || ! is_array($value)) {
                continue;
            }

            $itemId = (int) ($value['__item_id'] ?? 0);
            $elementId = (int) ($value['__element_id'] ?? 0);

            if (! $itemId || ! $elementId) {
                continue;
            }

            $item = InfInspectionChecklistItem::find($itemId);
            if (! $item) {
                continue;
            }

            $measStatus = null;
            if ($item->item_type === InfInspectionChecklistItem::TYPE_MEASUREMENT
                && isset($value['measurement_value']) && $value['measurement_value'] !== '') {
                $measStatus = $item->computeMeasurementStatus((float) $value['measurement_value']);
            }

            $result = InfInspectionChecklistResult::updateOrCreate(
                [
                    'inspection_execution_id' => $record->id,
                    'checklist_item_id' => $itemId,
                    'element_id' => $elementId,
                ],
                [
                    'result' => $item->item_type === InfInspectionChecklistItem::TYPE_CHECK
                        ? ($value['result'] ?? null) : null,
                    'measurement_value' => $item->item_type === InfInspectionChecklistItem::TYPE_MEASUREMENT
                        ? (isset($value['measurement_value']) && $value['measurement_value'] !== ''
                            ? $value['measurement_value'] : null) : null,
                    'measurement_status' => $measStatus,
                    'comment' => $value['comment'] ?? null,
                    'photos' => $value['photos'] ?? null,
                ]
            );

            // Auto-create defect for NOK check items or SRLIM measurement
            $shouldCreateDefect =
                ($item->item_type === InfInspectionChecklistItem::TYPE_CHECK
                    && $result->result === InfInspectionChecklistResult::RESULT_NOK)
                || ($item->item_type === InfInspectionChecklistItem::TYPE_MEASUREMENT
                    && $measStatus === InfInspectionChecklistResult::STATUS_SRLIM);

            if ($shouldCreateDefect && $result->auto_defect_id === null) {
                $defectTitle = $item->item_type === InfInspectionChecklistItem::TYPE_CHECK
                    ? 'NOK: '.$item->name
                    : 'SRLIM-Überschreitung: '.$item->name;

                $defect = InfDefect::create([
                    'element_id' => $record->element_id,
                    'line_id' => $record->element->line_id,
                    'inspection_execution_id' => $record->id,
                    'title' => $defectTitle,
                    'description' => $result->comment,
                    'photos' => $result->photos,
                    'severity' => InfDefect::SEVERITY_MAJOR,
                    'status' => InfDefect::STATUS_OPEN,
                    'reported_by_id' => auth()->id(),
                ]);

                $result->update(['auto_defect_id' => $defect->id]);
            }
        }

        $updateData = [
            'executor_id' => $data['executor_id'] ?? $record->executor_id,
            'executed_at' => $data['executed_at'] ?? $record->executed_at,
            'result' => $data['result'] ?? null,
            'observations' => $data['observations'] ?? null,
            'notes' => $data['notes'] ?? null,
            'overall_score' => $overallScore,
        ];

        if ($isComplete) {
            $updateData['status'] = InfInspectionExecution::STATUS_COMPLETED;
            $updateData['completed_at'] = now();
        } else {
            $updateData['status'] = InfInspectionExecution::STATUS_IN_PROGRESS;
        }

        $record->update($updateData);

        Notification::make()
            ->success()
            ->title(__('railsky.inspection.messages.inspection_completed'))
            ->send();
    }

    /**
     * Get Likert scale options (mirrored from ManageEmployeeMonitoringEvents).
     */
    protected static function getLikertOptions(string $scale): array
    {
        return match ($scale) {
            '7' => [
                '1' => '1 - '.Translation::getTranslation('railsky.likert.7.1', 'Stimme überhaupt nicht zu'),
                '2' => '2',
                '3' => '3',
                '4' => '4 - '.Translation::getTranslation('railsky.likert.neutral', 'Neutral'),
                '5' => '5',
                '6' => '6',
                '7' => '7 - '.Translation::getTranslation('railsky.likert.7.7', 'Stimme vollständig zu'),
            ],
            'satisfaction_5' => [
                '1' => '1 - '.Translation::getTranslation('railsky.likert.satisfaction.1', 'Sehr unzufrieden'),
                '2' => '2 - '.Translation::getTranslation('railsky.likert.satisfaction.2', 'Unzufrieden'),
                '3' => '3 - '.Translation::getTranslation('railsky.likert.satisfaction.3', 'Neutral'),
                '4' => '4 - '.Translation::getTranslation('railsky.likert.satisfaction.4', 'Zufrieden'),
                '5' => '5 - '.Translation::getTranslation('railsky.likert.satisfaction.5', 'Sehr zufrieden'),
            ],
            'frequency_5' => [
                '1' => '1 - '.Translation::getTranslation('railsky.likert.frequency.1', 'Nie'),
                '2' => '2 - '.Translation::getTranslation('railsky.likert.frequency.2', 'Selten'),
                '3' => '3 - '.Translation::getTranslation('railsky.likert.frequency.3', 'Manchmal'),
                '4' => '4 - '.Translation::getTranslation('railsky.likert.frequency.4', 'Oft'),
                '5' => '5 - '.Translation::getTranslation('railsky.likert.frequency.5', 'Immer'),
            ],
            'quality_5' => [
                '1' => '1 - '.Translation::getTranslation('railsky.likert.quality.1', 'Sehr schlecht'),
                '2' => '2 - '.Translation::getTranslation('railsky.likert.quality.2', 'Schlecht'),
                '3' => '3 - '.Translation::getTranslation('railsky.likert.quality.3', 'Akzeptabel'),
                '4' => '4 - '.Translation::getTranslation('railsky.likert.quality.4', 'Gut'),
                '5' => '5 - '.Translation::getTranslation('railsky.likert.quality.5', 'Ausgezeichnet'),
            ],
            default => [ // '5' - agree/disagree
                '1' => '1 - '.Translation::getTranslation('railsky.likert.5.1', 'Stimme überhaupt nicht zu'),
                '2' => '2 - '.Translation::getTranslation('railsky.likert.5.2', 'Stimme nicht zu'),
                '3' => '3 - '.Translation::getTranslation('railsky.likert.5.3', 'Neutral'),
                '4' => '4 - '.Translation::getTranslation('railsky.likert.5.4', 'Stimme zu'),
                '5' => '5 - '.Translation::getTranslation('railsky.likert.5.5', 'Stimme vollständig zu'),
            ],
        };
    }

    protected static function buildChecklistItemFields(
        InfInspectionChecklistItem $item,
        int $elementId,
        \Illuminate\Support\Collection $existingResults,
        int $executionId
    ): array {
        $key = "cl_{$item->id}_{$elementId}";
        $existing = $existingResults->get("{$item->id}_{$elementId}");

        $fields = [
            Forms\Components\Hidden::make("{$key}.__item_id")->default($item->id)->dehydrated(true),
            Forms\Components\Hidden::make("{$key}.__element_id")->default($elementId)->dehydrated(true),
        ];

        if ($item->item_type === InfInspectionChecklistItem::TYPE_CHECK) {
            $fields[] = Forms\Components\Radio::make("{$key}.result")
                ->label($item->name.($item->description ? ' – '.$item->description : '').($item->is_required ? ' *' : ''))
                ->options([
                    InfInspectionChecklistResult::RESULT_OK => __('railsky.inspection.options.check_result.ok'),
                    InfInspectionChecklistResult::RESULT_NOK => __('railsky.inspection.options.check_result.nok'),
                    InfInspectionChecklistResult::RESULT_NA => __('railsky.inspection.options.check_result.not_applicable'),
                ])
                ->default($existing?->result)
                ->inline()
                ->required($item->is_required);
        } else {
            // Static threshold info
            $thresholdHtml = static::buildThresholdTable($item);
            if ($thresholdHtml) {
                $fields[] = Forms\Components\Placeholder::make("{$key}.__thresholds")
                    ->label(__('railsky.inspection.labels.threshold_table'))
                    ->content(new HtmlString($thresholdHtml));
            }

            // History of last 5 measurements for this element+item
            $historyHtml = static::buildHistoryTable($item, $elementId, $executionId);
            if ($historyHtml) {
                $fields[] = Forms\Components\Placeholder::make("{$key}.__history")
                    ->label(__('railsky.inspection.labels.history'))
                    ->content(new HtmlString($historyHtml));
            }

            $unitDisplay = $item->unit === 'custom'
                ? ($item->unit_label ?: '')
                : ($item->unit ?: '');

            $fields[] = Forms\Components\TextInput::make("{$key}.measurement_value")
                ->label($item->name.($item->is_required ? ' *' : '').($unitDisplay ? " ({$unitDisplay})" : ''))
                ->numeric()
                ->step(1 / (10 ** max(0, $item->decimal_places)))
                ->default($existing?->measurement_value !== null ? (float) $existing->measurement_value : null)
                ->live(onBlur: true)
                ->required($item->is_required);

            $fields[] = Forms\Components\Placeholder::make("{$key}.__status")
                ->label(__('railsky.fields.status'))
                ->content(function (Get $get) use ($item, $key): HtmlString {
                    $val = $get("{$key}.measurement_value");
                    if ($val === null || $val === '') {
                        return new HtmlString('<span class="text-gray-400">—</span>');
                    }
                    $status = $item->computeMeasurementStatus((float) $val);
                    [$css, $label] = match ($status) {
                        'ok' => ['bg-green-100 text-green-800', 'OK'],
                        'sr100' => ['bg-yellow-100 text-yellow-800', 'SR100'],
                        'srlim' => ['bg-red-100 text-red-800', 'SRLIM'],
                    };

                    return new HtmlString(
                        "<span class=\"inline-flex px-2 py-1 rounded text-sm font-medium {$css}\">{$label}</span>"
                    );
                });
        }

        if ($item->allows_comment) {
            $fields[] = Forms\Components\Textarea::make("{$key}.comment")
                ->label(__('railsky.labels.notes'))
                ->default($existing?->comment)
                ->rows(2);
        }

        if ($item->allows_photo) {
            $fields[] = Forms\Components\FileUpload::make("{$key}.photos")
                ->label(__('railsky.inspection.labels.photos'))
                ->multiple()
                ->image()
                ->directory('inspection-checklist-photos')
                ->default($existing?->photos ?? []);
        }

        return $fields;
    }

    protected static function buildThresholdTable(InfInspectionChecklistItem $item): string
    {
        $rows = [];

        if ($item->sr100_lower !== null || $item->sr100_upper !== null) {
            $lower = $item->sr100_lower !== null ? number_format((float) $item->sr100_lower, $item->decimal_places) : '—';
            $upper = $item->sr100_upper !== null ? number_format((float) $item->sr100_upper, $item->decimal_places) : '—';
            $rows[] = '<tr class="bg-yellow-50"><td class="px-2 py-1 font-medium text-yellow-800">SR100</td>'
                ."<td class=\"px-2 py-1\">{$lower}</td><td class=\"px-2 py-1\">{$upper}</td></tr>";
        }

        if ($item->srlim_lower !== null || $item->srlim_upper !== null) {
            $lower = $item->srlim_lower !== null ? number_format((float) $item->srlim_lower, $item->decimal_places) : '—';
            $upper = $item->srlim_upper !== null ? number_format((float) $item->srlim_upper, $item->decimal_places) : '—';
            $rows[] = '<tr class="bg-red-50"><td class="px-2 py-1 font-medium text-red-800">SRLIM</td>'
                ."<td class=\"px-2 py-1\">{$lower}</td><td class=\"px-2 py-1\">{$upper}</td></tr>";
        }

        if (empty($rows)) {
            return '';
        }

        return '<table class="text-xs border-collapse w-full">'
            .'<thead><tr><th class="px-2 py-1 text-left">Schwelle</th>'
            .'<th class="px-2 py-1 text-left">Untergrenze</th>'
            .'<th class="px-2 py-1 text-left">Obergrenze</th></tr></thead>'
            .'<tbody>'.implode('', $rows).'</tbody></table>';
    }

    protected static function buildHistoryTable(InfInspectionChecklistItem $item, int $elementId, int $currentExecutionId): string
    {
        $history = InfInspectionChecklistResult::whereHas('inspectionExecution',
            fn ($q) => $q->where('element_id', $elementId)->where('id', '!=', $currentExecutionId)
        )
            ->where('checklist_item_id', $item->id)
            ->whereNotNull('measurement_value')
            ->orderByDesc('created_at')
            ->limit(5)
            ->with('inspectionExecution')
            ->get();

        if ($history->isEmpty()) {
            return '';
        }

        $rows = $history->map(function ($r) use ($item) {
            $date = $r->inspectionExecution?->executed_at?->format('d.m.Y') ?? '—';
            $val = number_format((float) $r->measurement_value, $item->decimal_places);
            $statusCss = match ($r->measurement_status) {
                'ok' => 'text-green-700',
                'sr100' => 'text-yellow-700 font-medium',
                'srlim' => 'text-red-700 font-bold',
                default => 'text-gray-500',
            };
            $statusLabel = strtoupper($r->measurement_status ?? '—');

            return "<tr><td class=\"px-2 py-1\">{$date}</td>"
                ."<td class=\"px-2 py-1\">{$val}</td>"
                ."<td class=\"px-2 py-1 {$statusCss}\">{$statusLabel}</td></tr>";
        })->implode('');

        return '<table class="text-xs border-collapse w-full">'
            .'<thead><tr><th class="px-2 py-1 text-left">Datum</th>'
            .'<th class="px-2 py-1 text-left">Wert</th>'
            .'<th class="px-2 py-1 text-left">Status</th></tr></thead>'
            .'<tbody>'.$rows.'</tbody></table>';
    }

    /**
     * Get color for window_end_date column based on execution status.
     */
    protected static function getWindowEndColor($record): ?string
    {
        if (! $record->window_end_date) {
            return null;
        }

        // Completed: green if within window, red if outside
        if ($record->status === InfInspectionExecution::STATUS_COMPLETED) {
            if ($record->completed_at && $record->completed_at->lte($record->window_end_date)) {
                return 'success';
            }

            return 'danger';
        }

        if ($record->status === InfInspectionExecution::STATUS_CANCELLED) {
            return 'gray';
        }

        // Not completed: check window status
        if ($record->window_end_date->isPast()) {
            return 'danger'; // Window expired
        }

        if ($record->window_end_date->diffInDays(now()) <= 30) {
            return 'warning'; // Window closing soon
        }

        return null;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfInspectionExecutions::route('/'),
        ];
    }
}
