<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAssessmentApproval extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_assessment_id',
        'approver_user_id',
        'approver_employee_id',
        'approver_type',
        'approval_order',
        'status',
        'comments',
        'approved_at',
    ];

    protected $casts = [
        'approval_order' => 'integer',
        'approved_at' => 'datetime',
    ];

    /**
     * Get the exam assessment
     */
    public function examAssessment(): BelongsTo
    {
        return $this->belongsTo(ExamAssessment::class);
    }

    /**
     * Get the approver user
     */
    public function approverUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_user_id');
    }

    /**
     * Get the approver employee
     */
    public function approverEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approver_employee_id');
    }

    /**
     * Scope to pending approvals
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to approved
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope to rejected
     */
    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    /**
     * Check if approved
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Check if rejected
     */
    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * Check if pending
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Scope to examiner approvals
     */
    public function scopeExaminer($query)
    {
        return $query->where('approver_type', 'examiner');
    }

    /**
     * Scope to manager approvals
     */
    public function scopeManager($query)
    {
        return $query->where('approver_type', 'manager');
    }

    /**
     * Scope ordered by approval order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('approval_order');
    }

    /**
     * Approve this assessment step
     */
    public function approve(?string $comments = null): void
    {
        $this->status = 'approved';
        $this->comments = $comments;
        $this->approved_at = now();
        $this->save();
    }

    /**
     * Reject this assessment step
     */
    public function reject(string $comments): void
    {
        $this->status = 'rejected';
        $this->comments = $comments;
        $this->approved_at = now();
        $this->save();
    }
}
