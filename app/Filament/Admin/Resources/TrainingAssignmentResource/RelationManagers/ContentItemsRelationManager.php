<?php

namespace App\Filament\Admin\Resources\TrainingAssignmentResource\RelationManagers;

use App\Models\Employee;
use App\Models\TrainingContentLearningRecord;
use App\Models\TrainingFeedbackResponse;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ContentItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'contentItems';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.training.labels.content_items_title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('training_content_type_id')
                    ->relationship('trainingContentType', 'name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->label(__('railsky.training.labels.content_type')),

                Forms\Components\TextInput::make('required_repetitions')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->label(__('railsky.training.labels.required_repetitions')),

                Forms\Components\TextInput::make('completed_repetitions')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->label(__('railsky.training.labels.completed_repetitions'))
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText(t('railsky.training.help.completed_repetitions_auto')),

                Forms\Components\Textarea::make('modification_reason')
                    ->rows(2)
                    ->columnSpanFull()
                    ->label(__('railsky.training.labels.modification_reason'))
                    ->helperText(t('railsky.training.help.modification_reason')),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('trainingContentType.name')
            ->columns([
                Tables\Columns\TextColumn::make('trainingContentType.name')
                    ->label(__('railsky.training.labels.content_type'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('trainingContentType.measurement_unit')
                    ->label(__('railsky.training.labels.unit'))
                    ->badge(),

                Tables\Columns\TextColumn::make('required_repetitions')
                    ->label(__('railsky.training.labels.required'))
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('completed_repetitions')
                    ->label(__('railsky.status.completed'))
                    ->sortable()
                    ->alignCenter()
                    ->color(fn ($record) => $record->isCompleted() ? 'success' : 'warning'),

                Tables\Columns\TextColumn::make('progress')
                    ->label(__('railsky.labels.progress'))
                    ->getStateUsing(fn ($record) => $record->completionPercentage().'%')
                    ->badge()
                    ->color(fn ($record) => $record->isCompleted() ? 'success' : 'warning'),

                Tables\Columns\IconColumn::make('is_completed')
                    ->label(__('railsky.status.completed'))
                    ->boolean()
                    ->getStateUsing(fn ($record) => $record->isCompleted())
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray'),

                Tables\Columns\TextColumn::make('modification_reason')
                    ->label(__('railsky.training.labels.modified'))
                    ->limit(30)
                    ->tooltip(fn ($record) => $record->modification_reason)
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_completed')
                    ->label(__('railsky.status.completed'))
                    ->queries(
                        true: fn ($query) => $query->whereColumn('completed_repetitions', '>=', 'required_repetitions'),
                        false: fn ($query) => $query->whereColumn('completed_repetitions', '<', 'required_repetitions'),
                    ),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->label(__('railsky.training.actions.add_content_item'))
                    ->modalHeading(t('railsky.training.labels.add_training_content_item_heading')),
            ])
            ->recordActions([
                Actions\Action::make('record_learning')
                    ->label(__('railsky.training.actions.record_learning'))
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(fn ($record) => ! $record->isCompleted() && $this->getOwnerRecord()->status === 'active')
                    ->form(function ($record) {
                        $contentType = $record->trainingContentType;
                        $measurementUnit = $contentType->measurement_unit ?? 'count';

                        // Get feedback forms for this content type where trainee must complete
                        $feedbackForms = $contentType->feedbackForms()
                            ->wherePivot('trainee_must_complete', true)
                            ->active()
                            ->get();

                        // Check if duration can be calculated from time (for hours/minutes based units)
                        $canCalculateDuration = in_array($measurementUnit, ['hours', 'minutes']);

                        $formFields = [
                            Section::make($contentType->name)
                                ->description($contentType->description)
                                ->icon('heroicon-o-book-open')
                                ->schema([
                                    Forms\Components\Placeholder::make('content_type_info')
                                        ->label(__('railsky.training.labels.measurement_unit'))
                                        ->content(ucfirst($measurementUnit))
                                        ->columnSpanFull(),
                                ]),

                            Section::make(__('railsky.training.sections.session_details'))
                                ->schema([
                                    Forms\Components\DatePicker::make('completed_date')
                                        ->label(__('railsky.training.labels.date'))
                                        ->required()
                                        ->default(now())
                                        ->maxDate(now()),

                                    Forms\Components\TimePicker::make('start_time')
                                        ->label(__('railsky.training.labels.start_time'))
                                        ->seconds(false)
                                        ->live()
                                        ->afterStateUpdated(function ($state, $set, $get) use ($canCalculateDuration, $measurementUnit) {
                                            $this->calculateDurationFromTimes($canCalculateDuration, $measurementUnit, $get, $set);
                                        }),

                                    Forms\Components\TimePicker::make('end_time')
                                        ->label(__('railsky.training.labels.end_time'))
                                        ->seconds(false)
                                        ->live()
                                        ->afterStateUpdated(function ($state, $set, $get) use ($canCalculateDuration, $measurementUnit) {
                                            $this->calculateDurationFromTimes($canCalculateDuration, $measurementUnit, $get, $set);
                                        }),

                                    Forms\Components\TextInput::make('shift_name')
                                        ->label(__('railsky.training.labels.shift_name'))
                                        ->placeholder(__('railsky.training.help.shift_name_placeholder')),

                                    Forms\Components\TextInput::make('duration_value')
                                        ->label(__('railsky.training.labels.duration'))
                                        ->numeric()
                                        ->minValue($contentType->minimum_duration ?? 0.01)
                                        ->step(0.01)
                                        ->suffix($measurementUnit)
                                        ->live(onBlur: true)
                                        ->helperText($canCalculateDuration
                                            ? __('railsky.training.help.duration_auto_calc')
                                            : ($contentType->minimum_duration
                                                ? __('railsky.training.help.minimum_duration_required', ['duration' => $contentType->minimum_duration, 'unit' => $measurementUnit])
                                                : __('railsky.training.help.measurement_unit_only', ['unit' => $measurementUnit])))
                                        ->required($contentType->minimum_duration !== null),

                                    Forms\Components\Toggle::make('use_alternative_ratio')
                                        ->label($contentType->alternative_ratio_label ?? __('railsky.training.labels.alternative_credit'))
                                        ->visible($contentType->has_alternative_ratio)
                                        ->live()
                                        ->helperText(t('railsky.training.help.credit_ratio', ['ratio' => $contentType->alternative_ratio_value])),

                                    Forms\Components\Placeholder::make('credited_duration_preview')
                                        ->label(__('railsky.training.labels.credited_duration'))
                                        ->visible($contentType->has_alternative_ratio)
                                        ->content(function (Get $get) use ($contentType, $measurementUnit) {
                                            $duration = (float) ($get('duration_value') ?? 0);
                                            $useAlternative = $get('use_alternative_ratio');

                                            if ($useAlternative && $contentType->alternative_ratio_value) {
                                                $credited = $duration * $contentType->alternative_ratio_value;

                                                return __('railsky.training.help.credited_duration_from', [
                                                    'credited' => $credited,
                                                    'unit' => $measurementUnit,
                                                    'duration' => $duration,
                                                    'ratio' => $contentType->alternative_ratio_value,
                                                ]);
                                            }

                                            return "{$duration} {$measurementUnit}";
                                        }),
                                ])->columns(2),

                            Section::make(__('railsky.training.sections.trainer_information'))
                                ->schema([
                                    Forms\Components\Radio::make('trainer_type')
                                        ->label(__('railsky.training.labels.trainer_type'))
                                        ->options([
                                            'internal' => __('railsky.training.options.trainer_type.internal'),
                                            'external' => __('railsky.training.options.trainer_type.external'),
                                        ])
                                        ->default('internal')
                                        ->required()
                                        ->live(),

                                    Forms\Components\Select::make('trainer_employee_id')
                                        ->label(__('railsky.training.labels.internal_trainer'))
                                        ->options(function () {
                                            return Employee::where('id', '!=', Auth::user()->employee_id ?? 0)
                                                ->get()
                                                ->pluck('full_name', 'id');
                                        })
                                        ->searchable()
                                        ->preload()
                                        ->visible(fn (Get $get) => $get('trainer_type') === 'internal')
                                        ->required(fn (Get $get) => $get('trainer_type') === 'internal'),

                                    Forms\Components\TextInput::make('external_trainer_name')
                                        ->label(__('railsky.training.labels.trainer_name'))
                                        ->visible(fn (Get $get) => $get('trainer_type') === 'external')
                                        ->required(fn (Get $get) => $get('trainer_type') === 'external'),

                                    Forms\Components\TextInput::make('external_trainer_company')
                                        ->label(__('railsky.training.labels.trainer_company'))
                                        ->visible(fn (Get $get) => $get('trainer_type') === 'external'),
                                ]),

                            Section::make(__('railsky.training.sections.notes'))
                                ->schema([
                                    Forms\Components\Textarea::make('trainee_notes')
                                        ->label(__('railsky.labels.notes'))
                                        ->rows(2)
                                        ->placeholder(__('railsky.training.help.learning_session_notes_placeholder')),
                                ]),
                        ];

                        // Add feedback form sections
                        foreach ($feedbackForms as $feedbackForm) {
                            $feedbackFields = $this->buildFeedbackFormFields($feedbackForm);
                            if (! empty($feedbackFields)) {
                                $formFields[] = Section::make(__('railsky.training.sections.feedback_prefix', ['name' => $feedbackForm->name]))
                                    ->description($feedbackForm->description)
                                    ->schema($feedbackFields)
                                    ->collapsible();
                            }
                        }

                        return $formFields;
                    })
                    ->action(function (array $data, $record): void {
                        $contentType = $record->trainingContentType;

                        // Calculate credited duration
                        $durationValue = $data['duration_value'] ?? null;
                        $useAlternativeRatio = $data['use_alternative_ratio'] ?? false;
                        $creditedDuration = $durationValue;

                        if ($useAlternativeRatio && $contentType->has_alternative_ratio && $contentType->alternative_ratio_value) {
                            $creditedDuration = $durationValue * $contentType->alternative_ratio_value;
                        }

                        $learningRecord = TrainingContentLearningRecord::create([
                            'training_assignment_id' => $this->getOwnerRecord()->id,
                            'training_assignment_content_item_id' => $record->id,
                            'trainee_employee_id' => Auth::user()->employee_id,
                            'trainer_employee_id' => $data['trainer_type'] === 'internal' ? $data['trainer_employee_id'] : null,
                            'external_trainer_name' => $data['trainer_type'] === 'external' ? $data['external_trainer_name'] : null,
                            'external_trainer_company' => $data['trainer_type'] === 'external' ? ($data['external_trainer_company'] ?? null) : null,
                            'completed_date' => $data['completed_date'],
                            'start_time' => $data['start_time'] ?? null,
                            'end_time' => $data['end_time'] ?? null,
                            'shift_name' => $data['shift_name'] ?? null,
                            'duration_value' => $durationValue,
                            'duration_unit' => $contentType->measurement_unit ?? null,
                            'used_alternative_ratio' => $useAlternativeRatio,
                            'credited_duration' => $creditedDuration,
                            'status' => $data['trainer_type'] === 'internal' ? 'pending_confirmation' : 'confirmed',
                            'trainee_notes' => $data['trainee_notes'] ?? null,
                            'confirmed_at' => $data['trainer_type'] === 'external' ? now() : null,
                        ]);

                        // Save feedback responses
                        $feedbackForms = $contentType->feedbackForms()
                            ->wherePivot('trainee_must_complete', true)
                            ->active()
                            ->get();

                        foreach ($feedbackForms as $feedbackForm) {
                            $responseData = [];
                            foreach ($feedbackForm->schema as $field) {
                                $key = "feedback_{$feedbackForm->id}_{$field['key']}";
                                if (isset($data[$key])) {
                                    $responseData[$field['key']] = $data[$key];
                                }
                            }

                            if (! empty($responseData)) {
                                TrainingFeedbackResponse::create([
                                    'training_feedback_form_id' => $feedbackForm->id,
                                    'training_content_learning_record_id' => $learningRecord->id,
                                    'submitted_by_employee_id' => Auth::user()->employee_id,
                                    'responder_type' => 'trainee',
                                    'responses' => $responseData,
                                    'has_bad_results' => ! empty($feedbackForm->identifyBadResults($responseData)),
                                    'bad_result_fields' => $feedbackForm->identifyBadResults($responseData),
                                    'status' => 'submitted',
                                    'submitted_at' => now(),
                                ]);
                            }
                        }

                        // If external trainer, increment completed_repetitions immediately
                        if ($data['trainer_type'] === 'external') {
                            $record->increment('completed_repetitions');
                        }

                        Notification::make()
                            ->title(__('railsky.training.messages.learning_recorded'))
                            ->body($data['trainer_type'] === 'internal'
                                ? __('railsky.training.messages.waiting_for_trainer_confirmation')
                                : __('railsky.training.messages.learning_record_confirmed'))
                            ->success()
                            ->send();
                    })
                    ->modalHeading(t('railsky.training.labels.record_learning_session_heading'))
                    ->modalSubmitActionLabel(__('railsky.training.actions.record'))
                    ->modalWidth('xl'),

                Actions\Action::make('view_records')
                    ->label(__('railsky.training.actions.view_records'))
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading(t('railsky.training.labels.learning_records_heading'))
                    ->modalContent(fn ($record) => view('filament.admin.components.learning-records-list', [
                        'records' => $record->learningRecords()->with(['trainer', 'trainee'])->get(),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('railsky.actions.close'))
                    ->visible(fn ($record) => $record->learningRecords()->exists()),

                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Calculate duration from start and end times
     */
    protected function calculateDurationFromTimes(bool $canCalculateDuration, string $measurementUnit, callable $get, callable $set): void
    {
        if (! $canCalculateDuration || ! $get('start_time') || ! $get('end_time')) {
            return;
        }

        try {
            $start = \Carbon\Carbon::parse($get('start_time'));
            $end = \Carbon\Carbon::parse($get('end_time'));

            // Calculate difference in minutes
            // diffInMinutes returns absolute value, but we need to handle overnight shifts
            $diffMinutes = $start->diffInMinutes($end, false); // false = can be negative

            // If end time appears to be before start time (overnight shift), add 24 hours
            if ($diffMinutes < 0) {
                $diffMinutes = $diffMinutes + (24 * 60); // Add 24 hours in minutes
            }

            // Ensure we always have a positive duration
            $diffMinutes = abs($diffMinutes);

            // Convert to appropriate unit
            $duration = $measurementUnit === 'hours'
                ? round($diffMinutes / 60, 2)
                : $diffMinutes;

            // Only set if duration is valid (positive)
            if ($duration > 0) {
                $set('duration_value', $duration);
            }
        } catch (\Exception $e) {
            // Silently fail if time parsing fails
        }
    }

    /**
     * Build dynamic form fields from feedback form schema
     */
    protected function buildFeedbackFormFields($feedbackForm): array
    {
        $fields = [];

        if (! $feedbackForm->schema || ! is_array($feedbackForm->schema)) {
            return $fields;
        }

        foreach ($feedbackForm->schema as $field) {
            $key = "feedback_{$feedbackForm->id}_{$field['key']}";
            $label = $field['label'] ?? $field['key'];
            $required = $field['required'] ?? false;
            $type = $field['type'] ?? 'text';

            $formField = match ($type) {
                'text' => Forms\Components\TextInput::make($key)
                    ->label($label)
                    ->required($required),

                'textarea' => Forms\Components\Textarea::make($key)
                    ->label($label)
                    ->required($required)
                    ->rows($field['rows'] ?? 3),

                'number' => Forms\Components\TextInput::make($key)
                    ->label($label)
                    ->required($required)
                    ->numeric()
                    ->minValue($field['min'] ?? null)
                    ->maxValue($field['max'] ?? null),

                'date' => Forms\Components\DatePicker::make($key)
                    ->label($label)
                    ->required($required),

                'time' => Forms\Components\TimePicker::make($key)
                    ->label($label)
                    ->required($required),

                'select', 'dropdown' => Forms\Components\Select::make($key)
                    ->label($label)
                    ->required($required)
                    ->options($field['options'] ?? []),

                'checkbox' => Forms\Components\Checkbox::make($key)
                    ->label($label)
                    ->required($required),

                'radio' => Forms\Components\Radio::make($key)
                    ->label($label)
                    ->required($required)
                    ->options($field['options'] ?? []),

                'likert', 'rating' => Forms\Components\Radio::make($key)
                    ->label($label)
                    ->required($required)
                    ->options($field['options'] ?? [
                        1 => '1 - '.__('railsky.likert.very_poor'),
                        2 => '2 - '.__('railsky.likert.poor'),
                        3 => '3 - '.__('railsky.likert.average'),
                        4 => '4 - '.__('railsky.likert.good'),
                        5 => '5 - '.__('railsky.likert.excellent'),
                    ])
                    ->inline(),

                default => Forms\Components\TextInput::make($key)
                    ->label($label)
                    ->required($required),
            };

            // Add helper text if defined
            if (isset($field['helper_text'])) {
                $formField->helperText($field['helper_text']);
            }

            // Add placeholder if defined
            if (isset($field['placeholder'])) {
                $formField->placeholder($field['placeholder']);
            }

            $fields[] = $formField;
        }

        return $fields;
    }
}
