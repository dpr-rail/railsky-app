<?php

namespace App\Filament\Admin\Pages;

use App\Models\Employee;
use App\Models\EmployeeFunction;
use App\Models\EmployeeFunctionAssignment;
use App\Models\EmployeeDivisionAssignment;
use App\Models\QualificationType;
use App\Models\MedicalExaminationType;
use App\Models\MonitoringCycle;
use App\Models\OperationalDivision;
use App\Models\DeploymentLocation;
use App\Models\DrivingLicense;
use BackedEnum;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Actions\Action;
use Filament\Pages\Concerns\InteractsWithFormActions;
use Filament\Pages\Page;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Support\Htmlable;

class EmployeeOnboardingWizard extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;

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

    protected static ?int $navigationSort = 10;

    public ?array $data = [];

    public $employee = null;

    // Division assignment properties
    public $division_start_date;
    public $division_fte = '1.00';
    public $division_is_primary = true;

    public function mount(): void
    {
        $this->form->fill();

        // Set defaults manually after form initialization
        $this->setDefaults();
    }

    protected function setDefaults(): void
    {
        // Initialize the division_assignments array structure
        if (!isset($this->data['division_assignments'])) {
            $this->data['division_assignments'] = [];
        }
        if (!isset($this->data['division_assignments'][0])) {
            $this->data['division_assignments'][0] = [];
        }

        // Employee defaults
        if (!isset($this->data['employee']['entry_date'])) {
            $this->data['employee']['entry_date'] = now()->format('Y-m-d');
        }
        if (!isset($this->data['employee']['employment_status'])) {
            $this->data['employee']['employment_status'] = 'active';
        }

        // Division assignment defaults
        if (!isset($this->data['division_assignments'][0]['start_date'])) {
            $this->data['division_assignments'][0]['start_date'] = now()->format('Y-m-d');
        }
        if (!isset($this->data['division_assignments'][0]['fte'])) {
            $this->data['division_assignments'][0]['fte'] = '1.00';
        }
        if (!isset($this->data['division_assignments'][0]['is_primary'])) {
            $this->data['division_assignments'][0]['is_primary'] = true;
        }

        // Update form with new data
        $this->form->fill($this->data);
    }

    public function updated($property)
    {
        // Debug output
        if (str_contains($property, 'division_assignments')) {
            logger()->info('Updated property: ' . $property . ' with value: ', $this->data);
        }
    }

    protected function getFormSchema(): array
    {
        return [
            Wizard::make([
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

                Step::make('competencies')
                    ->label(__('onboarding.sections.competencies.title'))
                    ->description(__('onboarding.sections.competencies.description'))
                    ->schema($this->getCompetencySchema())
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
                    ->label(__('onboarding.sections.driving_licenses.title'))
                    ->description(__('onboarding.sections.driving_licenses.description'))
                    ->schema($this->getDriverLicenseSchema())
                    ->visible(fn (callable $get) => $this->isDriverFunction($get))
                    ->columns(2),
            ])
            ->nextAction(
                fn (Action $action) => $action->label(__('onboarding.wizard.navigation.next'))
            )
            ->previousAction(
                fn (Action $action) => $action->label(__('onboarding.wizard.navigation.previous'))
            )
            ->submitAction(__('onboarding.wizard.navigation.complete')),
        ];
    }

    protected function getEmployeeCreationSchema(): array
    {
        return [
            Section::make(__('onboarding.sections.employee_basic_data.title'))
                ->description(__('onboarding.sections.employee_basic_data.description'))
                ->schema([
                    Grid::make(2)
                        ->schema([
                            Forms\Components\TextInput::make('employee.first_name')
                                ->label(__('onboarding.fields.first_name'))
                                ->required()
                                ->maxLength(255),

                            Forms\Components\TextInput::make('employee.last_name')
                                ->label(__('onboarding.fields.last_name'))
                                ->required()
                                ->maxLength(255),

                            Forms\Components\TextInput::make('employee.employee_number')
                                ->label(__('onboarding.fields.employee_number'))
                                ->required()
                                ->unique(Employee::class, 'employee_number')
                                ->maxLength(50),

                            Forms\Components\DatePicker::make('employee.birth_date')
                                ->label(__('onboarding.fields.birth_date'))
                                ->required(),

                            Forms\Components\TextInput::make('employee.email')
                                ->label(__('onboarding.fields.email'))
                                ->email()
                                ->unique(Employee::class, 'email')
                                ->maxLength(255),

                            Forms\Components\TextInput::make('employee.phone')
                                ->label(__('onboarding.fields.phone'))
                                ->tel()
                                ->maxLength(50),
                        ]),

                    Grid::make(2)
                        ->schema([
                            Forms\Components\DatePicker::make('employee.entry_date')
                                ->label(__('onboarding.fields.entry_date'))
                                ->default(fn () => now()->format('Y-m-d'))
                                ->required(),

                            Forms\Components\Select::make('employee.employment_status')
                                ->label(__('onboarding.fields.employment_status'))
                                ->options(__('onboarding.values.employment_status'))
                                ->default('active')
                                ->required(),
                        ]),

                    Forms\Components\Textarea::make('employee.notes')
                        ->label(__('onboarding.fields.notes'))
                        ->rows(3)
                        ->columnSpanFull(),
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
                        ->options(\App\Models\Employee::get()->mapWithKeys(fn($employee) => [$employee->id => $employee->first_name . ' ' . $employee->last_name]))
                        ->searchable()
                        ->nullable(),

                    Forms\Components\TextInput::make('fte')
                        ->label(__('onboarding.fields.fte'))
                        ->numeric()
                        ->default('1.00')
                        ->step(0.01)
                        ->minValue(0.01)
                        ->maxValue(1.00),

                    Forms\Components\DatePicker::make('start_date')
                        ->label(__('onboarding.fields.start_date'))
                        ->default(fn () => now()->format('Y-m-d')),

                    Forms\Components\Toggle::make('is_primary')
                        ->label(__('onboarding.fields.is_primary'))
                        ->default(true),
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
                        ->nullable(),

                    Forms\Components\DatePicker::make('function_assigned_at')
                        ->label(__('onboarding.fields.assigned_at'))
                        ->default(fn () => now()->format('Y-m-d')),

                    Forms\Components\DatePicker::make('function_valid_until')
                        ->label(__('onboarding.fields.valid_until'))
                        ->nullable(),

                    Forms\Components\Toggle::make('function_is_primary')
                        ->label(__('onboarding.fields.is_primary'))
                        ->default(false),

                    Forms\Components\Toggle::make('function_is_active')
                        ->label(__('onboarding.fields.is_active'))
                        ->default(true),

                    Forms\Components\Textarea::make('function_notes')
                        ->label(__('onboarding.fields.notes'))
                        ->maxLength(500)
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ];
    }

    protected function getCompetencySchema(): array
    {
        return [
            Section::make(__('onboarding.sections.competencies.title'))
                ->description(__('onboarding.sections.competencies.description'))
                ->schema([
                    Forms\Components\Repeater::make('competencies')
                        ->label(__('onboarding.sections.competencies.title'))
                        ->addActionLabel(__('onboarding.actions.add_competency'))
                        ->itemLabel(fn (?array $state): ?string =>
                            $state['competency_type_id'] ?
                            \App\Models\QualificationType::find($state['competency_type_id'])?->name :
                            __('onboarding.fields.competency_type')
                        )
                        ->schema([
                            Grid::make(2)
                                ->schema([
                                    Forms\Components\Select::make('competency_type_id')
                                        ->label(__('onboarding.fields.competency_type'))
                                        ->options(\App\Models\QualificationType::pluck('name', 'id'))
                                        ->searchable(),

                                    Forms\Components\DatePicker::make('acquired_at')
                                        ->label(__('onboarding.fields.acquired_at'))
                                        ->default(fn () => now()->format('Y-m-d')),

                                    Forms\Components\DatePicker::make('expires_at')
                                        ->label(__('onboarding.fields.expires_at'))
                                        ->nullable(),

                                    Forms\Components\TextInput::make('certificate_number')
                                        ->label(__('onboarding.fields.certificate_number'))
                                        ->maxLength(255),

                                    Forms\Components\Toggle::make('is_verified')
                                        ->label(__('onboarding.fields.is_verified'))
                                        ->default(false),
                                ]),

                            Forms\Components\Textarea::make('notes')
                                ->label(__('onboarding.fields.notes'))
                                ->maxLength(500)
                                ->rows(2),
                        ])
                        ->defaultItems(1)
                        ->minItems(0)
                        ->maxItems(10)
                        ->reorderable(false)
                        ->addable(true)
                        ->deletable(true)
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
                        ->label('')
                        ->schema([
                            Forms\Components\Select::make('medical_examination_type_id')
                                ->label(__('onboarding.fields.examination_type'))
                                ->options(\App\Models\MedicalExaminationType::pluck('name', 'id'))
                                ->searchable()
                                ->required(),

                            Forms\Components\DatePicker::make('examination_date')
                                ->label(__('onboarding.fields.examination_date'))
                                ->default(now())
                                ->required(),

                            Forms\Components\DatePicker::make('valid_until')
                                ->label(__('onboarding.fields.valid_until'))
                                ->required(),

                            Forms\Components\Select::make('result')
                                ->label(__('onboarding.fields.result'))
                                ->options(__('onboarding.values.medical_results'))
                                ->required(),

                            Forms\Components\TextInput::make('examiner')
                                ->label(__('onboarding.fields.examiner'))
                                ->maxLength(255),

                            Forms\Components\Textarea::make('notes')
                                ->label(__('onboarding.fields.notes'))
                                ->maxLength(500)
                                ->rows(2)
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->defaultItems(0)
                        ->reorderable(false)
                        ->collapsible(),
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
                        ->label('')
                        ->schema([
                            Forms\Components\Select::make('monitoring_cycle_id')
                                ->label(__('onboarding.fields.monitoring_cycle'))
                                ->options(\App\Models\MonitoringCycle::pluck('name', 'id'))
                                ->searchable()
                                ->required(),

                            Forms\Components\DatePicker::make('start_date')
                                ->label(__('onboarding.fields.start_date'))
                                ->default(now())
                                ->required(),

                            Forms\Components\DatePicker::make('next_due_date')
                                ->label(__('onboarding.fields.next_due_date'))
                                ->required(),

                            Forms\Components\Toggle::make('is_active')
                                ->label(__('onboarding.fields.is_active'))
                                ->default(true),

                            Forms\Components\Textarea::make('notes')
                                ->label(__('onboarding.fields.notes'))
                                ->maxLength(500)
                                ->rows(2)
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->defaultItems(0)
                        ->reorderable(false)
                        ->collapsible(),
                ]),
        ];
    }

    protected function getDriverLicenseSchema(): array
    {
        return [
            Section::make(__('onboarding.sections.driving_licenses.title'))
                ->description(__('onboarding.sections.driving_licenses.description'))
                ->schema([
                    Forms\Components\TextInput::make('driver_license.license_number')
                        ->label(__('onboarding.fields.license_number'))
                        ->required()
                        ->maxLength(255),

                    Forms\Components\DatePicker::make('driver_license.issued_at')
                        ->label(__('onboarding.fields.issued_at'))
                        ->required(),

                    Forms\Components\DatePicker::make('driver_license.valid_until')
                        ->label(__('onboarding.fields.valid_until'))
                        ->required(),

                    Forms\Components\TextInput::make('driver_license.issuing_authority')
                        ->label(__('onboarding.fields.issuing_authority'))
                        ->required()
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

            Section::make(__('onboarding.sections.additional_certifications.title'))
                ->description(__('onboarding.sections.additional_certifications.description'))
                ->schema([
                    Forms\Components\Repeater::make('additional_certificates')
                        ->label('')
                        ->schema([
                            Forms\Components\TextInput::make('certificate_type')
                                ->label(__('onboarding.fields.certificate_type'))
                                ->required()
                                ->maxLength(255),

                            Forms\Components\TextInput::make('certificate_number')
                                ->label(__('onboarding.fields.certificate_number'))
                                ->maxLength(255),

                            Forms\Components\DatePicker::make('issued_at')
                                ->label(__('onboarding.fields.issued_at'))
                                ->required(),

                            Forms\Components\DatePicker::make('valid_until')
                                ->label(__('onboarding.fields.valid_until')),

                            Forms\Components\Textarea::make('notes')
                                ->label(__('onboarding.fields.notes'))
                                ->maxLength(500)
                                ->rows(2)
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->defaultItems(0)
                        ->reorderable(false)
                        ->collapsible(),
                ])
                ->collapsible()
                ->collapsed(),

            Section::make(__('onboarding.sections.authority_notification.title'))
                ->description(__('onboarding.sections.authority_notification.description'))
                ->schema([
                    Forms\Components\Toggle::make('driver_license.reported_to_authority')
                        ->label(__('onboarding.fields.reported_to_authority'))
                        ->default(false),

                    Forms\Components\DatePicker::make('driver_license.reported_at')
                        ->label(__('onboarding.fields.reported_at'))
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

    protected function isDriverFunction(callable $get): bool
    {
        $functionAssignments = $get('function_assignments') ?? [];

        foreach ($functionAssignments as $assignment) {
            $functionId = $assignment['employee_function_id'] ?? null;
            if ($functionId) {
                $function = \App\Models\EmployeeFunction::find($functionId);
                if ($function && $function->is_driver_function) {
                    return true;
                }
            }
        }

        return false;
    }

    public function hasSkippableSteps(): bool
    {
        return true;
    }

    public function submit(): void
    {
        try {
            $formData = $this->form->getState();

            // Custom validation
            $this->validateSubmission($formData);

            DB::transaction(function () use ($formData) {
                $this->data = $formData;
                $this->processAllSteps();
            });

            $this->redirect(route('filament.admin.resources.employees.view', $this->employee));

        } catch (Halt $exception) {
            return;
        }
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

        // Validate division assignment
        if (empty($data['operational_division_id'])) {
            $errors['operational_division_id'] = 'Betriebsteil ist erforderlich.';
        }
        if (empty($data['start_date'])) {
            $errors['start_date'] = 'Startdatum ist erforderlich.';
        }

        if (!empty($errors)) {
            throw new \Filament\Support\Exceptions\Halt();
        }
    }

    protected function createEmployee(): void
    {
        $employeeData = $this->data['employee'] ?? [];
        $divisionAssignments = $this->data['division_assignments'] ?? [];
        $functionAssignments = $this->data['function_assignments'] ?? [];
        $competencies = $this->data['competencies'] ?? [];
        $medicalExaminations = $this->data['medical_examinations'] ?? [];
        $monitoringAssignments = $this->data['monitoring_assignments'] ?? [];
        $driverLicense = $this->data['driver_license'] ?? null;
        $additionalCertificates = $this->data['additional_certificates'] ?? [];

        $this->employee = Employee::create($employeeData);

        // Create division assignments - pass the whole form data
        $this->createDivisionAssignments($this->data);

        // Create function assignments - pass the whole form data
        $this->createFunctionAssignments($this->data);

        // Create competencies
        if (!empty($competencies)) {
            $this->createCompetencies($competencies);
        }

        // Create medical examinations
        if (!empty($medicalExaminations)) {
            $this->createMedicalExaminations($medicalExaminations);
        }

        // Create monitoring assignments
        if (!empty($monitoringAssignments)) {
            $this->createMonitoringAssignments($monitoringAssignments);
        }

        // Create driver license if applicable
        if ($driverLicense) {
            $this->createDriverLicense($driverLicense, $additionalCertificates);
        }
    }

    protected function createDivisionAssignments(array $formData): void
    {
        // Create division assignment from flat form data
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

    protected function createFunctionAssignments(array $data): void
    {
        // Create function assignment if function is selected
        if (!empty($data['employee_function_id'])) {
            EmployeeFunctionAssignment::create([
                'tenant_id' => auth()->user()->tenant_id ?? 1,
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

    protected function createCompetencies(array $competencies): void
    {
        foreach ($competencies as $competency) {
            \App\Models\EmployeeQualification::create([
                'tenant_id' => auth()->user()->tenant_id ?? 1,
                'employee_id' => $this->employee->id,
                'competency_type_id' => $competency['competency_type_id'],
                'acquired_at' => $competency['acquired_at'] ?? now(),
                'expires_at' => $competency['expires_at'] ?? null,
                'certificate_number' => $competency['certificate_number'] ?? null,
                'is_verified' => $competency['is_verified'] ?? false,
                'status' => 'active',
                'notes' => $competency['notes'] ?? null,
            ]);
        }
    }

    protected function createMedicalExaminations(array $medicalExaminations): void
    {
        foreach ($medicalExaminations as $examination) {
            \App\Models\MedicalExamination::create([
                'tenant_id' => auth()->user()->tenant_id,
                'employee_id' => $this->employee->id,
                'medical_examination_type_id' => $examination['medical_examination_type_id'],
                'examination_date' => $examination['examination_date'] ?? now(),
                'valid_until' => $examination['valid_until'],
                'result' => $examination['result'],
                'examiner' => $examination['examiner'] ?? null,
                'status' => 'valid',
                'notes' => $examination['notes'] ?? null,
            ]);
        }
    }

    protected function createMonitoringAssignments(array $monitoringAssignments): void
    {
        foreach ($monitoringAssignments as $monitoring) {
            \App\Models\EmployeeMonitoring::create([
                'tenant_id' => auth()->user()->tenant_id,
                'employee_id' => $this->employee->id,
                'monitoring_cycle_id' => $monitoring['monitoring_cycle_id'],
                'start_date' => $monitoring['start_date'] ?? now(),
                'next_due_date' => $monitoring['next_due_date'],
                'is_active' => $monitoring['is_active'] ?? true,
                'status' => 'active',
                'notes' => $monitoring['notes'] ?? null,
            ]);
        }
    }

    protected function createDriverLicense(?array $driverLicense, array $additionalCertificates = []): void
    {
        if (!$driverLicense) {
            return;
        }

        $license = DrivingLicense::create([
            'tenant_id' => auth()->user()->tenant_id,
            'employee_id' => $this->employee->id,
            'license_number' => $driverLicense['license_number'],
            'issued_at' => $driverLicense['issued_at'],
            'valid_until' => $driverLicense['valid_until'],
            'issuing_authority' => $driverLicense['issuing_authority'],
            'restrictions' => $driverLicense['restrictions'] ?? null,
            'reported_to_authority' => $driverLicense['reported_to_authority'] ?? false,
            'reported_at' => $driverLicense['reported_at'] ?? null,
            'authority_reference' => $driverLicense['authority_reference'] ?? null,
            'reporting_notes' => $driverLicense['reporting_notes'] ?? null,
            'status' => 'active',
            'notes' => $driverLicense['notes'] ?? null,
        ]);

        foreach ($additionalCertificates as $certificate) {
            \App\Models\DrivingLicenseCertificate::create([
                'driving_license_id' => $license->id,
                'certificate_type' => $certificate['certificate_type'],
                'certificate_number' => $certificate['certificate_number'] ?? null,
                'issued_at' => $certificate['issued_at'],
                'valid_until' => $certificate['valid_until'] ?? null,
                'notes' => $certificate['notes'] ?? null,
            ]);
        }
    }

    protected function processAllSteps(): void
    {
        if (!$this->employee) {
            $this->createEmployee();
        }
    }
}