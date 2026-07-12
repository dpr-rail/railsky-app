<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingContentType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'name_de',
        'code',
        'description',
        'description_de',
        'measurement_unit',
        'minimum_duration',
        'has_alternative_ratio',
        'alternative_ratio_label',
        'alternative_ratio_value',
        'is_active',
    ];

    protected $casts = [
        'minimum_duration' => 'decimal:2',
        'has_alternative_ratio' => 'boolean',
        'alternative_ratio_value' => 'decimal:2',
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
     * Get the requirements for this content type
     */
    public function requirements(): HasMany
    {
        return $this->hasMany(TrainingContentRequirement::class);
    }

    /**
     * Get the feedback forms associated with this content type
     */
    public function feedbackForms(): BelongsToMany
    {
        return $this->belongsToMany(
            TrainingFeedbackForm::class,
            'training_content_type_feedback_forms',
            'training_content_type_id',
            'training_feedback_form_id'
        )->withPivot([
            'trainee_must_complete',
            'trainer_must_complete',
            'trainee_can_see_trainer_feedback',
            'trainer_can_see_trainee_feedback',
            'trainer_must_confirm_trainee_feedback',
        ])->withTimestamps();
    }

    /**
     * Get the assignment content items for this type
     */
    public function assignmentContentItems(): HasMany
    {
        return $this->hasMany(TrainingAssignmentContentItem::class);
    }

    /**
     * Scope to only active types
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
