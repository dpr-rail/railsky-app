<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Audit log for all outgoing emails.
 * Module: System — no subscription required.
 */
class EmailLog extends Model
{
    protected $table = 'email_logs';

    const STATUS_SENT = 'sent';

    const STATUS_FAILED = 'failed';

    protected $fillable = [
        'mailable_type',
        'subject',
        'recipient_email',
        'recipient_name',
        'related_type',
        'related_id',
        'body_preview',
        'attachment_names',
        'status',
        'error_message',
        'sent_by_id',
        'sent_at',
    ];

    protected $casts = [
        'attachment_names' => 'array',
        'sent_at' => 'datetime',
    ];

    // ========================================
    // Relationships
    // ========================================

    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    public function sentBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by_id');
    }

    // ========================================
    // Helpers
    // ========================================

    /**
     * Record a successfully sent email.
     */
    public static function record(
        string $subject,
        string $recipientEmail,
        ?string $mailatableType = null,
        ?string $recipientName = null,
        mixed $related = null,
        ?string $bodyPreview = null,
        array $attachmentNames = [],
        ?int $sentById = null,
    ): self {
        return self::create([
            'mailable_type' => $mailatableType,
            'subject' => $subject,
            'recipient_email' => $recipientEmail,
            'recipient_name' => $recipientName,
            'related_type' => $related ? get_class($related) : null,
            'related_id' => $related?->getKey(),
            'body_preview' => $bodyPreview ? mb_substr($bodyPreview, 0, 500) : null,
            'attachment_names' => $attachmentNames ?: null,
            'status' => self::STATUS_SENT,
            'sent_by_id' => $sentById ?? auth()->id(),
            'sent_at' => now(),
        ]);
    }

    /**
     * Record a failed email send attempt.
     */
    public static function recordFailure(
        string $subject,
        string $recipientEmail,
        string $errorMessage,
        ?string $mailatableType = null,
        mixed $related = null,
        ?int $sentById = null,
    ): self {
        return self::create([
            'mailable_type' => $mailatableType,
            'subject' => $subject,
            'recipient_email' => $recipientEmail,
            'related_type' => $related ? get_class($related) : null,
            'related_id' => $related?->getKey(),
            'status' => self::STATUS_FAILED,
            'error_message' => $errorMessage,
            'sent_by_id' => $sentById ?? auth()->id(),
            'sent_at' => now(),
        ]);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_SENT => 'Gesendet',
            self::STATUS_FAILED => 'Fehlgeschlagen',
            default => $this->status,
        };
    }
}
