<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'name_de',
        'code',
        'description',
        'description_de',
        'is_active',
    ];

    protected $casts = [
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
     * Get the sequences for this exam type
     */
    public function sequences(): HasMany
    {
        return $this->hasMany(ExamTypeSequence::class);
    }

    /**
     * Get the registration forms for this exam type
     */
    public function registrationForms(): HasMany
    {
        return $this->hasMany(ExamRegistrationForm::class);
    }

    /**
     * Get the assessment forms for this exam type
     */
    public function assessmentForms(): HasMany
    {
        return $this->hasMany(ExamAssessmentForm::class);
    }

    /**
     * Get the certificate layouts for this exam type
     */
    public function certificateLayouts(): HasMany
    {
        return $this->hasMany(ExamCertificateLayout::class);
    }

    /**
     * Get the eligibility criteria for this exam type
     */
    public function eligibilityCriteria(): HasMany
    {
        return $this->hasMany(ExamEligibilityCriterion::class);
    }

    /**
     * Get the registrations for this exam type
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(ExamRegistration::class);
    }

    /**
     * Scope to only active exam types
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
