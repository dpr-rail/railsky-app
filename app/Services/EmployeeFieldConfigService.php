<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeFieldRequirement;
use App\Models\Nationality;
use App\Models\Settings;
use Filament\Forms;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Component;

class EmployeeFieldConfigService
{
    /**
     * Generate form components for configured employee fields
     *
     * @param  int|null  $employeeFunctionId  If null, returns tenant-wide fields only
     * @param  string  $prefix  Prefix for field names (e.g., 'employee.')
     * @return array Array of Filament form components
     */
    public function generateFormComponents(?int $employeeFunctionId = null, string $prefix = 'employee.'): array
    {
        $fields = EmployeeFieldRequirement::getFieldsForContext($employeeFunctionId);
        $components = [];

        foreach ($fields as $field) {
            // Skip hidden fields
            if ($field['requirement_level'] === EmployeeFieldRequirement::LEVEL_HIDDEN) {
                continue;
            }

            $component = $this->createComponentForField(
                $field['field_name'],
                $prefix,
                $field['requirement_level'] === EmployeeFieldRequirement::LEVEL_REQUIRED
            );

            if ($component) {
                $components[] = $component;
            }
        }

        // Sort by display_order
        usort($components, function ($a, $b) use ($fields, $prefix) {
            $aName = str_replace($prefix, '', $a->getName());
            $bName = str_replace($prefix, '', $b->getName());

            $aOrder = $fields[$aName]['display_order'] ?? 999;
            $bOrder = $fields[$bName]['display_order'] ?? 999;

            return $aOrder <=> $bOrder;
        });

        return $components;
    }

    /**
     * Get only tenant-wide fields (not function-specific)
     */
    public function getTenantWideFields(string $prefix = 'employee.'): array
    {
        $fields = EmployeeFieldRequirement::whereNull('employee_function_id')
            ->where('requirement_level', '!=', EmployeeFieldRequirement::LEVEL_HIDDEN)
            ->orderBy('display_order')
            ->get();

        $components = [];

        foreach ($fields as $field) {
            $component = $this->createComponentForField(
                $field->field_name,
                $prefix,
                $field->requirement_level === EmployeeFieldRequirement::LEVEL_REQUIRED
            );

            if ($component) {
                $components[] = $component;
            }
        }

        return $components;
    }

    /**
     * Get function-specific fields only (not tenant-wide)
     */
    public function getFunctionSpecificFields(int $employeeFunctionId, string $prefix = 'employee.'): array
    {
        $fields = EmployeeFieldRequirement::where('employee_function_id', $employeeFunctionId)
            ->where('requirement_level', '!=', EmployeeFieldRequirement::LEVEL_HIDDEN)
            ->orderBy('display_order')
            ->get();

        $components = [];

        foreach ($fields as $field) {
            $component = $this->createComponentForField(
                $field->field_name,
                $prefix,
                $field->requirement_level === EmployeeFieldRequirement::LEVEL_REQUIRED
            );

            if ($component) {
                $components[] = $component;
            }
        }

        return $components;
    }

    /**
     * Get ALL function-specific fields from ALL functions with visibility conditions
     * This preserves field state during Livewire re-renders
     *
     * @param  string  $selectedFunctionFieldName  Name of the field that holds selected function ID (e.g., 'employee_function_id')
     * @param  string  $prefix  Prefix for field names (e.g., 'employee.')
     * @return array Array of Filament form components with visibility conditions
     */
    public function getAllFunctionSpecificFieldsWithVisibility(string $selectedFunctionFieldName, string $prefix = 'employee.'): array
    {
        // Get all function-specific field requirements
        $allFunctionFields = EmployeeFieldRequirement::whereNotNull('employee_function_id')
            ->where('requirement_level', '!=', EmployeeFieldRequirement::LEVEL_HIDDEN)
            ->orderBy('employee_function_id')
            ->orderBy('display_order')
            ->get()
            ->groupBy('employee_function_id');

        $components = [];

        // Create components for each function's fields with visibility condition
        foreach ($allFunctionFields as $functionId => $fields) {
            foreach ($fields as $field) {
                $component = $this->createComponentForField(
                    $field->field_name,
                    $prefix,
                    $field->requirement_level === EmployeeFieldRequirement::LEVEL_REQUIRED
                );

                if ($component) {
                    // Add visibility condition based on selected function
                    $component->visible(fn (callable $get) => $get($selectedFunctionFieldName) == $functionId);

                    // IMPORTANT: Ensure field is always dehydrated even when not visible
                    // This prevents data loss when switching between functions
                    // EXCEPTION: FileUpload fields need special handling to prevent string/array conflicts
                    if (method_exists($component, 'dehydrated') && ! ($component instanceof FileUpload)) {
                        $component->dehydrated(true);
                    }

                    $components[] = $component;
                }
            }
        }

        return $components;
    }

