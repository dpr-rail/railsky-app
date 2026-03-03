<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingFeedbackResponse extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'training_content_learning_record_id',
        'training_route_location_learning_record_id',
        'training_feedback_form_id',
        'submitted_by_employee_id',
        'responder_type',
        'responses',
        'uploaded_files',
        'has_bad_results',
        'bad_result_fields',
        'status',
        'submitted_at',
        'confirmed_at',
    ];

    protected $casts = [
        'responses' => 'array',
        'uploaded_files' => 'array',
        'has_bad_results' => 'boolean',
        'bad_result_fields' => 'array',
        'submitted_at' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    /**
     * Get the training content learning record
     */
    public function trainingContentLearningRecord(): BelongsTo
    {
        return $this->belongsTo(TrainingContentLearningRecord::class);
    }

    /**
     * Get the training route/location learning record
     */
    public function trainingRouteLocationLearningRecord(): BelongsTo
    {
        return $this->belongsTo(TrainingRouteLocationLearningRecord::class);
    }

    /**
     * Get the feedback form
     */
    public function trainingFeedbackForm(): BelongsTo
    {
        return $this->belongsTo(TrainingFeedbackForm::class);
    }

    /**
     * Get the employee who submitted
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'submitted_by_employee_id');
    }

    /**
     * Scope to responses with bad results
     */
    public function scopeWithBadResults($query)
    {
        return $query->where('has_bad_results', true);
    }

    /**
     * Scope by responder type
     */
    public function scopeByResponderType($query, string $type)
    {
        return $query->where('responder_type', $type);
    }

    /**
     * Scope to submitted responses
     */
    public function scopeSubmitted($query)
    {
        return $query->where('status', 'submitted');
    }

    /**
     * Scope to confirmed responses
     */
    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }
}
