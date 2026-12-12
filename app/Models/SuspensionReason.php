<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuspensionReason extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'name_de',
        'code',
        'description',
        'description_de',
        'category',
        'default_duration_days',
        'max_duration_days',
        'requires_review',
        'automatic_review_interval_days',
        'appeal_allowed',
        'appeal_period_days',
        'escalation_authority',
        'template_action_plan',
        'template_conditions',
        'severity_level',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'requires_review' => 'boolean',
        'appeal_allowed' => 'boolean',
        'is_active' => 'boolean',
        'default_duration_days' => 'integer',
        'max_duration_days' => 'integer',
        'automatic_review_interval_days' => 'integer',
        'appeal_period_days' => 'integer',
        'sort_order' => 'integer',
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

    // Categories
    const CATEGORIES = [
        'safety_violation' => 'Sicherheitsverletzung',
        'disciplinary' => 'Disziplinarisch',
        'competency' => 'Kompetenz',
        'medical' => 'Medizinisch',
        'legal' => 'Rechtlich',
        'administrative' => 'Administrativ',
    ];

    // Severity Levels
    const SEVERITY_LEVELS = [
        'low' => 'Niedrig',
        'medium' => 'Mittel',
        'high' => 'Hoch',
        'critical' => 'Kritisch',
    ];

    public function employeeSuspensions(): HasMany
    {
        return $this->hasMany(EmployeeSuspension::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    public function scopeBySeverity($query, $severity)
    {
        return $query->where('severity_level', $severity);
    }

    public function getDefaultEndDate(): ?Carbon
    {
        if (! $this->default_duration_days) {
            return null;
        }

        return now()->addDays($this->default_duration_days);
    }

    public function getAppealDeadline(): ?Carbon
    {
        if (! $this->appeal_allowed || ! $this->appeal_period_days) {
            return null;
        }

        return now()->addDays($this->appeal_period_days);
    }
}
