<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingFeedbackForm extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'form_type',
        'schema',
        'is_active',
    ];

    protected $casts = [
        'schema' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Get the training content types associated with this form
     */
    public function trainingContentTypes(): BelongsToMany
    {
        return $this->belongsToMany(
            TrainingContentType::class,
            'training_content_type_feedback_forms',
            'training_feedback_form_id',
            'training_content_type_id'
        )->withPivot([
            'trainee_must_complete',
            'trainer_must_complete',
            'trainee_can_see_trainer_feedback',
            'trainer_can_see_trainee_feedback',
            'trainer_must_confirm_trainee_feedback',
        ])->withTimestamps();
    }

    /**
     * Get the feedback responses
     */
    public function responses(): HasMany
    {
        return $this->hasMany(TrainingFeedbackResponse::class);
    }

    /**
     * Scope to only active forms
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope by form type
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('form_type', $type);
    }

    /**
     * Check if form has bad result fields
     */
    public function hasBadResultFields(): bool
    {
        foreach ($this->schema as $field) {
            if (isset($field['bad_result_threshold']) || isset($field['bad_results'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Identify bad result fields in responses
     */
    public function identifyBadResults(array $responses): array
    {
        $badResults = [];

        foreach ($this->schema as $field) {
            $key = $field['key'];
            $value = $responses[$key] ?? null;

            if ($value === null) {
                continue;
            }

            // Check numeric threshold
            if (isset($field['bad_result_threshold']) && is_numeric($value)) {
                if ($value <= $field['bad_result_threshold']) {
                    $badResults[] = $key;
                }
            }

            // Check explicit bad values
            if (isset($field['bad_results']) && is_array($field['bad_results'])) {
                if (in_array($value, $field['bad_results'])) {
                    $badResults[] = $key;
                }
            }
        }

        return $badResults;
    }
}
