<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\DrivingLicense;
use App\Models\Employee;
use App\Models\EmployeeDivisionAssignment;
use App\Models\EmployeeFunctionAssignment;
use App\Services\EmployeeFieldConfigService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class EmployeeOnboardingWizard extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms, HasModuleAccess;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?string $navigationLabel = null;

    protected static ?string $title = null;

    public static function getNavigationLabel(): string
    {
        return __('onboarding.wizard.title');
    }

    public function getHeading(): string
    {
        return __('onboarding.wizard.subtitle');
    }

    public function getView(): string
    {
        return 'filament.admin.pages.employee-onboarding-wizard';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return current_module_context() === 'personnel';
    }

    protected static ?int $navigationSort = 10;

    public ?array $data = [];

    public $employee = null;

    // Division assignment properties
    public $division_start_date;

    public $division_fte = '1.00';

    public $division_is_primary = true;

    public function mount(): void
    {
        // Set initial defaults for non-employee fields (division/function assignment fields)
        // Employee fields get their defaults from EmployeeFieldConfigService
        $defaults = [
            'start_date' => now()->format('Y-m-d'),
            'is_primary' => true,
            'fte' => null,
            'function_assigned_at' => now()->format('Y-m-d'),
            'function_is_primary' => true,
            'function_is_active' => true,
        ];

        $this->form->fill($defaults);
    }

    public function getFormStatePath(): ?string
    {
        return 'data';
    }

    public function mutateFormDataBeforeValidation(array $data): array
    {
        // FileUpload components require arrays, not strings
        // Convert any string values for passport_photo to arrays
        if (isset($data['employee']['passport_photo']) && is_string($data['employee']['passport_photo'])) {
            if ($data['employee']['passport_photo']) {
                $data['employee']['passport_photo'] = [$data['employee']['passport_photo']];
            } else {
                $data['employee']['passport_photo'] = null;
            }
        }

        return $data;
    }

    public function mutateFormDataBeforeSave(array $data): array
    {
        // Convert ALL FileUpload arrays back to strings for database storage
        if (isset($data['employee']) && is_array($data['employee'])) {
            foreach ($data['employee'] as $key => $value) {
                // Check if this is a FileUpload field (array with file paths)
                if (is_array($value) &&
                    (str_contains($key, 'photo') ||
                     str_contains($key, 'document') ||
                     str_contains($key, 'file') ||
                     str_contains($key, 'image') ||
                     str_contains($key, 'attachment'))) {

                    // Convert array to string (take first element)
                    $data['employee'][$key] = $value[0] ?? null;
                }
            }
        }

        return $data;
    }

    public function updated($property, $value)
    {
        // Fix FileUpload fields that might be strings instead of arrays
        if (str_contains($property, 'passport_photo')) {
            if (isset($this->data['employee']['passport_photo']) && is_string($this->data['employee']['passport_photo'])) {
                if ($this->data['employee']['passport_photo']) {
                    $this->data['employee']['passport_photo'] = [$this->data['employee']['passport_photo']];
                } else {
                    $this->data['employee']['passport_photo'] = null;
                }
            }
        }

        // Debug output
        if (str_contains($property, 'division_assignments')) {
            logger()->info('Updated property: '.$property.' with value: ', $this->data);
        }
    }

    public function hydrate()
    {
        // Ensure all FileUpload fields in employee data are arrays, not strings
        // This prevents "foreach() argument must be of type array|object, string given" errors
        if (isset($this->data['employee']) && is_array($this->data['employee'])) {
            foreach ($this->data['employee'] as $key => $value) {
                // Check if this looks like a file field (contains 'photo', 'document', 'file', 'image', 'attachment')
                if (is_string($value) &&
                    (str_contains($key, 'photo') ||
                     str_contains($key, 'document') ||
                     str_contains($key, 'file') ||
                     str_contains($key, 'image') ||
                     str_contains($key, 'attachment'))) {

                    // Convert string to array for FileUpload component
                    if ($value) {
                        $this->data['employee'][$key] = [$value];
                    } else {
                        $this->data['employee'][$key] = null;
                    }
                }
            }
        }
    }

    protected function getFormSchema(): array
    {
        $steps = [
            Step::make('employee_data')
                ->label(__('onboarding.sections.employee_basic_data.title'))
                ->description(__('onboarding.sections.employee_basic_data.description'))
                ->schema($this->getEmployeeCreationSchema())
                ->columns(2),

            Step::make('division_assignments')
                ->label(__('onboarding.sections.division_assignments.title'))
                ->description(__('onboarding.sections.division_assignments.description'))
                ->schema($this->getDivisionAssignmentSchema())
                ->columns(1),

            Step::make('function_assignment')
                ->label(__('onboarding.sections.function_assignment.title'))
                ->description(__('onboarding.sections.function_assignment.description'))
                ->schema($this->getFunctionAssignmentSchema())
                ->columns(2),

            Step::make('qualifications')
                ->label(__('onboarding.sections.qualifications.title'))
                ->description(__('onboarding.sections.qualifications.description'))
                ->schema($this->getQualificationSchema())
                ->columns(2),

            Step::make('language_skills')
                ->label(__('onboarding.sections.language_skills.title').' (Optional)')
                ->description(__('onboarding.sections.language_skills.description'))
                ->schema($this->getLanguageSkillsSchema())
                ->columns(2),

            Step::make('medical_examinations')
                ->label(__('onboarding.sections.medical_examinations.title'))
                ->description(__('onboarding.sections.medical_examinations.description'))
                ->schema($this->getMedicalExaminationSchema())
                ->columns(2),

            Step::make('monitoring')
                ->label(__('onboarding.sections.monitoring_cycles.title'))
                ->description(__('onboarding.sections.monitoring_cycles.description'))
                ->schema($this->getMonitoringSchema())
                ->columns(2),

            Step::make('driver_license')
                ->label(__('onboarding.sections.driving_licenses.title').' (Optional)')
                ->description(__('onboarding.sections.driving_licenses.description').' - Only required for driver functions.')
                ->schema($this->getDriverLicenseSchema())
                ->columns(2),

            Step::make('additional_certificates')
                ->label(__('onboarding.sections.additional_certifications.title').' (Optional)')
                ->description(__('onboarding.sections.additional_certifications.description').' - Only required for driver functions.')
                ->schema($this->getAdditionalCertificatesSchema())
                ->columns(2),
        ];

        return [
            Wizard::make($steps)
                ->nextAction(
                    fn (Action $action) => $action->label(__('onboarding.wizard.navigation.next'))
                )
                ->previousAction(
                    fn (Action $action) => $action->label(__('onboarding.wizard.navigation.previous'))
                )
                ->submitAction(__('onboarding.wizard.navigation.complete'))
                ->skippable(),
        ];
    }

    protected function getEmployeeCreationSchema(): array
    {
        $fieldConfigService = app(EmployeeFieldConfigService::class);

        // Base required fields (always shown - NOT configurable)
        $baseFields = [
            Forms\Components\TextInput::make('employee.first_name')
                ->label(__('onboarding.fields.first_name'))
                ->required()
                ->maxLength(255),

            Forms\Components\TextInput::make('employee.last_name')
                ->label(__('onboarding.fields.last_name'))
                ->required()
                ->maxLength(255),
        ];

        // Get tenant-wide configured fields
        $configurableFields = $fieldConfigService->getTenantWideFields('employee.');

        // Merge base fields + configurable fields
        $allFields = array_merge($baseFields, $configurableFields);

        return [
            Section::make(__('onboarding.sections.employee_basic_data.title'))
                ->description(__('onboarding.sections.employee_basic_data.description'))
                ->schema([
                    Grid::make(2)
                        ->schema($allFields),
                ]),
        ];
    }

    protected function getDivisionAssignmentSchema(): array
    {
        return [
            Section::make(__('onboarding.sections.division_assignments.title'))
                ->description(__('onboarding.sections.division_assignments.description'))
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('operational_division_id')
                        ->label(__('onboarding.fields.operational_division'))
                        ->options(\App\Models\OperationalDivision::pluck('name', 'id'))
                        ->searchable()
                        ->default(function () {
                            $divisions = \App\Models\OperationalDivision::all();

                            return $divisions->count() === 1 ? $divisions->first()->id : null;
                        }),

                    Forms\Components\Select::make('deployment_location_id')
                        ->label(__('onboarding.fields.deployment_location'))
                        ->options(\App\Models\DeploymentLocation::where('is_active', true)->pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),

                    Forms\Components\Select::make('supervisor_id')
                        ->label(__('onboarding.fields.supervisor'))
                        ->options(\App\Models\Employee::get()->mapWithKeys(fn ($employee) => [$employee->id => $employee->first_name.' '.$employee->last_name]))
                        ->searchable()
                        ->nullable(),

                    Forms\Components\TextInput::make('fte')
                        ->label(__('onboarding.fields.fte'))
                        ->numeric()
                        ->default('1.00')
                        ->step(0.01)
                        ->minValue(0.01)
                        ->maxValue(1.00)
                        ->nullable(),

                    Forms\Components\DatePicker::make('start_date')
                        ->label(__('onboarding.fields.start_date'))
                        ->native(false)
                        ->displayFormat('d.m.Y')
                        ->default(now()->format('Y-m-d'))
                        ->afterStateHydrated(function (Forms\Components\DatePicker $component, $state) {
                            if (! $state) {
                                $component->state(now()->format('Y-m-d'));
                            }
                        })
                        ->required(),

                    Forms\Components\Toggle::make('is_primary')
                        ->label(__('onboarding.fields.is_primary'))
                        ->default(true)
                        ->afterStateHydrated(function (Forms\Components\Toggle $component, $state) {
                            if ($state === null) {
                                $component->state(true);
                            }
                        })
                        ->inline(false),
                ]),
        ];
    }

    protected function getFunctionAssignmentSchema(): array
    {
        return [
            Section::make(__('onboarding.sections.function_assignment.title'))
                ->description(__('onboarding.sections.function_assignment.description'))
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('employee_function_id')
                        ->label(__('onboarding.fields.function'))
                        ->options(\App\Models\EmployeeFunction::pluck('name', 'id'))
                        ->searchable()
                        ->nullable()
                        ->live(),

                    Forms\Components\DatePicker::make('function_assigned_at')
                        ->label(__('onboarding.fields.assigned_at'))
                        ->native(false)
                        ->displayFormat('d.m.Y')
                        ->default(fn () => now()->format('Y-m-d')),

                    Forms\Components\DatePicker::make('function_valid_until')
                        ->label(__('onboarding.fields.valid_until'))
                        ->native(false)
                        ->displayFormat('d.m.Y')
                        ->nullable(),

                    Forms\Components\Toggle::make('function_is_primary')
                        ->label(__('onboarding.fields.is_primary'))
                        ->default(true)
                        ->afterStateHydrated(function (Forms\Components\Toggle $component, $state) {
                            if ($state === null) {
                                $component->state(true);
                            }
                        })
                        ->inline(false),

                    Forms\Components\Toggle::make('function_is_active')
                        ->label(__('onboarding.fields.is_active'))
                        ->default(true)
                        ->afterStateHydrated(function (Forms\Components\Toggle $component, $state) {
                            if ($state === null) {
                                $component->state(true);
                            }
                        })
                        ->inline(false),

                    Forms\Components\Textarea::make('function_notes')
                        ->label(__('onboarding.fields.notes'))
                        ->maxLength(500)
                        ->rows(2)
                        ->columnSpanFull(),
                ]),

            // Function-specific fields - shown as separate full-width section below
            // Using static field declaration with visibility conditions to preserve state during re-renders
            Section::make('Funktionsspezifische Mitarbeiterfelder')
                ->description('Zusätzliche Felder basierend auf der zugeordneten Funktion')
                ->schema(function () {
                    $fieldConfigService = app(\App\Services\EmployeeFieldConfigService::class);

                    // Get ALL function-specific fields with visibility conditions
                    // This prevents field instances from being recreated on state changes
                    $fields = $fieldConfigService->getAllFunctionSpecificFieldsWithVisibility('employee_function_id', 'employee.');

                    if (empty($fields)) {
                        return [
                            Forms\Components\Placeholder::make('no_function_fields')
                                ->label('')
                                ->content('Für diesen Tenant sind keine funktionsspezifischen Felder konfiguriert.')
                                ->columnSpanFull(),
                        ];
                    }

                    // Wrap in Grid for proper 2-column layout - same as Step 1
                    return [
                        // Placeholder shown when no function selected
                        Forms\Components\Placeholder::make('function_fields_placeholder')
                            ->label('')
                            ->content('Bitte wählen Sie zuerst eine Funktion aus, um funktionsspezifische Felder anzuzeigen.')
                            ->columnSpanFull()
                            ->visible(fn (callable $get) => ! $get('employee_function_id')),

                        // Grid with all function-specific fields (visibility controlled per field)
                        Grid::make(2)
                            ->schema($fields)
                            ->visible(fn (callable $get) => $get('employee_function_id') !== null),
                    ];
                })
                ->columnSpanFull(),
        ];
    }

    protected function getQualificationSchema(): array
    {
        return [
            Section::make(__('onboarding.sections.qualifications.title'))
                ->description(__('onboarding.sections.qualifications.description'))
                ->schema([
                    Forms\Components\Repeater::make('qualifications')
                        ->label(__('onboarding.sections.qualifications.title'))
                        ->addActionLabel(__('onboarding.actions.add_qualification'))
                        ->schema([
                            Forms\Components\Select::make('qualification_type_id')
                                ->label(__('onboarding.fields.qualification_type'))
                                ->options(\App\Models\QualificationType::pluck('name', 'id'))
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, $set, $get) {
                                    // Automatically calculate expiry date based on qualification type
                                    if ($state) {
                                        $qualificationType = \App\Models\QualificationType::find($state);
                                        if ($qualificationType && $qualificationType->validity_months) {
                                            $acquiredAt = $get('acquired_at') ?: now()->format('Y-m-d');
                                            $expiresAt = \Carbon\Carbon::parse($acquiredAt)
                                                ->addMonths($qualificationType->validity_months)
                                                ->format('Y-m-d');
                                            $set('expires_at', $expiresAt);
                                        }
                                    }
                                }),

                            Forms\Components\DatePicker::make('acquired_at')
                                ->label(__('onboarding.fields.acquired_at'))
                                ->default(now()->format('Y-m-d'))
                                ->native(false)
                                ->displayFormat('d.m.Y')
                                ->maxDate(now())
                                ->closeOnDateSelection()
                                ->rules([
                                    fn (): \Closure => function (string $attribute, $value, \Closure $fail) {
                                        if ($value && \Carbon\Carbon::parse($value)->isAfter(now())) {
                                            $fail('**Schritt 4: Qualifikationen** - Das Erwerbsdatum darf nicht in der Zukunft liegen.');
                                        }
                                    },
                                ])
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, $set, $get) {
                                    // Recalculate expiry when acquired date changes
                                    $qualificationTypeId = $get('qualification_type_id');
                                    if ($qualificationTypeId && $state) {
                                        $qualificationType = \App\Models\QualificationType::find($qualificationTypeId);
                                        if ($qualificationType && $qualificationType->validity_months) {
                                            $expiresAt = \Carbon\Carbon::parse($state)
                                                ->addMonths($qualificationType->validity_months)
                                                ->format('Y-m-d');
                                            $set('expires_at', $expiresAt);
                                        }
                                    }
                                }),

                            Forms\Components\DatePicker::make('expires_at')
                                ->label(__('onboarding.fields.expires_at'))
                                ->native(false)
                                ->displayFormat('d.m.Y')
                                ->disabled()
                                ->dehydrated()
                                ->helperText(__('onboarding.help.expires_at_calculated')),

                            Forms\Components\TextInput::make('certificate_number')
                                ->label(__('onboarding.fields.certificate_number'))
                                ->maxLength(255)
                                ->nullable(),

                            Forms\Components\Toggle::make('is_verified')
                                ->label(__('onboarding.fields.is_verified'))
                                ->default(true)
                                ->afterStateHydrated(function (Forms\Components\Toggle $component, $state) {
                                    if ($state === null) {
                                        $component->state(true);
                                    }
                                })
                                ->inline(false),

                            Forms\Components\Textarea::make('notes')
                                ->label(__('onboarding.fields.notes'))
                                ->maxLength(500)
                                ->rows(2)
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->defaultItems(0)
                        ->addable(true)
                        ->deletable(true)
                        ->reorderable(false)
                        ->collapsed(false),
                ]),
        ];
    }

    protected function getLanguageSkillsSchema(): array
    {
        return [
            Section::make(__('onboarding.sections.language_skills.title'))
                ->description(__('onboarding.sections.language_skills.description'))
                ->schema([
                    Forms\Components\Repeater::make('language_skills')
                        ->label(__('onboarding.sections.language_skills.title'))
                        ->addActionLabel(__('onboarding.actions.add_language'))
                        ->schema([
                            Forms\Components\TextInput::make('language')
                                ->label(__('onboarding.fields.language'))
                                ->required()
                                ->maxLength(100)
                                ->placeholder(__('onboarding.placeholders.language')),

                            Forms\Components\Select::make('level')
                                ->label(__('onboarding.fields.language_level'))
                                ->options([
                                    'A1' => 'A1 - '.__('onboarding.values.language_levels.a1'),
                                    'A2' => 'A2 - '.__('onboarding.values.language_levels.a2'),
                                    'B1' => 'B1 - '.__('onboarding.values.language_levels.b1'),
                                    'B2' => 'B2 - '.__('onboarding.values.language_levels.b2'),
                                    'C1' => 'C1 - '.__('onboarding.values.language_levels.c1'),
                                    'C2' => 'C2 - '.__('onboarding.values.language_levels.c2'),
                                ])
                                ->required(),

                            Forms\Components\Toggle::make('native_speaker')
                                ->label(__('onboarding.fields.native_speaker'))
                                ->default(false)
                                ->inline(false),

                            Forms\Components\Textarea::make('notes')
                                ->label(__('onboarding.fields.notes'))
                                ->maxLength(500)
                                ->rows(2)
                                ->columnSpanFull(),
                        ])
                        ->columns(3)
                        ->defaultItems(0)
                        ->addable(true)
                        ->deletable(true)
                        ->reorderable(false)
                        ->collapsible()
                        ->collapsed(false),
                ]),
        ];
    }

    protected function getMedicalExaminationSchema(): array
    {
        return [
            Section::make(__('onboarding.sections.medical_examinations.title'))
                ->description(__('onboarding.sections.medical_examinations.description'))
                ->schema([
                    Forms\Components\Repeater::make('medical_examinations')
                        ->label(__('onboarding.sections.medical_examinations.title'))
                        ->addActionLabel(__('onboarding.actions.add_medical_examination'))
                        ->schema([
                            Forms\Components\Select::make('medical_examination_type_id')
                                ->label(__('onboarding.fields.examination_type'))
                                ->options(\App\Models\MedicalExaminationType::pluck('name', 'id'))
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, $set, $get) {
                                    // Auto-calculate validity based on examination type
                                    if ($state) {
                                        $examinationType = \App\Models\MedicalExaminationType::find($state);
                                        if ($examinationType && $examinationType->validity_months) {
                                            $examDate = $get('examination_date') ?: now()->format('Y-m-d');
                                            $validUntil = \Carbon\Carbon::parse($examDate)
                                                ->addMonths($examinationType->validity_months)
                                                ->subDay()
                                                ->format('Y-m-d');
                                            $set('valid_until', $validUntil);
                                            $set('calculated_valid_until', $validUntil);
                                        }
                                    }
                                }),

                            Forms\Components\DatePicker::make('examination_date')
                                ->label(__('onboarding.fields.examination_date'))
                                ->default(now()->format('Y-m-d'))
                                ->native(false)
                                ->displayFormat('d.m.Y')
                                ->maxDate(now())
                                ->closeOnDateSelection()
                                ->rules([
                                    fn (): \Closure => function (string $attribute, $value, \Closure $fail) {
                                        if ($value && \Carbon\Carbon::parse($value)->isAfter(now())) {
                                            $fail('**Schritt 6: Medizinische Untersuchungen** - Das Untersuchungsdatum darf nicht in der Zukunft liegen.');
                                        }
                                    },
                                ])
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, $set, $get) {
                                    // Recalculate validity when exam date changes
                                    $typeId = $get('medical_examination_type_id');
                                    if ($typeId && $state) {
                                        $examinationType = \App\Models\MedicalExaminationType::find($typeId);
                                        if ($examinationType && $examinationType->validity_months) {
                                            $validUntil = \Carbon\Carbon::parse($state)
                                                ->addMonths($examinationType->validity_months)
                                                ->subDay()
                                                ->format('Y-m-d');
                                            $set('valid_until', $validUntil);
                                            $set('calculated_valid_until', $validUntil);
                                        }
                                    }
                                }),

                            Forms\Components\Hidden::make('calculated_valid_until'),

                            Forms\Components\DatePicker::make('valid_until')
                                ->label(__('onboarding.fields.valid_until'))
                                ->native(false)
                                ->displayFormat('d.m.Y')
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, $set, $get) {
                                    // Auto-correct if user selects date outside allowed range
                                    if ($state) {
                                        $examDate = $get('examination_date');
                                        $maxDate = $get('calculated_valid_until');

                                        if ($examDate && \Carbon\Carbon::parse($state)->startOfDay()->isBefore(\Carbon\Carbon::parse($examDate)->startOfDay())) {
                                            // Reset to exam date if before
                                            $set('valid_until', $examDate);
                                        } elseif ($maxDate && \Carbon\Carbon::parse($state)->startOfDay()->isAfter(\Carbon\Carbon::parse($maxDate)->startOfDay())) {
                                            // Reset to max date if after
                                            $set('valid_until', $maxDate);
                                        }
                                    }
                                })
                                ->rules([
                                    fn (callable $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get) {
                                        $examDate = $get('examination_date');
                                        $maxDate = $get('calculated_valid_until');

                                        if ($value && $examDate) {
                                            // Compare only dates, not timestamps
                                            $valueDate = \Carbon\Carbon::parse($value)->startOfDay();
                                            $examDateObj = \Carbon\Carbon::parse($examDate)->startOfDay();

                                            if ($valueDate->isBefore($examDateObj)) {
                                                $fail('**Schritt 6: Medizinische Untersuchungen** - Das Gültigkeitsdatum darf nicht vor dem Untersuchungsdatum liegen.');
                                            }
                                        }

                                        if ($value && $maxDate) {
                                            // Compare only dates, not timestamps - allow equal dates
                                            $valueDate = \Carbon\Carbon::parse($value)->startOfDay();
                                            $maxDateObj = \Carbon\Carbon::parse($maxDate)->startOfDay();

                                            if ($valueDate->isAfter($maxDateObj)) {
                                                $fail('**Schritt 6: Medizinische Untersuchungen** - Das Gültigkeitsdatum darf das berechnete Maximum nicht überschreiten.');
                                            }
                                        }
                                    },
                                ])
                                ->helperText(__('onboarding.help.valid_until_max_calculated')),

                            Forms\Components\Select::make('result')
                                ->label(__('onboarding.fields.result'))
                                ->options(__('onboarding.values.medical_results'))
                                ->required(),

                            Forms\Components\TextInput::make('examiner')
                                ->label(__('onboarding.fields.examiner'))
                                ->maxLength(255)
                                ->nullable(),

                            Forms\Components\Textarea::make('notes')
                                ->label(__('onboarding.fields.notes'))
                                ->maxLength(500)
                                ->rows(2)
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->defaultItems(0)
                        ->addable(true)
                        ->deletable(true)
                        ->reorderable(false)
                        ->collapsible()
                        ->collapsed(false),
                ]),
        ];
    }

    protected function getMonitoringSchema(): array
    {
        return [
            Section::make(__('onboarding.sections.monitoring_cycles.title'))
                ->description(__('onboarding.sections.monitoring_cycles.description'))
                ->schema([
                    Forms\Components\Repeater::make('monitoring_assignments')
                        ->label(__('onboarding.sections.monitoring_cycles.title'))
                        ->addActionLabel(__('onboarding.actions.add_monitoring_cycle'))
                        ->schema([
                            Forms\Components\Select::make('monitoring_cycle_id')
                                ->label(__('onboarding.fields.monitoring_cycle'))
                                ->options(\App\Models\MonitoringCycle::pluck('name', 'id'))
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, $set, $get) {
                                    // Auto-calculate next due date based on cycle
                                    if ($state) {
                                        $cycle = \App\Models\MonitoringCycle::find($state);
                                        if ($cycle && $cycle->interval_months) {
                                            $startDate = $get('start_date') ?: now()->format('Y-m-d');
                                            $nextDueDate = \Carbon\Carbon::parse($startDate)
                                                ->addMonths($cycle->interval_months)
                                                ->format('Y-m-d');
                                            $set('next_due_date', $nextDueDate);
                                        }
                                    }
                                }),

                            Forms\Components\DatePicker::make('start_date')
                                ->label(__('onboarding.fields.start_date'))
                                ->native(false)
                                ->displayFormat('d.m.Y')
                                ->default(now()->format('Y-m-d'))
                                ->afterStateHydrated(function (Forms\Components\DatePicker $component, $state) {
                                    if (! $state) {
                                        $component->state(now()->format('Y-m-d'));
                                    }
                                })
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, $set, $get) {
                                    // Recalculate next due date when start date changes
                                    $cycleId = $get('monitoring_cycle_id');
                                    if ($cycleId && $state) {
                                        $cycle = \App\Models\MonitoringCycle::find($cycleId);
                                        if ($cycle && $cycle->interval_months) {
                                            $nextDueDate = \Carbon\Carbon::parse($state)
                                                ->addMonths($cycle->interval_months)
                                                ->format('Y-m-d');
                                            $set('next_due_date', $nextDueDate);
                                        }
                                    }
                                }),

                            Forms\Components\DatePicker::make('next_due_date')
                                ->label(__('onboarding.fields.next_due_date'))
                                ->native(false)
                                ->displayFormat('d.m.Y')
                                ->disabled()
                                ->dehydrated()
                                ->helperText(__('onboarding.help.next_due_date_calculated')),

                            Forms\Components\Toggle::make('is_active')
                                ->label(__('onboarding.fields.is_active'))
                                ->default(true)
                                ->afterStateHydrated(function (Forms\Components\Toggle $component, $state) {
                                    if ($state === null) {
                                        $component->state(true);
                                    }
                                })
                                ->inline(false),

                            Forms\Components\Textarea::make('notes')
                                ->label(__('onboarding.fields.notes'))
                                ->maxLength(500)
                                ->rows(2)
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->defaultItems(0)
                        ->addable(true)
                        ->deletable(true)
                        ->reorderable(false)
                        ->collapsible()
                        ->collapsed(false),
                ]),
        ];
    }

    protected function getDriverLicenseSchema(): array
    {
        return [
            Forms\Components\Placeholder::make('driver_info')
                ->label('')
                ->content('This section is only required if the employee has a driver function (e.g., "Tf"). You can skip this step if not applicable.')
                ->columnSpanFull(),

            Section::make(__('onboarding.sections.driving_licenses.title'))
                ->description(__('onboarding.sections.driving_licenses.description'))
                ->schema([
                    Forms\Components\TextInput::make('driver_license.license_number')
                        ->label(__('onboarding.fields.license_number'))
                        ->requiredWith('driver_license.issued_at')
                        ->maxLength(255),

                    Forms\Components\DatePicker::make('driver_license.issued_at')
                        ->label(__('onboarding.fields.issued_at'))
                        ->requiredWith('driver_license.license_number')
                        ->native(false)
                        ->displayFormat('d.m.Y')
                        ->maxDate(now())
                        ->closeOnDateSelection()
                        ->rules([
                            fn (): \Closure => function (string $attribute, $value, \Closure $fail) {
                                if ($value && \Carbon\Carbon::parse($value)->isAfter(now())) {
                                    $fail('**Schritt 8: Triebfahrzeugführerschein** - Das Ausstellungsdatum darf nicht in der Zukunft liegen.');
                                }
                            },
                        ])
                        ->live()
                        ->afterStateUpdated(function ($state, $set) {
                            // Auto-set valid_until to 10 years minus 1 day after issued_at
                            if ($state) {
                                $validUntil = \Carbon\Carbon::parse($state)->addYears(10)->subDay()->format('Y-m-d');
                                $set('driver_license.valid_until', $validUntil);
                                $set('driver_license.calculated_max_valid_until', $validUntil);
                            }
                        }),

                    Forms\Components\Hidden::make('driver_license.calculated_max_valid_until'),

                    Forms\Components\DatePicker::make('driver_license.valid_until')
                        ->label(__('onboarding.fields.valid_until'))
                        ->native(false)
                        ->displayFormat('d.m.Y')
                        ->requiredWith('driver_license.license_number')
                        ->closeOnDateSelection()
                        ->live()
                        ->afterStateUpdated(function ($state, $set, $get) {
                            // Auto-correct if user selects date outside allowed range
                            if ($state) {
                                $issuedAt = $get('driver_license.issued_at');
                                $maxDate = $get('driver_license.calculated_max_valid_until');

                                if ($issuedAt && \Carbon\Carbon::parse($state)->startOfDay()->isBefore(\Carbon\Carbon::parse($issuedAt)->startOfDay())) {
                                    // Reset to issued date if before
                                    $set('driver_license.valid_until', $issuedAt);
                                } elseif ($maxDate && \Carbon\Carbon::parse($state)->startOfDay()->isAfter(\Carbon\Carbon::parse($maxDate)->startOfDay())) {
                                    // Reset to max date if after
                                    $set('driver_license.valid_until', $maxDate);
                                }
                            }
                        })
                        ->rules([
                            fn (callable $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get) {
                                $issuedAt = $get('driver_license.issued_at');

                                if ($value && $issuedAt) {
                                    // Compare only dates, not timestamps
                                    $issuedDate = \Carbon\Carbon::parse($issuedAt)->startOfDay();
                                    $validUntilDate = \Carbon\Carbon::parse($value)->startOfDay();

                                    // Check if valid_until is before issued_at
                                    if ($validUntilDate->isBefore($issuedDate)) {
                                        $fail('**Schritt 8: Triebfahrzeugführerschein** - Das Gültigkeitsdatum darf nicht vor dem Ausstellungsdatum liegen.');
                                    }

                                    // Calculate maximum allowed date (issued_at + 10 years - 1 day)
                                    $maxAllowedDate = $issuedDate->copy()->addYears(10)->subDay()->startOfDay();

                                    // Check if valid_until exceeds maximum (allow equal dates)
                                    if ($validUntilDate->isAfter($maxAllowedDate)) {
                                        $fail('**Schritt 8: Triebfahrzeugführerschein** - Das Gültigkeitsdatum darf maximal 10 Jahre minus 1 Tag nach Ausstellung liegen (max: '.$maxAllowedDate->format('d.m.Y').').');
                                    }
                                }
                            },
                        ])
                        ->helperText(__('onboarding.help.valid_until_max_10_years')),

                    Forms\Components\TextInput::make('driver_license.issuing_authority')
                        ->label(__('onboarding.fields.issuing_authority'))
                        ->nullable()
                        ->maxLength(255),

                    Forms\Components\Textarea::make('driver_license.restrictions')
                        ->label(__('onboarding.fields.restrictions'))
                        ->maxLength(500)
                        ->rows(2),

                    Forms\Components\Textarea::make('driver_license.notes')
                        ->label(__('onboarding.fields.notes'))
                        ->maxLength(500)
                        ->rows(2),
                ])
                ->columns(2),

            Section::make(__('onboarding.sections.authority_notification.title'))
                ->description(__('onboarding.sections.authority_notification.description'))
                ->schema([
                    Forms\Components\Toggle::make('driver_license.reported_to_authority')
                        ->label(__('onboarding.fields.reported_to_authority'))
                        ->default(false)
                        ->live(),

                    Forms\Components\DatePicker::make('driver_license.reported_at')
                        ->label(__('onboarding.fields.reported_at'))
                        ->native(false)
                        ->displayFormat('d.m.Y')
                        ->visible(fn (callable $get) => $get('driver_license.reported_to_authority')),

                    Forms\Components\TextInput::make('driver_license.authority_reference')
                        ->label(__('onboarding.fields.authority_reference'))
                        ->maxLength(255)
                        ->visible(fn (callable $get) => $get('driver_license.reported_to_authority')),

                    Forms\Components\Textarea::make('driver_license.reporting_notes')
                        ->label(__('onboarding.fields.reporting_notes'))
                        ->maxLength(500)
                        ->rows(2)
                        ->columnSpanFull()
                        ->visible(fn (callable $get) => $get('driver_license.reported_to_authority')),
                ])
                ->columns(2)
                ->collapsible()
                ->collapsed(),
        ];
    }

    protected function getAdditionalCertificatesSchema(): array
    {
        return [
            Section::make(__('onboarding.sections.additional_certifications.title'))
                ->description(__('onboarding.sections.additional_certifications.description'))
                ->schema([
                    Forms\Components\Toggle::make('additional_certificate.class_a')
                        ->label(__('onboarding.fields.class_a'))
                        ->default(false)
                        ->inline(false),

                    Forms\Components\Select::make('additional_certificate.class_b')
                        ->label(__('onboarding.fields.class_b'))
                        ->options([
                            'B' => 'B',
                            'B1' => 'B1',
                            'B2' => 'B2',
                        ])
                        ->nullable()
                        ->helperText(__('onboarding.help.class_b_single_choice')),

                    Forms\Components\DatePicker::make('additional_certificate.issued_at')
                        ->label(__('onboarding.fields.issued_at'))
                        ->default(now()->format('Y-m-d'))
                        ->native(false)
                        ->displayFormat('d.m.Y')
                        ->maxDate(now())
                        ->closeOnDateSelection()
                        ->rules([
                            fn (): \Closure => function (string $attribute, $value, \Closure $fail) {
                                if ($value && \Carbon\Carbon::parse($value)->isAfter(now())) {
                                    $fail('**Schritt 9: Zusatzbescheinigung** - Das Ausstellungsdatum darf nicht in der Zukunft liegen.');
                                }
                            },
                        ])
                        ->afterStateHydrated(function (Forms\Components\DatePicker $component, $state) {
                            if (! $state) {
                                $component->state(now()->format('Y-m-d'));
                            }
                        })
                        ->requiredWith('additional_certificate.class_a,additional_certificate.class_b')
                        ->live(),

                    Forms\Components\DatePicker::make('additional_certificate.valid_until')
                        ->label(__('onboarding.fields.valid_until'))
                        ->nullable()
                        ->native(false)
                        ->displayFormat('d.m.Y')
                        ->closeOnDateSelection()
                        ->live()
                        ->afterStateUpdated(function ($state, $set, $get) {
                            // Auto-correct if user selects date before issued date
                            if ($state) {
                                $issuedAt = $get('additional_certificate.issued_at');

                                if ($issuedAt && \Carbon\Carbon::parse($state)->startOfDay()->isBefore(\Carbon\Carbon::parse($issuedAt)->startOfDay())) {
                                    // Reset to issued date if before
                                    $set('additional_certificate.valid_until', $issuedAt);
                                }
                            }
                        })
                        ->rules([
                            fn (callable $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get) {
                                $issuedAt = $get('additional_certificate.issued_at');

                                if ($value && $issuedAt) {
                                    // Compare only dates, not timestamps
                                    $issuedDate = \Carbon\Carbon::parse($issuedAt)->startOfDay();
                                    $validUntilDate = \Carbon\Carbon::parse($value)->startOfDay();

                                    if ($validUntilDate->isBefore($issuedDate)) {
                                        $fail('**Schritt 9: Zusatzbescheinigung** - Das Gültigkeitsdatum darf nicht vor dem Ausstellungsdatum liegen.');
                                    }
                                }
                            },
                        ])
                        ->helperText(__('onboarding.help.valid_until_after_issued')),

                    Forms\Components\Textarea::make('additional_certificate.additional_info')
                        ->label(__('onboarding.fields.additional_info'))
                        ->maxLength(1000)
                        ->rows(2)
                        ->columnSpanFull()
                        ->helperText(__('onboarding.help.additional_info')),

                    Forms\Components\Textarea::make('additional_certificate.restrictions')
                        ->label(__('onboarding.fields.restrictions'))
                        ->maxLength(1000)
                        ->rows(2)
                        ->columnSpanFull()
                        ->helperText(__('onboarding.help.restrictions')),

                    Forms\Components\Textarea::make('additional_certificate.notes')
                        ->label(__('onboarding.fields.notes'))
                        ->maxLength(500)
                        ->rows(2)
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ];
    }

    public function hasSkippableSteps(): bool
    {
        return true;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveAndExit')
                ->label('Speichern & Beenden')
                ->action('saveAndExit')
                ->color('gray')
                ->icon('heroicon-o-check-circle')
                ->requiresConfirmation()
                ->modalHeading('Speichern & Beenden')
                ->modalDescription('Möchten Sie den Eintritt mit den bisher erfassten Daten speichern? Sie können die fehlenden Informationen später ergänzen.')
                ->modalSubmitActionLabel('Ja, speichern'),
        ];
    }

    public function saveAndExit(): void
    {
        try {
            $formData = $this->form->getState();

            // Only validate required employee fields (first_name and last_name are always required)
            if (empty($formData['employee']['first_name']) ||
                empty($formData['employee']['last_name'])) {
                \Filament\Notifications\Notification::make()
                    ->title(__('railsky.notifications.error'))
                    ->body(__('onboarding.wizard.messages.required_fields_missing'))
                    ->danger()
                    ->send();

                return;
            }

            DB::transaction(function () use ($formData) {
                $this->data = $formData;
                $this->processAllSteps();
            });

            \Filament\Notifications\Notification::make()
                ->title(__('onboarding.wizard.messages.entry_saved_title'))
                ->body(__('onboarding.wizard.messages.entry_saved_body'))
                ->success()
                ->send();

            $this->redirect(route('filament.admin.resources.employees.view', $this->employee));

        } catch (\Exception $exception) {
            \Filament\Notifications\Notification::make()
                ->title(__('onboarding.wizard.messages.save_error_title'))
                ->body($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    public function submit(): void
    {
        try {
            $formData = $this->form->getState();

            // Debug: Log what data we're getting
            \Log::info('Wizard submit - Form data:', $formData);

            // Custom validation
            $this->validateSubmission($formData);

            DB::transaction(function () use ($formData) {
                $this->data = $formData;
                $this->processAllSteps();
            });

            \Filament\Notifications\Notification::make()
                ->title(__('onboarding.wizard.messages.onboarding_complete'))
                ->success()
                ->send();

            $this->redirect(\App\Filament\Admin\Resources\EmployeeResource::getUrl('index'));

        } catch (Halt $exception) {
            return;
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Enhanced error messages with step information
            $errors = $e->errors();
            $errorMessages = [];

            foreach ($errors as $field => $messages) {
                $step = $this->getStepForField($field);
                foreach ($messages as $message) {
                    $errorMessages[] = "**{$step}**: {$message}";
                }
            }

            \Filament\Notifications\Notification::make()
                ->title(__('onboarding.wizard.messages.save_error_title'))
                ->body(implode("\n\n", $errorMessages))
                ->danger()
                ->send();

            return;
        } catch (\Exception $e) {
            \Log::error('Wizard submit error:', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            \Filament\Notifications\Notification::make()
                ->title(__('onboarding.wizard.messages.save_error_title'))
                ->body($e->getMessage())
                ->danger()
                ->send();
            throw $e;
        }
    }

    protected function getStepForField(string $field): string
    {
        if (str_starts_with($field, 'employee.')) {
            return 'Schritt 1: Stammdaten';
        }
        if (in_array($field, ['operational_division_id', 'deployment_location_id', 'supervisor_id', 'fte', 'start_date', 'is_primary'])) {
            return 'Schritt 2: Betriebsteil-Zuordnung';
        }
        if (str_starts_with($field, 'function_') || $field === 'employee_function_id') {
            return 'Schritt 3: Funktionszuordnung';
        }
        if (str_starts_with($field, 'qualifications.')) {
            return 'Schritt 4: Qualifikationen';
        }
        if (str_starts_with($field, 'language_skills.')) {
            return 'Schritt 5: Sprachkenntnisse';
        }
        if (str_starts_with($field, 'medical_examinations.')) {
            return 'Schritt 6: Medizinische Untersuchungen';
        }
        if (str_starts_with($field, 'monitoring_assignments.')) {
            return 'Schritt 7: Überwachungszyklen';
        }
        if (str_starts_with($field, 'driver_license.')) {
            return 'Schritt 8: Triebfahrzeugführerschein';
        }
        if (str_starts_with($field, 'additional_certificate.')) {
            return 'Schritt 9: Zusatzbescheinigung';
        }

        return 'Unbekannter Schritt';
    }

    protected function validateSubmission(array $data): void
    {
        $errors = [];

        // Validate employee data
        if (empty($data['employee']['first_name'])) {
            $errors['employee.first_name'] = 'Vorname ist erforderlich.';
        }
        if (empty($data['employee']['last_name'])) {
            $errors['employee.last_name'] = 'Nachname ist erforderlich.';
        }
        if (empty($data['employee']['employee_number'])) {
            $errors['employee.employee_number'] = 'Personalnummer ist erforderlich.';
        }

        // Validate division assignment if operational_division_id is provided
        if (! empty($data['operational_division_id']) && empty($data['start_date'])) {
            $errors['start_date'] = 'Startdatum ist erforderlich wenn Betriebsteil zugeordnet wird.';
        }

        if (! empty($errors)) {
            throw new \Filament\Support\Exceptions\Halt;
        }
    }

    protected function createEmployee(): void
    {
        $employeeData = $this->data['employee'] ?? [];
        $qualifications = $this->data['qualifications'] ?? [];
        $languageSkills = $this->data['language_skills'] ?? [];
        $medicalExaminations = $this->data['medical_examinations'] ?? [];
        $monitoringAssignments = $this->data['monitoring_assignments'] ?? [];
        $driverLicense = $this->data['driver_license'] ?? null;
        $additionalCertificate = $this->data['additional_certificate'] ?? null;

        // Debug: Log what data we extracted
        \Log::info('createEmployee - Extracted data:', [
            'has_employee_data' => ! empty($employeeData),
            'employee_data_keys' => array_keys($employeeData),
            'employee_data_full' => $employeeData, // Log FULL employee data to see what's there
            'birth_date_value' => $employeeData['birth_date'] ?? 'NOT SET',
            'has_qualifications' => ! empty($qualifications),
            'qualifications_count' => count($qualifications),
            'has_language_skills' => ! empty($languageSkills),
            'language_skills_count' => count($languageSkills),
            'has_medical_examinations' => ! empty($medicalExaminations),
            'medical_examinations_count' => count($medicalExaminations),
            'has_monitoring_assignments' => ! empty($monitoringAssignments),
            'monitoring_assignments_count' => count($monitoringAssignments),
            'has_driver_license' => ! empty($driverLicense),
            'has_additional_certificate' => ! empty($additionalCertificate),
            'has_operational_division_id' => ! empty($this->data['operational_division_id']),
            'has_employee_function_id' => ! empty($this->data['employee_function_id']),
        ]);

        // Only create employee if it doesn't exist yet
        if (! $this->employee) {
            // Add tenant_id if not present
            if (! isset($employeeData['tenant_id'])) {
                $employeeData['tenant_id'] = current_tenant_id() ?? 1;
            }

            // Set defaults ONLY for absolutely required database fields that have NOT NULL constraints
            // These are the only NOT NULL fields in employees table (besides first_name, last_name, tenant_id):
            $employeeData['operational_division_id'] = $employeeData['operational_division_id'] ??
                ($this->data['operational_division_id'] ?? \App\Models\OperationalDivision::first()->id);

            // All other fields are nullable in DB, so don't set defaults
            // They will be handled by configurable field requirements

            $this->employee = Employee::create($employeeData);
        }

        // Create division assignments - pass the whole form data
        if (! empty($this->data['operational_division_id'])) {
            \Log::info('Creating division assignment');
            $this->createDivisionAssignments($this->data);
        }

        // Create function assignments - pass the whole form data
        if (! empty($this->data['employee_function_id'])) {
            \Log::info('Creating function assignment');
            $this->createFunctionAssignments($this->data);
        }

        // Create qualifications
        if (! empty($qualifications)) {
            \Log::info('Creating qualifications', ['count' => count($qualifications)]);
            $this->createQualifications($qualifications);
        }

        // Create language skills
        if (! empty($languageSkills)) {
            \Log::info('Creating language skills', ['count' => count($languageSkills)]);
            $this->createLanguageSkills($languageSkills);
        }

        // Create medical examinations
        if (! empty($medicalExaminations)) {
            \Log::info('Creating medical examinations', ['count' => count($medicalExaminations)]);
            $this->createMedicalExaminations($medicalExaminations);
        }

        // Create monitoring assignments
        if (! empty($monitoringAssignments)) {
            \Log::info('Creating monitoring assignments', ['count' => count($monitoringAssignments)]);
            $this->createMonitoringAssignments($monitoringAssignments);
        }

        // Create driver license if applicable
        if (! empty($driverLicense['license_number'])) {
            \Log::info('Creating driver license');
            $this->createDriverLicense($driverLicense);
        }

        // Create additional certificate (only one per employee)
        if (! empty($additionalCertificate) && ($additionalCertificate['class_a'] || $additionalCertificate['class_b'])) {
            \Log::info('Creating additional certificate');
            $this->createAdditionalCertificate($additionalCertificate);
        }
    }

    protected function createDivisionAssignments(array $formData): void
    {
        // Only create division assignment if operational_division_id is provided
        if (! empty($formData['operational_division_id'])) {
            EmployeeDivisionAssignment::create([
                'employee_id' => $this->employee->id,
                'operational_division_id' => $formData['operational_division_id'],
                'deployment_location_id' => $formData['deployment_location_id'] ?? null,
                'supervisor_id' => $formData['supervisor_id'] ?? null,
                'fte' => $formData['fte'] ?? 1.00,
                'start_date' => $formData['start_date'] ?? today(),
                'end_date' => null,
                'is_primary' => $formData['is_primary'] ?? true,
                'is_active' => true,
            ]);
        }
    }

    protected function createFunctionAssignments(array $data): void
    {
        // Create function assignment if function is selected
        if (! empty($data['employee_function_id'])) {
            EmployeeFunctionAssignment::create([
                'tenant_id' => current_tenant_id() ?? 1,
                'employee_id' => $this->employee->id,
                'employee_function_id' => $data['employee_function_id'],
                'assigned_at' => $data['function_assigned_at'] ?? now(),
                'valid_until' => $data['function_valid_until'] ?? null,
                'is_primary' => $data['function_is_primary'] ?? false,
                'is_active' => $data['function_is_active'] ?? true,
                'notes' => $data['function_notes'] ?? null,
            ]);
        }
    }

    protected function createQualifications(array $qualifications): void
    {
        foreach ($qualifications as $qualification) {
            \App\Models\EmployeeQualification::create([
                'employee_id' => $this->employee->id,
                'competency_type_id' => $qualification['qualification_type_id'] ?? null,
                'issue_date' => $qualification['acquired_at'] ?? now(),
                'expiry_date' => $qualification['expires_at'] ?? null,
                'certificate_number' => $qualification['certificate_number'] ?? null,
                'status' => 'valid',
                'notes' => $qualification['notes'] ?? null,
            ]);
        }
    }

    protected function createLanguageSkills(array $languageSkills): void
    {
        foreach ($languageSkills as $skill) {
            // Map native_speaker to 'native' level if true
            $level = ($skill['native_speaker'] ?? false) ? 'native' : $skill['level'];

            \App\Models\LanguageSkill::create([
                'employee_id' => $this->employee->id,
                'language' => $skill['language'],
                'level' => $level,
                'certificate' => $skill['certificate'] ?? null,
                'certificate_date' => $skill['certificate_date'] ?? null,
            ]);
        }
    }

    protected function createMedicalExaminations(array $medicalExaminations): void
    {
        foreach ($medicalExaminations as $examination) {
            // Map result values from wizard to database values
            $resultMapping = [
                'passed' => 'fit',
                'failed' => 'unfit',
                'conditional' => 'fit_with_restrictions',
                'pending' => 'temporarily_unfit',
            ];

            $result = $resultMapping[$examination['result']] ?? 'fit';

            \App\Models\MedicalExamination::create([
                'employee_id' => $this->employee->id,
                'medical_examination_type_id' => $examination['medical_examination_type_id'],
                'examination_date' => $examination['examination_date'] ?? now(),
                'next_examination_date' => $examination['valid_until'] ?? now()->addYear(),
                'result' => $result,
                'examining_doctor' => $examination['examiner'] ?? null,
                'certificate_number' => $examination['certificate_number'] ?? null,
                'restrictions' => $examination['restrictions'] ?? null,
                'notes' => $examination['notes'] ?? null,
            ]);
        }
    }

    protected function createMonitoringAssignments(array $monitoringAssignments): void
    {
        foreach ($monitoringAssignments as $monitoring) {
            // Get cycle for monitoring_type and end_date calculation
            $cycle = \App\Models\MonitoringCycle::find($monitoring['monitoring_cycle_id']);
            $monitoringType = $cycle ? $cycle->name : 'Standard';

            // Calculate end_date based on cycle frequency
            $startDate = $monitoring['start_date'] ?? now();
            $endDate = null;

            if ($cycle && $cycle->frequency_months) {
                $endDate = \Carbon\Carbon::parse($startDate)->addMonths($cycle->frequency_months)->format('Y-m-d');
            } else {
                // Default to 12 months if no frequency defined
                $endDate = \Carbon\Carbon::parse($startDate)->addMonths(12)->format('Y-m-d');
            }

            \App\Models\EmployeeMonitoring::create([
                'employee_id' => $this->employee->id,
                'monitoring_cycle_id' => $monitoring['monitoring_cycle_id'],
                'monitoring_type' => $monitoringType,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'is_active' => $monitoring['is_active'] ?? true,
                'status' => 'pending',
                'notes' => $monitoring['notes'] ?? null,
            ]);
        }
    }

    protected function createDriverLicense(?array $driverLicense): void
    {
        if (! $driverLicense) {
            return;
        }

        // Only create if license_number is provided
        if (empty($driverLicense['license_number'])) {
            return;
        }

        DrivingLicense::create([
            'employee_id' => $this->employee->id,
            'license_number' => $driverLicense['license_number'],
            'issue_date' => $driverLicense['issued_at'] ?? now(),
            'expiry_date' => $driverLicense['valid_until'] ?? now()->addYears(10),
            'issuing_authority' => $driverLicense['issuing_authority'] ?? null,
            'status' => 'valid',
            'jru_number' => $driverLicense['jru_number'] ?? null,
            'adr_license' => $driverLicense['adr_license'] ?? false,
            'adr_expiry_date' => $driverLicense['adr_expiry_date'] ?? null,
            'classes' => $driverLicense['classes'] ?? null,
            'document_path' => $driverLicense['document_path'] ?? null,
        ]);
    }

    protected function createAdditionalCertificate(array $certificate): void
    {
        \App\Models\AdditionalCertificate::create([
            'employee_id' => $this->employee->id,
            'issue_date' => $certificate['issued_at'] ?? now(),
            'expiry_date' => $certificate['valid_until'] ?? null,
            'has_class_a' => $certificate['class_a'] ?? false,
            'class_b_type' => $certificate['class_b'] ?? null,
            'additional_information' => $certificate['additional_info'] ?? null,
            'restrictions' => $certificate['restrictions'] ?? null,
            'status' => 'in_progress',
            'notes' => $certificate['notes'] ?? null,
        ]);
    }

    protected function processAllSteps(): void
    {
        if (! $this->employee) {
            $this->createEmployee();
        }
    }
}
