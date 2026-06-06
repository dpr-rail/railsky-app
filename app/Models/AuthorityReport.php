<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AuthorityReport extends Model
{
    use HasFactory, SoftDeletes;

    // Report types
    const TYPE_EMPLOYMENT_START = 'employment_start';

    const TYPE_EMPLOYMENT_END = 'employment_end';

    const TYPE_COMPETENCE_CHECK = 'competence_check';

    const TYPE_INFORMAL = 'informal_correspondence';

    // Status types
    const STATUS_DRAFT = 'draft';

    const STATUS_PENDING_REVIEW = 'pending_review';

    const STATUS_QUEUED = 'queued';

    const STATUS_SENT = 'sent';

    const STATUS_FAILED = 'failed';

    // Direction types
    const DIRECTION_OUTGOING = 'outgoing';

    const DIRECTION_INCOMING = 'incoming';

    protected $fillable = [
        'tenant_id',
        'employee_id',
        'additional_certificate_id',
        'employee_function_assignment_id',
        'employee_monitoring_event_execution_id',
        'report_type',
        'status',
        'thread_id',
        'parent_id',
        'direction',
        'subject',
        'body',
        'pdf_path',
        'signature_user_id',
        'timeline_data',
        'attachments',
        'email_to',
        'email_from',
        'sent_at',
        'sent_by_user_id',
        'error_message',
        'retry_count',
        'last_retry_at',
        'notes',
    ];

    protected $casts = [
        'timeline_data' => 'array',
        'attachments' => 'array',
        'sent_at' => 'datetime',
        'last_retry_at' => 'datetime',
        'retry_count' => 'integer',
    ];

    // Relationships
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function additionalCertificate(): BelongsTo
    {
        return $this->belongsTo(AdditionalCertificate::class);
    }

    public function functionAssignment(): BelongsTo
    {
        return $this->belongsTo(EmployeeFunctionAssignment::class, 'employee_function_assignment_id');
    }

    public function monitoringEventExecution(): BelongsTo
    {
        return $this->belongsTo(EmployeeMonitoringEventExecution::class, 'employee_monitoring_event_execution_id');
    }

    public function signatureUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signature_user_id');
    }

    public function sentByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by_user_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(AuthorityReport::class, 'parent_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(AuthorityReport::class, 'parent_id');
    }

    // State machine methods

    /**
     * Check if report can be sent
     */
    public function canSend(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_PENDING_REVIEW, self::STATUS_FAILED]);
    }

    /**
     * Move to review status
     */
    public function moveToReview(): void
    {
        if ($this->status === self::STATUS_DRAFT) {
            $this->update(['status' => self::STATUS_PENDING_REVIEW]);
        }
    }

    /**
     * Queue for sending
     */
    public function queueForSending(): void
    {
        if ($this->canSend()) {
            $this->update(['status' => self::STATUS_QUEUED]);
        }
    }

    /**
     * Mark as successfully sent
     */
    public function markAsSent(): void
    {
        $this->update([
            'status' => self::STATUS_SENT,
            'sent_at' => now(),
            'error_message' => null,
        ]);
    }

    /**
     * Mark as failed with error message
     */
    public function markAsFailed(string $error): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'error_message' => $error,
            'last_retry_at' => now(),
        ]);
    }

    // Thread management

    /**
     * Generate unique thread ID
     */
    public function generateThreadId(): string
    {
        return 'RAIL-'.$this->id;
    }

    /**
     * Get root of thread conversation
     */
    public function getThreadRoot(): ?self
    {
        if (! $this->parent_id) {
            return $this;
        }

        return $this->parent->getThreadRoot();
    }

    /**
     * Get all messages in thread (including this one)
     */
    public function getThreadMessages(): \Illuminate\Database\Eloquent\Collection
    {
        $root = $this->getThreadRoot();
        if (! $root) {
            return collect([$this]);
        }

        return self::where('thread_id', $root->thread_id)
            ->orderBy('created_at', 'asc')
            ->get();
    }

    // Scopes

    /**
     * Scope to draft reports
     */
    public function scopeDrafts($query)
    {
        return $query->whereIn('status', [self::STATUS_DRAFT, self::STATUS_PENDING_REVIEW]);
    }

    /**
     * Scope to sent reports
     */
    public function scopeSent($query)
    {
        return $query->where('status', self::STATUS_SENT);
    }

    /**
     * Scope to failed reports
     */
    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    /**
     * Scope by employee
     */
    public function scopeByEmployee($query, $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    /**
     * Scope by report type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('report_type', $type);
    }

    /**
     * Scope to formal reports (PDF-based)
     */
    public function scopeFormal($query)
    {
        return $query->whereIn('report_type', [
            self::TYPE_EMPLOYMENT_START,
            self::TYPE_EMPLOYMENT_END,
            self::TYPE_COMPETENCE_CHECK,
        ]);
    }

    /**
     * Scope to informal correspondence
     */
    public function scopeInformal($query)
    {
        return $query->where('report_type', self::TYPE_INFORMAL);
    }

    // Accessors

    /**
     * Get human-readable report type
     */
    public function getReportTypeNameAttribute(): string
    {
        return match ($this->report_type) {
            self::TYPE_EMPLOYMENT_START => 'Aufnahme einer Beschäftigung',
            self::TYPE_EMPLOYMENT_END => 'Beendigung einer Beschäftigung',
            self::TYPE_COMPETENCE_CHECK => 'Überprüfung der Fachkenntnisse',
            self::TYPE_INFORMAL => 'Informelle Korrespondenz',
            default => $this->report_type,
        };
    }

    /**
     * Get human-readable status
     */
    public function getStatusNameAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Entwurf',
            self::STATUS_PENDING_REVIEW => 'In Bearbeitung',
            self::STATUS_QUEUED => 'Wird versendet',
            self::STATUS_SENT => 'Versendet',
            self::STATUS_FAILED => 'Fehlgeschlagen',
            default => $this->status,
        };
    }

    /**
     * Check if this is a formal PDF-based report
     */
    public function getIsFormalAttribute(): bool
    {
        return in_array($this->report_type, [
            self::TYPE_EMPLOYMENT_START,
            self::TYPE_EMPLOYMENT_END,
            self::TYPE_COMPETENCE_CHECK,
        ]);
    }

    /**
     * Check if report has been sent
     */
    public function getIsSentAttribute(): bool
    {
        return $this->status === self::STATUS_SENT;
    }

    /**
     * Check if report needs retry
     */
    public function getNeedsRetryAttribute(): bool
    {
        return $this->status === self::STATUS_FAILED && $this->retry_count < 3;
    }

    protected static function boot()
    {
        parent::boot();

        // Auto-generate thread_id when created
        static::created(function ($report) {
            if (! $report->thread_id && $report->direction === self::DIRECTION_OUTGOING) {
                $report->update(['thread_id' => $report->generateThreadId()]);
            }
        });
    }
}
