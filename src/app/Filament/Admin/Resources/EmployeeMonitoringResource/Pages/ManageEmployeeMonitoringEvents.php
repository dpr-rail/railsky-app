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

    // Track the currently executing event for draft save
    public ?int $currentExecutingEventId = null;

    // Flag to indicate draft mode
    public bool $draftMode = false;

    /**
     * Public method to handle draft save
     * Receives form data as parameter from JavaScript
     */
    public function saveDraftExecution($formData)
    {
        \Log::info('🔍 saveDraftExecution called', [
            'has_data' => ! empty($formData),
            'data_keys' => array_keys($formData ?? []),
        ]);

        try {
            if (empty($formData)) {
                \Filament\Notifications\Notification::make()
                    ->warning()
                    ->title('Keine Daten')
                    ->body('Formulardaten konnten nicht gelesen werden.')
                    ->send();

                return;
            }

            // Get the record
            $recordKey = $this->mountedTableActionsRecord ?? null;
            if (! $recordKey) {
                throw new \Exception('No record found');
            }

            $record = $this->getRecord($recordKey);

            // Save as draft
            static::saveEventExecution($formData, $record, false);

            \Filament\Notifications\Notification::make()
                ->success()
                ->title(Translation::getTranslation('railsky.notifications.draft_saved', 'Entwurf gespeichert'))
                ->body('Der aktuelle Stand wurde gespeichert.')
                ->send();

        } catch (\Exception $e) {
            \Log::error('❌ saveDraftExecution failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            \Filament\Notifications\Notification::make()
                ->danger()
                ->title('Fehler')
                ->body($e->getMessage())
                ->send();
        }
    }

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
                Tables\Columns\TextColumn::make('executed_at')
                    ->label('Executed At')
                    ->dateTime()
                    ->placeholder('-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('completed_at')
                    ->label('Completed At')
                    ->dateTime()
                    ->placeholder('-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('overall_score')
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
                    ->form(function ($record) {
                        // Get event type ID
                        $eventTypeId = $record->monitoringEvent->monitoring_event_type_id;

                        // Get current user and their employee
                        $currentUser = auth()->user();
                        $currentEmployeeId = $currentUser?->employee_id;
                        $currentEmployee = $currentEmployeeId ? Employee::find($currentEmployeeId) : null;

                        // Get current employee's function IDs
                        $currentFunctionIds = $currentEmployee
                            ? $currentEmployee->functionAssignments()->pluck('employee_function_id')->toArray()
                            : [];

                        // Check if user can plan for others
                        $canPlanForOthers = false;
                        if (! empty($currentFunctionIds)) {
                            $canPlanForOthers = \App\Models\FunctionMonitoringEventTypePermission::whereIn('employee_function_id', $currentFunctionIds)
                                ->where('monitoring_event_type_id', $eventTypeId)
                                ->where('can_plan_for_others', true)
                                ->exists();
                        }

                        // Get function IDs that can execute this event type
                        $executorFunctionIds = \App\Models\FunctionMonitoringEventTypePermission::where('monitoring_event_type_id', $eventTypeId)
                            ->where('can_execute', true)
                            ->pluck('employee_function_id')
                            ->toArray();

                        // Get suitable executors (employees with can_execute permission)
                        $suitableExecutors = [];
                        if (! empty($executorFunctionIds)) {
                            $allExecutors = Employee::whereHas('functionAssignments', function ($query) use ($executorFunctionIds) {
                                $query->whereIn('employee_function_id', $executorFunctionIds);
                            })
                                ->where('status', 'active')
                                ->where('id', '!=', $record->employeeMonitoring->employee_id) // Exclude monitored employee
                                ->get()
                                ->pluck('full_name', 'id')
                                ->toArray();

                            // If user can plan for others, show all executors
                            // Otherwise, only show themselves
                            if ($canPlanForOthers) {
                                $suitableExecutors = $allExecutors;
                            } else {
                                // Only show current employee if they can execute
                                if ($currentEmployeeId && isset($allExecutors[$currentEmployeeId])) {
                                    $suitableExecutors = [$currentEmployeeId => $allExecutors[$currentEmployeeId]];
                                }
                            }
                        }

                        // Pre-select current employee if they can execute
                        $defaultExecutor = null;
                        if ($currentEmployeeId && isset($suitableExecutors[$currentEmployeeId])) {
                            $defaultExecutor = $currentEmployeeId;
                        }

                        // Helper text based on permissions
                        $helperText = 'No employees with execute permission configured for this event type';
                        if (! empty($suitableExecutors)) {
                            if ($canPlanForOthers) {
                                $helperText = 'You can assign this to any employee with execute permission';
                            } else {
                                $helperText = 'You can only assign this to yourself (need "can_plan_for_others" permission to assign to others)';
                            }
                        }

                        return [
                            Forms\Components\DateTimePicker::make('planned_date')
                                ->label('Planned Date')
                                ->required()
                                ->default(now())
                                ->helperText('Setting a planned date will change the status to "Scheduled"'),
                            Forms\Components\Select::make('executor_employee_id')
                                ->label('Executor (optional)')
                                ->placeholder('Not yet assigned')
                                ->options($suitableExecutors)
                                ->default($defaultExecutor)
                                ->searchable()
                                ->helperText($helperText),
                            Forms\Components\Textarea::make('notes')
                                ->label('Planning Notes (optional)')
                                ->rows(3)
                                ->placeholder('Add notes about the planning...'),
                        ];
                    })
                    ->action(function (array $data, $record) {
                        $updateData = [
                            'planned_date' => $data['planned_date'],
                            'status' => 'scheduled',
                        ];

                        if (! empty($data['executor_employee_id'])) {
                            $updateData['executor_employee_id'] = $data['executor_employee_id'];
                        }

                        if (! empty($data['notes'])) {
                            $updateData['notes'] = ($record->notes ?? '').
                                ($record->notes ? "\n\n" : '').
                                '[Planning] '.$data['notes'];
                        }

                        $record->update($updateData);
                    })
                    ->visible(function ($record) {
                        // Only show if status is allocated
                        if ($record->status !== 'allocated') {
                            return false;
                        }

                        // Check if current user has permission to plan this event type
                        $user = auth()->user();
                        if (! $user || ! $user->employee_id) {
                            return false;
                        }

                        $employee = Employee::find($user->employee_id);
                        if (! $employee) {
                            return false;
                        }

                        $functionIds = $employee->functionAssignments()->pluck('employee_function_id')->toArray();
                        if (empty($functionIds)) {
                            return false;
                        }

                        $eventTypeId = $record->monitoringEvent->monitoring_event_type_id;

                        // Check if user has can_plan permission for this event type
                        return \App\Models\FunctionMonitoringEventTypePermission::whereIn('employee_function_id', $functionIds)
                            ->where('monitoring_event_type_id', $eventTypeId)
                            ->where('can_plan', true)
                            ->exists();
                    })
                    ->modalWidth('md'),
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
                    ->form(fn ($record) => static::buildExecutionForm($record))
                    ->fillForm(fn ($record): array => static::getExecutionFormData($record))
                    ->action(function (array $data, $record, Actions\Action $action) {
                        $livewire = $action->getLivewire();
                        $isDraft = $livewire->draftMode ?? false;

                        \Log::info('💾 Execute action RAW data', [
                            'data_keys' => array_keys($data),
                            'criteria_isset' => isset($data['criteria']),
                            'criteria_raw' => $data['criteria'] ?? null,
                        ]);

                        // Convert flat array to nested array for criteria
                        // Filament sends: criteria.0.name, criteria.0.code, etc.
                        // We need: criteria[0][name], criteria[0][code], etc.
                        $convertedCriteria = [];
                        foreach ($data as $key => $value) {
                            if (preg_match('/^criteria\.(\d+)\.(.+)$/', $key, $matches)) {
                                $index = (int) $matches[1];
                                $field = $matches[2];
                                $convertedCriteria[$index][$field] = $value;
                                unset($data[$key]);
                            }
                        }

                        if (! empty($convertedCriteria)) {
                            $data['criteria'] = $convertedCriteria;
                        }

                        \Log::info('💾 Execute action CONVERTED', [
                            'has_criteria' => isset($data['criteria']),
                            'criteria_count' => isset($data['criteria']) ? count($data['criteria']) : 0,
                            'first_criterion' => isset($data['criteria'][0]) ? $data['criteria'][0] : null,
                        ]);

                        // Save the execution
                        static::saveEventExecution($data, $record, ! $isDraft);

                        \Log::info('💾 After saveEventExecution', ['isDraft' => $isDraft]);

                        if ($isDraft) {
                            \Log::info('💾 isDraft is TRUE - sending notification');

                            \Filament\Notifications\Notification::make()
                                ->success()
                                ->title(Translation::getTranslation('railsky.notifications.draft_saved', 'Entwurf gespeichert'))
                                ->body('Der aktuelle Stand wurde gespeichert.')
                                ->send();

                            \Log::info('💾 Notification sent');

                            // Reset flag and keep modal open
                            $livewire->draftMode = false;

                            \Log::info('💾 Calling halt()');
                            $action->halt();
                            \Log::info('💾 After halt()');
                        } else {
                            \Log::info('💾 isDraft is FALSE - completing event');
                        }
                    })
                    ->modalSubmitActionLabel(Translation::getTranslation('railsky.actions.complete_event', 'Event abschließen'))
                    ->successNotificationTitle(Translation::getTranslation('railsky.notifications.event_completed', 'Event abgeschlossen'))
                    ->extraModalFooterActions([
                        Actions\Action::make('save_draft')
                            ->label(Translation::getTranslation('railsky.actions.save_draft', 'Entwurf speichern'))
                            ->color('gray')
                            ->action(function (Actions\Action $action) {
                                \Log::info('🔍 save_draft action clicked');

                                // Get the livewire component
                                $livewire = $action->getLivewire();

                                // Set a flag that we're saving as draft
                                $livewire->draftMode = true;

                                \Log::info('🔍 Set draftMode flag', ['draftMode' => $livewire->draftMode]);

                                // Use Livewire js() to execute JavaScript after the Livewire update
                                $livewire->js('
                                    setTimeout(() => {
                                        // Find all modals
                                        const allModals = document.querySelectorAll("[role=dialog]");
                                        console.log("All modals:", allModals.length);

                                        // Find the visible modal (the action modal should have display: block)
                                        let actionModal = null;
                                        allModals.forEach((modal, i) => {
                                            const isVisible = modal.style.display !== "none";
                                            console.log(`Modal ${i}:`, modal.id, "visible:", isVisible);
                                            if (isVisible && modal.id !== "database-notifications") {
                                                actionModal = modal;
                                            }
                                        });

                                        if (!actionModal) {
                                            console.error("Action modal not found");
                                            return;
                                        }

                                        console.log("Action modal:", actionModal);

                                        const allButtons = actionModal.querySelectorAll("button");
                                        console.log("All buttons in action modal:", allButtons.length);
                                        allButtons.forEach((btn, i) => {
                                            console.log(`Button ${i}:`, btn.textContent.trim(), "type:", btn.type);
                                        });

                                        // Try to find the submit button by text content
                                        let submitBtn = Array.from(allButtons).find(btn => btn.textContent.includes("Event abschließen"));
                                        console.log("Submit button by text:", submitBtn);

                                        if (submitBtn) {
                                            console.log("Clicking submit button!");
                                            submitBtn.click();
                                        } else {
                                            console.error("Submit button not found!");
                                        }
                                    }, 100);
                                ');
                            }),
                    ])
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
     * Build execution form (shared between save_draft and execute actions)
     */
    protected static function buildExecutionForm($record): array
    {
        $monitoringEvent = $record->monitoringEvent;
        $evaluationCriteria = $monitoringEvent->evaluation_criteria ?? [];

        // Load existing criteria results for pre-filling
        $existingCriteria = \DB::connection('tenant')
            ->table('monitoring_event_criteria_results')
            ->where('employee_monitoring_event_execution_id', $record->id)
            ->get();

        $criteriaByCode = $existingCriteria->keyBy('criteria_code');

        // Sort criteria by order field
        if (! empty($evaluationCriteria)) {
            usort($evaluationCriteria, function ($a, $b) {
                $orderA = $a['order'] ?? 999;
                $orderB = $b['order'] ?? 999;

                return $orderA <=> $orderB;
            });
        }

        // Show current executor info
        $currentUser = auth()->user();
        $currentEmployeeName = $currentUser->employee?->full_name ?? $currentUser->name;

        $formFields = [
            Section::make(Translation::getTranslation('railsky.sections.execution_details', 'Durchführungsdetails'))
                ->schema([
                    Forms\Components\Placeholder::make('executor_info')
                        ->label(Translation::getTranslation('railsky.labels.executor', 'Durchführender'))
                        ->content($currentEmployeeName),
                    Forms\Components\TextInput::make('location')
                        ->label(Translation::getTranslation('railsky.labels.location', 'Ort'))
                        ->default($record->location)
                        ->helperText(Translation::getTranslation('railsky.help.required_for_completion', 'Erforderlich zum Abschließen')),
                    Forms\Components\DateTimePicker::make('executed_at')
                        ->label(Translation::getTranslation('railsky.labels.executed_at', 'Ausgeführt am'))
                        ->default($record->executed_at ?? now())
                        ->helperText(Translation::getTranslation('railsky.help.required_for_completion', 'Erforderlich zum Abschließen')),
                ])->columns(2),
        ];

        // Add evaluation criteria fields if available
        if (! empty($evaluationCriteria)) {
            $criteriaFields = [];
            foreach ($evaluationCriteria as $index => $criterion) {
                $type = $criterion['type'] ?? 'score';
                $criteriaCode = $criterion['code'] ?? '';
                $existingResult = $criteriaByCode->get($criteriaCode);

                $defaultValue = null;
                if ($existingResult) {
                    // Decode additional_data if it's JSON string
                    $additionalData = [];
                    if (isset($existingResult->additional_data) && is_string($existingResult->additional_data)) {
                        $additionalData = json_decode($existingResult->additional_data, true) ?? [];
                    }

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
                            ->default($defaultValue)
                            ->required($isRequired)
                            ->helperText(Translation::getTranslation('railsky.help.max_score', 'Max').': '.($criterion['max_score'] ?? 10));
                        break;

                    case 'likert':
                        $likertScale = $criterion['likert_scale'] ?? '5';
                        $likertOptions = self::getLikertOptions($likertScale);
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
                        // Signature field - stored as base64 in additional_data
                        $hasExistingSignature = ! empty($defaultValue);

                        if ($hasExistingSignature) {
                            // Show existing signature as image
                            $fieldSchema[] = Forms\Components\Placeholder::make("criteria.{$index}.existing_signature")
                                ->label(Translation::getTranslation('railsky.labels.existing_signature', 'Vorhandene Unterschrift'))
                                ->content(new \Illuminate\Support\HtmlString(
                                    '<img src="data:image/png;base64,'.$defaultValue.'" style="max-width: 300px; border: 1px solid #ccc; padding: 5px;" />'
                                ));
                        }

                        $fieldSchema[] = Forms\Components\Textarea::make("criteria.{$index}.text_value")
                            ->label(Translation::getTranslation('railsky.labels.signature_note', 'Unterschrift (nur in Mobile App möglich)'))
                            ->disabled()
                            ->default($hasExistingSignature ? Translation::getTranslation('railsky.messages.signature_provided', 'Unterschrift wurde in der Mobile App erfasst') : Translation::getTranslation('railsky.messages.signature_pending', 'Unterschrift muss in Mobile App erfasst werden'))
                            ->rows(2)
                            ->helperText(Translation::getTranslation('railsky.help.signature_mobile_only', 'Unterschriften können nur in der Mobile App erfasst werden'));
                        break;
                }

                $criteriaFields[] = Grid::make(count($fieldSchema))
                    ->schema($fieldSchema);

                // Store criterion metadata for later use
                $criteriaFields[] = Forms\Components\Hidden::make("criteria.{$index}.name")
                    ->default($criterion['name'] ?? '')
                    ->dehydrated(true);
                $criteriaFields[] = Forms\Components\Hidden::make("criteria.{$index}.code")
                    ->default($criterion['code'] ?? '')
                    ->dehydrated(true);
                $criteriaFields[] = Forms\Components\Hidden::make("criteria.{$index}.type")
                    ->default($type)
                    ->dehydrated(true);
                if ($type === 'score') {
                    $criteriaFields[] = Forms\Components\Hidden::make("criteria.{$index}.max_score")
                        ->default($criterion['max_score'] ?? 10)
                        ->dehydrated(true);
                }
            }

            $formFields[] = Section::make(Translation::getTranslation('railsky.sections.evaluation_criteria', 'Bewertungskriterien'))
                ->schema($criteriaFields)
                ->collapsible();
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
            ->default($record->observations)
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
            ->default($record->recommendations)
            ->rows(3);

        $formFields[] = Section::make(Translation::getTranslation('railsky.sections.observations_recommendations', 'Beobachtungen & Empfehlungen'))
            ->schema(array_merge(
                $observationSchema,
                $recommendationSchema,
                [
                    Forms\Components\Textarea::make('notes')
                        ->label(Translation::getTranslation('railsky.labels.notes', 'Notizen'))
                        ->default($record->notes)
                        ->rows(3)
                        ->columnSpanFull(),
                ]
            ))
            ->columns(2)
            ->collapsible();

        return $formFields;
    }

    /**
     * Save event execution (draft or complete)
     */
    protected static function saveEventExecution(array $data, $record, bool $isComplete): void
    {
        \Log::info('💾 saveEventExecution called', [
            'execution_id' => $record->id,
            'is_complete' => $isComplete,
            'criteria_count' => isset($data['criteria']) ? count($data['criteria']) : 0,
            'criteria_keys' => isset($data['criteria']) ? array_keys($data['criteria']) : [],
        ]);

        // Get current user's employee_id
        $currentUser = auth()->user();
        $currentEmployeeId = $currentUser->employee_id ?? null;

        // Get evaluation criteria from MonitoringEvent to get metadata
        $monitoringEvent = $record->monitoringEvent;
        $evaluationCriteria = $monitoringEvent->evaluation_criteria ?? [];

        // Process criteria results
        $criteriaData = $data['criteria'] ?? [];
        $totalScore = 0;
        $totalMaxScore = 0;
        $overallScore = null;

        // Delete existing criteria results for this execution
        MonitoringEventCriteriaResult::where('employee_monitoring_event_execution_id', $record->id)->delete();

        // Save new criteria results
        if (! empty($criteriaData)) {
            foreach ($criteriaData as $index => $criterionData) {
                // Get metadata from evaluationCriteria by index
                $criterionMeta = $evaluationCriteria[$index] ?? [];

                \Log::info('💾 Processing criterion', [
                    'index' => $index,
                    'criterion_data' => $criterionData,
                    'criterion_meta' => $criterionMeta,
                ]);

                $type = $criterionMeta['type'] ?? $criterionData['type'] ?? 'score';
                $resultData = [
                    'employee_monitoring_event_execution_id' => $record->id,
                    'criteria_name' => $criterionMeta['name'] ?? $criterionData['name'] ?? '',
                    'criteria_code' => $criterionMeta['code'] ?? $criterionData['code'] ?? '',
                    'criteria_type' => $type,
                ];

                // Store value based on type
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
            'observations' => $data['observations'] ?? null,
            'recommendations' => $data['recommendations'] ?? null,
            'notes' => $data['notes'] ?? null,
            'overall_score' => $overallScore,
        ];

        // Set executor to current user's employee_id
        if ($currentEmployeeId) {
            $updateData['executor_employee_id'] = $currentEmployeeId;
        }

        // Add optional fields if provided
        if (isset($data['location'])) {
            $updateData['location'] = $data['location'];
        }
        if (isset($data['executed_at'])) {
            $updateData['executed_at'] = $data['executed_at'];
        }

        // If completing, set status to completed and set completed_at
        if ($isComplete) {
            $updateData['status'] = 'completed';
            $updateData['completed_at'] = now();
        } else {
            // If saving draft, set status to in_progress
            $updateData['status'] = 'in_progress';
        }

        $record->update($updateData);

        // Always touch updated_at for sync purposes (even if no fields changed)
        $record->touch();

        \Log::info('💾 Execution updated', [
            'execution_id' => $record->id,
            'updated_at' => $record->updated_at->toIso8601String(),
        ]);
    }

    /**
     * Get form data for execution form (pre-fill with existing data)
     */
    protected static function getExecutionFormData($record): array
    {
        // Pre-fill form with existing data
        $formData = [
            'executor_employee_id' => $record->executor_employee_id,
            'location' => $record->location,
            'executed_at' => $record->executed_at ?? now(),
            'status' => $record->status === 'in_progress' ? 'in_progress' : 'completed',
            'observations' => $record->observations,
            'recommendations' => $record->recommendations,
            'notes' => $record->notes,
        ];

        // Load existing criteria results
        $existingCriteria = MonitoringEventCriteriaResult::where('employee_monitoring_event_execution_id', $record->id)->get();
        $criteriaByCode = $existingCriteria->keyBy('criteria_code');

        \Log::info('getExecutionFormData: Loading criteria for execution', [
            'execution_id' => $record->id,
            'existing_criteria_count' => $existingCriteria->count(),
            'criteria_codes' => $criteriaByCode->keys()->toArray(),
        ]);

        // Map criteria results to form fields
        $evaluationCriteria = $record->monitoringEvent->evaluation_criteria ?? [];
        foreach ($evaluationCriteria as $index => $criterion) {
            $criteriaCode = $criterion['code'] ?? '';

            // Always set metadata fields (even if no result exists yet)
            $formData["criteria.{$index}.name"] = $criterion['name'] ?? $criteriaCode;
            $formData["criteria.{$index}.code"] = $criteriaCode;
            $formData["criteria.{$index}.type"] = $criterion['type'] ?? 'text';

            if (isset($criteriaByCode[$criteriaCode])) {
                $result = $criteriaByCode[$criteriaCode];

                // Set value based on type
                switch ($result->criteria_type) {
                    case 'score':
                        $formData["criteria.{$index}.score"] = $result->score;
                        $formData["criteria.{$index}.max_score"] = $result->max_score;
                        \Log::info('📝 Setting score field', [
                            'index' => $index,
                            'code' => $criteriaCode,
                            'score' => $result->score,
                            'max_score' => $result->max_score,
                        ]);
                        break;
                    case 'timestamp':
                        $formData["criteria.{$index}.timestamp_value"] = $result->timestamp_value;
                        break;
                    case 'checkbox':
                        $formData["criteria.{$index}.boolean_value"] = $result->boolean_value;
                        break;
                    case 'checkbox_group':
                    case 'select_with_note':
                        $additionalData = $result->additional_data ?? [];
                        $formData["criteria.{$index}.checkbox_group_value"] = $additionalData['selected_options'] ?? [];
                        \Log::info('📝 Setting checkbox_group field', [
                            'index' => $index,
                            'code' => $criteriaCode,
                            'additional_data' => $additionalData,
                            'selected_options' => $additionalData['selected_options'] ?? [],
                        ]);
                        if ($result->criteria_type === 'select_with_note') {
                            $formData["criteria.{$index}.note_value"] = $result->note_value;
                        }
                        break;
                    default:
                        $formData["criteria.{$index}.text_value"] = $result->text_value;
                        \Log::info('📝 Setting text_value field (default case)', [
                            'index' => $index,
                            'code' => $criteriaCode,
                            'type' => $result->criteria_type,
                            'text_value' => $result->text_value,
                        ]);
                        break;
                }
            }
        }

        // Convert dot-notation to nested arrays for Filament
        // criteria.0.score -> criteria[0][score]
        $convertedFormData = [];
        $criteriaData = [];

        foreach ($formData as $key => $value) {
            if (preg_match('/^criteria\.(\d+)\.(.+)$/', $key, $matches)) {
                $index = (int) $matches[1];
                $field = $matches[2];
                $criteriaData[$index][$field] = $value;
            } else {
                $convertedFormData[$key] = $value;
            }
        }

        if (! empty($criteriaData)) {
            $convertedFormData['criteria'] = $criteriaData;
        }

        \Log::info('📦 Final formData CONVERTED', [
            'has_criteria' => isset($convertedFormData['criteria']),
            'criteria_count' => isset($convertedFormData['criteria']) ? count($convertedFormData['criteria']) : 0,
            'first_criterion' => isset($convertedFormData['criteria'][0]) ? $convertedFormData['criteria'][0] : null,
        ]);

        return $convertedFormData;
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
