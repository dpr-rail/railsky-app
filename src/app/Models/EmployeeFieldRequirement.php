<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeFieldRequirement extends Model
{
    protected $fillable = [
        'employee_function_id',
        'field_name',
        'requirement_level',
        'display_order',
        'description',
        'validation_rules',
    ];

    protected $casts = [
        'validation_rules' => 'array',
        'display_order' => 'integer',
    ];

    // Requirement levels
    const LEVEL_HIDDEN = 'hidden';

    const LEVEL_OPTIONAL = 'optional';

    const LEVEL_REQUIRED = 'required';

    // Available employee fields (from employees table)
    // Note: first_name and last_name are NOT configurable (always required)
    public static function getAvailableFields(): array
    {
        return [
            // Configurable basic fields
            'employee_number' => 'Personalnummer',
            'birth_date' => 'Geburtsdatum',
            'nationality_code' => 'Nationalität',
            'email' => 'E-Mail',
            'phone' => 'Telefon',

            // Additional configurable fields
            'title' => 'Titel (Dr., Prof., etc.)',
            'birth_place' => 'Geburtsort',
            'gender' => 'Geschlecht',
            'mobile' => 'Mobiltelefon',
            'emergency_contact' => 'Notfallkontakt',
            'emergency_phone' => 'Notfalltelefon',
            'passport_photo' => 'Passfoto',

            // Address fields
            'street' => 'Straße',
            'house_number' => 'Hausnummer',
            'postal_code' => 'Postleitzahl',
            'city' => 'Stadt',
            'country' => 'Land',

            // Employment details
            'entry_date' => 'Eintrittsdatum',
            'exit_date' => 'Austrittsdatum',
            'employment_type' => 'Beschäftigungsart',
            'contract_type' => 'Vertragsart',
            'contract_end_date' => 'Vertragsende',
            'weekly_hours' => 'Wochenstunden',
            'vacation_days' => 'Urlaubstage',
            'department' => 'Abteilung',
            'position' => 'Position',

            // Bank details
            'bank_name' => 'Bankname',
            'iban' => 'IBAN',
            'bic' => 'BIC',

            // Social insurance
            'social_security_number' => 'Sozialversicherungsnummer',
            'tax_id' => 'Steuer-ID',
            'tax_class' => 'Steuerklasse',
            'health_insurance' => 'Krankenversicherung',
            'pension_insurance_number' => 'Rentenversicherungsnummer',

            // Other
            'notes' => 'Notizen',
        ];
    }

    // Get field requirements for a specific context
    public static function getFieldsForContext(?int $employeeFunctionId = null): array
    {
        // Start with tenant-wide settings
        $tenantWide = self::whereNull('employee_function_id')->get()->keyBy('field_name');

        // If a function is specified, merge with function-specific settings
        if ($employeeFunctionId) {
            $functionSpecific = self::where('employee_function_id', $employeeFunctionId)
                ->get()
                ->keyBy('field_name');

            // Function-specific overrides tenant-wide
            $tenantWide = $tenantWide->merge($functionSpecific);
        }

        return $tenantWide->toArray();
    }

    // Get only required fields for a context
    public static function getRequiredFields(?int $employeeFunctionId = null): array
    {
        $fields = self::getFieldsForContext($employeeFunctionId);

        return collect($fields)
            ->filter(fn ($field) => $field['requirement_level'] === self::LEVEL_REQUIRED)
            ->pluck('field_name')
            ->toArray();
    }

    // Get only optional fields for a context
    public static function getOptionalFields(?int $employeeFunctionId = null): array
    {
        $fields = self::getFieldsForContext($employeeFunctionId);

        return collect($fields)
            ->filter(fn ($field) => $field['requirement_level'] === self::LEVEL_OPTIONAL)
            ->pluck('field_name')
            ->toArray();
    }

    // Get hidden fields for a context
    public static function getHiddenFields(?int $employeeFunctionId = null): array
    {
        $fields = self::getFieldsForContext($employeeFunctionId);

        return collect($fields)
            ->filter(fn ($field) => $field['requirement_level'] === self::LEVEL_HIDDEN)
            ->pluck('field_name')
            ->toArray();
    }

    // Check if a field should be displayed
    public static function shouldDisplayField(string $fieldName, ?int $employeeFunctionId = null): bool
    {
        $fields = self::getFieldsForContext($employeeFunctionId);

        if (! isset($fields[$fieldName])) {
            // Default to optional if not configured
            return true;
        }

        return $fields[$fieldName]['requirement_level'] !== self::LEVEL_HIDDEN;
    }

    // Check if a field is required
    public static function isFieldRequired(string $fieldName, ?int $employeeFunctionId = null): bool
    {
        $fields = self::getFieldsForContext($employeeFunctionId);

        if (! isset($fields[$fieldName])) {
            // Default to not required if not configured
            return false;
        }

        return $fields[$fieldName]['requirement_level'] === self::LEVEL_REQUIRED;
    }

    // Relationships
    public function employeeFunction(): BelongsTo
    {
        return $this->belongsTo(EmployeeFunction::class);
    }

    // Scopes
    public function scopeTenantWide($query)
    {
        return $query->whereNull('employee_function_id');
    }

    public function scopeForFunction($query, int $functionId)
    {
        return $query->where('employee_function_id', $functionId);
    }

    public function scopeRequired($query)
    {
        return $query->where('requirement_level', self::LEVEL_REQUIRED);
    }

    public function scopeOptional($query)
    {
        return $query->where('requirement_level', self::LEVEL_OPTIONAL);
    }

    public function scopeHidden($query)
    {
        return $query->where('requirement_level', self::LEVEL_HIDDEN);
    }

    // Helper methods
    public function isTenantWide(): bool
    {
        return is_null($this->employee_function_id);
    }

    public function isFunctionSpecific(): bool
    {
        return ! is_null($this->employee_function_id);
    }

    public function isRequired(): bool
    {
        return $this->requirement_level === self::LEVEL_REQUIRED;
    }

    public function isOptional(): bool
    {
        return $this->requirement_level === self::LEVEL_OPTIONAL;
    }

    public function isHidden(): bool
    {
        return $this->requirement_level === self::LEVEL_HIDDEN;
    }

    public function getFieldLabelAttribute(): string
    {
        $availableFields = self::getAvailableFields();

        return $availableFields[$this->field_name] ?? $this->field_name;
    }

    public function getScopeDescriptionAttribute(): string
    {
        if ($this->isTenantWide()) {
            return 'Tenantweit';
        }

        return $this->employeeFunction
            ? "Funktion: {$this->employeeFunction->name}"
            : 'Unbekannte Funktion';
    }
}
