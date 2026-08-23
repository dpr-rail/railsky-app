<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeFunction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'name_de',
        'code',
        'description',
        'description_de',
        'requires_medical_exam',
        'required_medical_exam_types',
        'requires_qualifications',
        'requires_language_skills',
        'requires_monitoring',
        'is_safety_critical',
        'is_driver_function',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'required_medical_exam_types' => 'json',
        'requires_medical_exam' => 'boolean',
        'requires_qualifications' => 'boolean',
        'requires_language_skills' => 'boolean',
        'requires_monitoring' => 'boolean',
        'is_safety_critical' => 'boolean',
        'is_driver_function' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'de' && $this->name_de
            ? $this->name_de
            : $this->name;
    }

    public function getDisplayDescriptionAttribute(): ?string
    {
        return app()->getLocale() === 'de' && $this->description_de
            ? $this->description_de
            : $this->description;
    }

    /**
     * Get the required medical examination types for this function
     */
    public function getRequiredMedicalExamTypes()
    {
        if (! $this->requires_medical_exam || empty($this->required_medical_exam_types)) {
            return collect();
        }

        return MedicalExaminationType::whereIn('id', $this->required_medical_exam_types)->get();
    }

    /**
     * Boot method to add model event listeners
     */
    protected static function boot()
    {
        parent::boot();

        // Ensure only one driver function can exist
        static::saving(function ($function) {
            if ($function->is_driver_function) {
                // Check if another driver function already exists
                $existingDriverFunction = static::where('is_driver_function', true)
                    ->where('id', '!=', $function->id)
                    ->first();

                if ($existingDriverFunction) {
                    throw new \Exception("Es kann nur eine Triebfahrzeugführer-Funktion im System geben. Bitte deaktivieren Sie zuerst die Funktion '{$existingDriverFunction->name}'.");
                }
            }
        });
    }

    /**
     * Scope to get driver functions
     */
    public function scopeDriverFunctions($query)
    {
        return $query->where('is_driver_function', true);
    }

    /**
     * Check if this is the driver function
     */
    public function isDriverFunction(): bool
    {
        return $this->is_driver_function === true;
    }

    public function assignments()
    {
        return $this->hasMany(EmployeeFunctionAssignment::class);
    }

    public function employees()
    {
        return $this->belongsToMany(Employee::class, 'employee_function_assignments')
            ->withPivot(['assigned_at', 'valid_until', 'is_primary', 'is_active', 'notes'])
            ->withTimestamps();
    }

    public function competencyTypes()
    {
        return $this->hasMany(QualificationType::class);
    }

    public function mandatoryCompetencies()
    {
        return $this->hasMany(QualificationType::class)->where('is_mandatory', true);
    }
}
