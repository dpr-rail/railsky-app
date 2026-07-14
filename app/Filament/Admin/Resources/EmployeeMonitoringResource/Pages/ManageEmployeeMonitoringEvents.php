<?php

namespace App\Filament\Admin\Resources\EmployeeMonitoringResource\Pages;

use App\Filament\Admin\Resources\EmployeeMonitoringResource;
use App\Models\Employee;
use App\Models\MonitoringEvent;
use App\Models\MonitoringEventCriteriaResult;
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
                    ->title(__('railsky.notifications.no_data'))
                    ->body(__('railsky.messages.form_data_not_readable'))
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
                ->title(__('railsky.notifications.draft_saved'))
                ->body(__('railsky.messages.current_state_saved'))
                ->send();

        } catch (\Exception $e) {
            \Log::error('❌ saveDraftExecution failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            \Filament\Notifications\Notification::make()
                ->danger()
                ->title(__('railsky.notifications.error'))
                ->body($e->getMessage())
                ->send();
        }
    }

    public function getTitle(): string
    {
        return __('railsky.pages.manage_employee_monitoring_events.title', [
            'name' => "{$this->getOwnerRecord()->employee->first_name} {$this->getOwnerRecord()->employee->last_name}",
        ]);
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.tabs.employee.events');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('due_date')
                    ->label(__('railsky.labels.due_date'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('window_start_date')
                    ->label(__('railsky.labels.window_start'))
                    ->date()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('window_end_date')
                    ->label(__('railsky.labels.window_end'))
                    ->date()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('event_type')
                    ->label(__('railsky.labels.event_type'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label(__('railsky.labels.event_name'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('railsky.fields.status'))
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
                    ->label(__('railsky.fields.planned_date'))
                    ->date()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('executed_at')
                    ->label(__('railsky.labels.executed_at'))
                    ->dateTime()
                    ->placeholder('-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('completed_at')
                    ->label(__('railsky.labels.completed_at'))
                    ->dateTime()
                    ->placeholder('-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('overall_score')
                    ->label(__('railsky.labels.score'))
                    ->numeric(decimalPlaces: 1)
                    ->placeholder('-'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'allocated' => __('railsky.status.allocated'),
                        'scheduled' => __('railsky.status.scheduled'),
                        'in_progress' => __('railsky.status.in_progress'),
                        'completed' => __('railsky.status.completed'),
                        'cancelled' => __('railsky.status.cancelled'),
                        'overdue' => __('railsky.status.overdue'),
                    ]),
                Tables\Filters\SelectFilter::make('event_type')
                    ->label(__('railsky.labels.event_type')),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->label(__('railsky.actions.add_event'))
                    ->form([
                        Forms\Components\Select::make('monitoring_event_id')
                            ->label(__('railsky.labels.event_template'))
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
                            ->label(__('railsky.labels.event_type'))
                            ->disabled(),
                        Forms\Components\TextInput::make('name')
                            ->label(__('railsky.labels.event_name'))
                            ->required(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label(__('railsky.labels.due_date'))
                            ->required(),
                        Forms\Components\DatePicker::make('window_start_date')
                            ->label(__('railsky.labels.window_start')),
                        Forms\Components\DatePicker::make('window_end_date')
                            ->label(__('railsky.labels.window_end')),
                        Forms\Components\Select::make('status')
                            ->label(__('railsky.fields.status'))
                            ->options([
                                'allocated' => __('railsky.status.allocated'),
                                'scheduled' => __('railsky.status.scheduled'),
                                'in_progress' => __('railsky.status.in_progress'),
                                'completed' => __('railsky.status.completed'),
                                'cancelled' => __('railsky.status.cancelled'),
                            ])
                            ->default('allocated'),
                        Forms\Components\Textarea::make('notes')
                            ->label(__('railsky.labels.notes'))
                            ->rows(3),
                    ])
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['employee_monitoring_id'] = $this->getOwnerRecord()->id;

                        return $data;
                    }),
            ])
            ->recordActions([
                Actions\Action::make('schedule')
                    ->label(__('railsky.actions.schedule_event'))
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
                        $helperText = __('railsky.help.no_execute_permission_employees');
                        if (! empty($suitableExecutors)) {
                            if ($canPlanForOthers) {
                                $helperText = __('railsky.help.can_assign_any_executor');
                            } else {
                                $helperText = __('railsky.help.can_assign_self_only');
                            }
                        }

                        return [
                            Forms\Components\DateTimePicker::make('planned_date')
                                ->label(__('railsky.fields.planned_date'))
                                ->required()
                                ->default(now())
                                ->helperText(t('railsky.help.planned_date_changes_status')),
                            Forms\Components\Select::make('executor_employee_id')
                                ->label(__('railsky.labels.executor_optional'))
                                ->placeholder(__('railsky.placeholders.not_yet_assigned'))
                                ->options($suitableExecutors)
                                ->default($defaultExecutor)
                                ->searchable()
                                ->helperText($helperText),
                            Forms\Components\Textarea::make('notes')
                                ->label(__('railsky.labels.planning_notes_optional'))
                                ->rows(3)
                                ->placeholder(__('railsky.placeholders.add_planning_notes')),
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
                            ->label(__('railsky.labels.event_name'))
                            ->required(),
                        Forms\Components\TextInput::make('event_type')
                            ->label(__('railsky.labels.event_type'))
                            ->required(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label(__('railsky.labels.due_date'))
                            ->required(),
                        Forms\Components\DatePicker::make('window_start_date')
                            ->label(__('railsky.labels.window_start')),
                        Forms\Components\DatePicker::make('window_end_date')
                            ->label(__('railsky.labels.window_end')),
                        Forms\Components\DateTimePicker::make('planned_date')
                            ->label(__('railsky.fields.planned_date'))
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                // Automatically change status from 'allocated' to 'scheduled' when planned_date is set
                                if ($state && $get('status') === 'allocated') {
                                    $set('status', 'scheduled');
                                }
                            }),
                        Forms\Components\Select::make('status')
                            ->label(__('railsky.fields.status'))
                            ->options([
                                'allocated' => __('railsky.status.allocated'),
                                'scheduled' => __('railsky.status.scheduled'),
                                'in_progress' => __('railsky.status.in_progress'),
                                'completed' => __('railsky.status.completed'),
                                'cancelled' => __('railsky.status.cancelled'),
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('score')
                            ->label(__('railsky.labels.score'))
                            ->numeric()
                            ->step(0.1)
                            ->visible(fn ($get) => $get('status') === 'completed'),
                        Forms\Components\Textarea::make('observations')
                            ->label(__('railsky.labels.observations'))
                            ->rows(4)
                            ->visible(fn ($get) => in_array($get('status'), ['completed', 'in_progress'])),
                        Forms\Components\Textarea::make('recommendations')
                            ->label(__('railsky.labels.recommendations'))
                            ->rows(3)
                            ->visible(fn ($get) => $get('status') === 'completed'),
                        Forms\Components\Textarea::make('notes')
                            ->label(__('railsky.labels.notes'))
                            ->rows(3),
                    ]),
                Actions\Action::make('execute')
                    ->label(__('railsky.actions.execute_event'))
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
                                ->title(__('railsky.notifications.draft_saved'))
                                ->body(__('railsky.notifications.draft_saved_body'))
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
                    ->modalSubmitActionLabel(__('railsky.actions.complete_event'))
                    ->successNotificationTitle(__('railsky.notifications.event_completed'))
                    ->extraModalFooterActions([
                        Actions\Action::make('save_draft')
                            ->label(__('railsky.actions.save_draft'))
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
                                        let submitBtn = Array.from(allButtons).find(btn => btn.textContent.includes("'.__('railsky.actions.complete_event').'"));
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
                    ->label(__('railsky.actions.substitute_event'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->form([
                        Forms\Components\Select::make('new_monitoring_event_id')
                            ->label(__('railsky.labels.new_event_template'))
                            ->options(function () {
                                return MonitoringEvent::where('monitoring_cycle_id', $this->getOwnerRecord()->monitoring_cycle_id)
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->required(),
                        Forms\Components\Textarea::make('substitution_reason')
                            ->label(__('railsky.labels.substitution_reason'))
                            ->required()
                            ->placeholder(__('railsky.placeholders.substitution_reason_example')),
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
                ->label(__('railsky.actions.view_timeline'))
                ->icon('heroicon-o-chart-bar')
                ->color('info')
                ->url(fn (): string => static::getResource()::getUrl('timeline', ['record' => $this->getOwnerRecord()->id])),
            Actions\Action::make('back')
                ->label(__('railsky.actions.back_to_monitoring'))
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
            Section::make(__('railsky.sections.execution_details'))
                ->schema([
                    Forms\Components\Placeholder::make('executor_info')
                        ->label(__('railsky.labels.executor'))
                        ->content($currentEmployeeName),
                    Forms\Components\TextInput::make('location')
                        ->label(__('railsky.labels.location'))
                        ->default($record->location)
                        ->helperText(t('railsky.help.required_for_completion')),
                    Forms\Components\DateTimePicker::make('executed_at')
                        ->label(__('railsky.labels.executed_at'))
                        ->default($record->executed_at ?? now())
                        ->helperText(t('railsky.help.required_for_completion')),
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
                    ->label(__('railsky.labels.criterion'))
                    ->content($criterion['name'] ?? '');

                // Build field based on type
                $isRequired = $criterion['required'] ?? true;

                switch ($type) {
                    case 'score':
                        $fieldSchema[] = Forms\Components\TextInput::make("criteria.{$index}.score")
                            ->label(__('railsky.labels.score'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue($criterion['max_score'] ?? 10)
                            ->default($defaultValue)
                            ->required($isRequired)
                            ->helperText(t('railsky.help.max_score').': '.($criterion['max_score'] ?? 10));
                        break;

                    case 'likert':
                        $likertScale = $criterion['likert_scale'] ?? '5';
                        $likertOptions = self::getLikertOptions($likertScale);
                        $fieldSchema[] = Forms\Components\Radio::make("criteria.{$index}.text_value")
                            ->label(__('railsky.labels.rating'))
                            ->options($likertOptions)
                            ->default($defaultValue)
                            ->required($isRequired)
                            ->inline(count($likertOptions) <= 5);
                        break;

                    case 'timestamp':
                        $fieldSchema[] = Forms\Components\DateTimePicker::make("criteria.{$index}.timestamp_value")
                            ->label(__('railsky.labels.timestamp'))
                            ->default($defaultValue ?? now())
                            ->required($isRequired);
                        break;

                    case 'checkbox':
                        $fieldSchema[] = Forms\Components\Checkbox::make("criteria.{$index}.boolean_value")
                            ->label(__('railsky.labels.value'))
                            ->default($defaultValue ?? false)
                            ->required($isRequired);
                        break;

                    case 'checkbox_group':
                        $options = $criterion['options'] ?? [];
                        $fieldSchema[] = Forms\Components\CheckboxList::make("criteria.{$index}.checkbox_group_value")
                            ->label(__('railsky.labels.options'))
                            ->options(array_combine($options, $options))
                            ->default($defaultValue ?? [])
                            ->required($isRequired);
                        break;

                    case 'select':
                        $options = $criterion['options'] ?? [];
                        $fieldSchema[] = Forms\Components\Select::make("criteria.{$index}.text_value")
                            ->label(__('railsky.labels.selection'))
                            ->options(array_combine($options, $options))
                            ->default($defaultValue)
                            ->required($isRequired);
                        break;

                    case 'radio_group':
                        $options = $criterion['options'] ?? [];
                        $fieldSchema[] = Forms\Components\Radio::make("criteria.{$index}.text_value")
                            ->label(__('railsky.labels.selection'))
                            ->options(array_combine($options, $options))
                            ->default($defaultValue)
                            ->required($isRequired);
                        break;

                    case 'text':
                        $fieldSchema[] = Forms\Components\Textarea::make("criteria.{$index}.text_value")
                            ->label(__('railsky.labels.text'))
                            ->rows(2)
                            ->default($defaultValue)
                            ->required($isRequired);
                        break;

                    case 'select_with_note':
                        $options = $criterion['options'] ?? [];
                        $noteValue = $existingResult->note_value ?? null;
                        $fieldSchema[] = Forms\Components\CheckboxList::make("criteria.{$index}.checkbox_group_value")
                            ->label(__('railsky.labels.selection'))
                            ->options(array_combine($options, $options))
                            ->default($defaultValue ?? [])
                            ->required($isRequired);
                        $fieldSchema[] = Forms\Components\Textarea::make("criteria.{$index}.note_value")
                            ->label(__('railsky.labels.note'))
                            ->default($noteValue)
                            ->rows(1);
                        break;

                    case 'signature':
                        // Signature field - stored as base64 in additional_data
                        $hasExistingSignature = ! empty($defaultValue);

                        if ($hasExistingSignature) {
                            // Show existing signature as image
                            $fieldSchema[] = Forms\Components\Placeholder::make("criteria.{$index}.existing_signature")
                                ->label(__('railsky.labels.existing_signature'))
                                ->content(new \Illuminate\Support\HtmlString(
                                    '<img src="data:image/png;base64,'.$defaultValue.'" style="max-width: 300px; border: 1px solid #ccc; padding: 5px;" />'
                                ));
                        }

                        $fieldSchema[] = Forms\Components\Textarea::make("criteria.{$index}.text_value")
                            ->label(__('railsky.labels.signature_note'))
                            ->disabled()
                            ->default($hasExistingSignature ? __('railsky.messages.signature_provided') : __('railsky.messages.signature_pending'))
                            ->rows(2)
                            ->helperText(t('railsky.help.signature_mobile_only'));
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

            $formFields[] = Section::make(__('railsky.sections.evaluation_criteria'))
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
                ->label(__('railsky.labels.insert_template'))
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
            ->label(__('railsky.labels.observations'))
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
                ->label(__('railsky.labels.insert_template'))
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
            ->label(__('railsky.labels.recommendations'))
            ->default($record->recommendations)
            ->rows(3);

        $formFields[] = Section::make(__('railsky.sections.observations_recommendations'))
            ->schema(array_merge(
                $observationSchema,
                $recommendationSchema,
                [
                    Forms\Components\Textarea::make('notes')
                        ->label(__('railsky.labels.notes'))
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