    /**
     * Create a Filament form component for a specific field
     */
    private function createComponentForField(string $fieldName, string $prefix, bool $isRequired): ?Component
    {
        $fullName = $prefix.$fieldName;
        $label = $this->getFieldLabel($fieldName);

        return match ($fieldName) {
            // Configurable basic fields (first_name and last_name are always shown and required)
            'employee_number' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(50)
                ->unique(Employee::class, 'employee_number', ignoreRecord: true)
                ->required($isRequired),

            'birth_date' => Forms\Components\DatePicker::make($fullName)
                ->label($label)
                ->native(false)
                ->displayFormat('d.m.Y')
                ->maxDate(now())
                ->closeOnDateSelection()
                ->required($isRequired),

            'nationality_code' => Forms\Components\Select::make($fullName)
                ->label($label)
                ->options(Nationality::getForSelect())
                ->searchable()
                ->default(fn () => Settings::current()->default_nationality_code ?? 'DE')
                ->required($isRequired),

            'email' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->email()
                ->unique(Employee::class, 'email', ignoreRecord: true)
                ->maxLength(255)
                ->required($isRequired),

            'phone' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->tel()
                ->maxLength(50)
                ->required($isRequired),

            // Additional configurable fields
            'title' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(255)
                ->required($isRequired),

            'birth_place' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(255)
                ->required($isRequired),

            'gender' => Forms\Components\Select::make($fullName)
                ->label($label)
                ->options([
                    'male' => 'Männlich',
                    'female' => 'Weiblich',
                    'other' => 'Divers',
                ])
                ->required($isRequired),

            'mobile' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->tel()
                ->maxLength(50)
                ->required($isRequired),

            'emergency_contact' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(255)
                ->required($isRequired),

            'emergency_phone' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->tel()
                ->maxLength(50)
                ->required($isRequired),

            'passport_photo' => FileUpload::make($fullName)
                ->label($label)
                ->directory('passport-photos')
                ->image()
                ->imageEditor()
                ->imageEditorMode(2) // Crop mode
                ->imageEditorEmptyFillColor('#000000')
                ->imageEditorAspectRatios([
                    null, // Free crop
                    '4:5', // Passport photo ratio (20mm x 25mm)
                ])
                ->imageResizeMode('cover')
                ->imageResizeTargetWidth('200')
                ->imageResizeTargetHeight('250')
                ->imageCropAspectRatio('4:5')
                ->maxSize(5120)
                ->acceptedFileTypes(['image/jpeg', 'image/png'])
                ->required($isRequired)
                ->columnSpanFull()
                ->default(null)
                ->helperText('Passfoto im Format 20mm x 25mm (4:5 Seitenverhältnis). Nach dem Upload können Sie das Bild zuschneiden.'),

            'street' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(255)
                ->required($isRequired),

            'house_number' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(50)
                ->required($isRequired),

            'postal_code' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(20)
                ->required($isRequired),

            'city' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(255)
                ->required($isRequired),

            'country' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(255)
                ->default('Germany')
                ->required($isRequired),

            'entry_date' => Forms\Components\DatePicker::make($fullName)
                ->label($label)
                ->native(false)
                ->displayFormat('d.m.Y')
                ->default(now()->format('Y-m-d'))
                ->required($isRequired),

            'exit_date' => Forms\Components\DatePicker::make($fullName)
                ->label($label)
                ->native(false)
                ->displayFormat('d.m.Y')
                ->required($isRequired),

            'employment_type' => Forms\Components\Select::make($fullName)
                ->label($label)
                ->options([
                    'full_time' => 'Vollzeit',
                    'part_time' => 'Teilzeit',
                    'mini_job' => 'Minijob',
                    'working_student' => 'Werkstudent',
                    'apprentice' => 'Auszubildender',
                    'intern' => 'Praktikant',
                ])
                ->required($isRequired),

            'contract_type' => Forms\Components\Select::make($fullName)
                ->label($label)
                ->options([
                    'permanent' => 'Unbefristet',
                    'temporary' => 'Befristet',
                    'freelance' => 'Freiberufler',
                ])
                ->required($isRequired),

            'contract_end_date' => Forms\Components\DatePicker::make($fullName)
                ->label($label)
                ->native(false)
                ->displayFormat('d.m.Y')
                ->required($isRequired),

            'weekly_hours' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->numeric()
                ->step(0.01)
                ->minValue(0)
                ->maxValue(168)
                ->required($isRequired),

            'vacation_days' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->numeric()
                ->integer()
                ->minValue(0)
                ->maxValue(365)
                ->required($isRequired),

            'department' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(255)
                ->required($isRequired),

            'position' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(255)
                ->required($isRequired),

            'bank_name' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(255)
                ->required($isRequired),

            'iban' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(50)
                ->required($isRequired),

            'bic' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(20)
                ->required($isRequired),

            'social_security_number' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(50)
                ->required($isRequired),

            'tax_id' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(50)
                ->required($isRequired),

            'tax_class' => Forms\Components\Select::make($fullName)
                ->label($label)
                ->options([
                    '1' => 'Steuerklasse 1',
                    '2' => 'Steuerklasse 2',
                    '3' => 'Steuerklasse 3',
                    '4' => 'Steuerklasse 4',
                    '5' => 'Steuerklasse 5',
                    '6' => 'Steuerklasse 6',
                ])
                ->required($isRequired),

            'health_insurance' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(255)
                ->required($isRequired),

            'pension_insurance_number' => Forms\Components\TextInput::make($fullName)
                ->label($label)
                ->maxLength(50)
                ->required($isRequired),

            'notes' => Forms\Components\Textarea::make($fullName)
                ->label($label)
                ->rows(3)
                ->columnSpanFull()
                ->required($isRequired),

            default => null,
        };
    }

    /**
     * Get label for a field
     */
    private function getFieldLabel(string $fieldName): string
    {
        $labels = EmployeeFieldRequirement::getAvailableFields();

        return $labels[$fieldName] ?? $fieldName;
    }

    /**
     * Check if any function-specific fields exist for a function
     */
    public function hasFunctionSpecificFields(int $employeeFunctionId): bool
    {
        return EmployeeFieldRequirement::where('employee_function_id', $employeeFunctionId)
            ->where('requirement_level', '!=', EmployeeFieldRequirement::LEVEL_HIDDEN)
            ->exists();
    }
}
