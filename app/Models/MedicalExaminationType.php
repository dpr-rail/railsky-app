<?php

namespace App\Models;

use App\Models\Concerns\HasFunctionRequirement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicalExaminationType extends Model
{
    use HasFunctionRequirement, SoftDeletes;

    protected $fillable = [
        'name',
        'name_de',
        'code',
        'description',
        'description_de',
        'type',
        'validity_months',
        'renewal_reminder_days',
        'required_for_functions',
        'age_requirements',
        'requires_external_provider',
        'external_provider_requirements',
        'standard_cost',
        'is_mandatory',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'required_for_functions' => 'json',
        'age_requirements' => 'json',
        'requires_external_provider' => 'boolean',
        'standard_cost' => 'decimal:2',
        'is_mandatory' => 'boolean',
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
     * Get the examination interval in months based on employee age
     *
     * @param  int  $age  Employee age
     * @return int Interval in months
     */
    public function getExaminationIntervalForAge(int $age): int
    {
        $requirements = $this->age_requirements ?? [];

        // Default fallback
        if (empty($requirements)) {
            return $this->validity_months ?? 36; // 3 years default
        }

        // Sort by age ascending to find the correct bracket
        usort($requirements, fn ($a, $b) => $a['min_age'] <=> $b['min_age']);

        foreach ($requirements as $requirement) {
            $minAge = $requirement['min_age'] ?? 0;
            $maxAge = $requirement['max_age'] ?? 999;

            if ($age >= $minAge && $age <= $maxAge) {
                return $requirement['interval_months'] ?? $this->validity_months ?? 36;
            }
        }

        return $this->validity_months ?? 36;
    }

    /**
     * Get next examination date based on employee age and last examination
     * Takes into account that age groups might change during validity period
     *
     * @param  int  $age  Employee age at time of examination
     * @param  \Carbon\Carbon|null  $lastExamination  Last examination date
     * @param  \Carbon\Carbon|null  $birthDate  Employee birth date for accurate age transition calculation
     */
    public function getNextExaminationDate(int $age, $lastExamination = null, $birthDate = null): \Carbon\Carbon
    {
        $baseDate = $lastExamination ?? now();
        $requirements = $this->age_requirements ?? [];

        if (empty($requirements)) {
            // Fallback to default validity_months
            return $baseDate->addMonths($this->validity_months ?? 36);
        }

        // Sort requirements by age
        usort($requirements, fn ($a, $b) => $a['min_age'] <=> $b['min_age']);

        // Start with current interval
        $currentInterval = $this->getExaminationIntervalForAge($age);
        $nextDate = $baseDate->copy()->addMonths($currentInterval);

        // Check if person will enter a more restrictive age bracket during the validity period
        foreach ($requirements as $requirement) {
            $minAge = $requirement['min_age'] ?? 0;
            $intervalMonths = $requirement['interval_months'] ?? $currentInterval;

            // Only check if this age group has shorter intervals (more restrictive)
            if ($intervalMonths < $currentInterval && $age < $minAge) {
                // Calculate when they turn this age
                if ($birthDate) {
                    // Use actual birth date for precise calculation
                    $nextBirthday = $birthDate->copy()->addYears($minAge);
                    $ageChangeDate = $nextBirthday;
                } else {
                    // Fallback: assume birthday = examination date
                    $ageChangeDate = $baseDate->copy()->addYears($minAge - $age);
                }

                // If they reach this more restrictive age group before the calculated next examination
                if ($ageChangeDate->isBefore($nextDate)) {
                    // The next examination should be due after the new interval from the age change date
                    // This gives them the full benefit of the current interval, then applies new rule
                    $restrictiveNextDate = $ageChangeDate->copy()->addMonths($intervalMonths);
                    $nextDate = $restrictiveNextDate;
                    break; // Take the first (earliest) more restrictive age group
                }
            }
        }

        return $nextDate;
    }

    /**
     * Get all medical examinations of this type
     */
    public function medicalExaminations(): HasMany
    {
        return $this->hasMany(MedicalExamination::class);
    }
}
