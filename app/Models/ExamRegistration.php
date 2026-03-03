<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamRegistration extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'exam_type_id',
        'exam_type_sequence_id',
        'exam_registration_form_id',
        'form_responses',
        'uploaded_files',
        'status',
        'rejection_reason',
        'approved_by_user_id',
        'approved_at',
        'scheduled_date',
    ];

    protected $casts = [
        'form_responses' => 'array',
        'uploaded_files' => 'array',
        'approved_at' => 'datetime',
        'scheduled_date' => 'datetime',
    ];

    /**
     * Get the candidate (employee)
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get the exam type
     */
    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class);
    }

    /**
     * Get the exam type sequence
     */
    public function examTypeSequence(): BelongsTo
    {
        return $this->belongsTo(ExamTypeSequence::class);
    }

    /**
     * Get the registration form
     */
    public function registrationForm(): BelongsTo
    {
        return $this->belongsTo(ExamRegistrationForm::class, 'exam_registration_form_id');
    }

    /**
     * Get the user who approved this registration
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    /**
     * Get the exam session for this registration
     */
    public function examSession(): HasOne
    {
        return $this->hasOne(ExamSession::class);
    }

    /**
     * Scope to only submitted registrations
     */
    public function scopeSubmitted($query)
    {
        return $query->where('status', 'submitted');
    }

    /**
     * Scope to only approved registrations
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope to only scheduled registrations
     */
    public function scopeScheduled($query)
    {
        return $query->where('status', 'scheduled');
    }

    /**
     * Check if registration is editable
     */
    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'rejected']);
    }

    /**
     * Check if registration can be approved
     */
    public function canBeApproved(): bool
    {
        return $this->status === 'submitted';
    }
}
