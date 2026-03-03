<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamCertificate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'exam_type_id',
        'exam_certificate_layout_id',
        'certificate_number',
        'issue_date',
        'valid_until',
        'included_assessments',
        'certificate_data',
        'pdf_path',
        'issued_by_user_id',
        'status',
        'revocation_reason',
        'revoked_at',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'valid_until' => 'date',
        'included_assessments' => 'array',
        'certificate_data' => 'array',
        'revoked_at' => 'datetime',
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
     * Get the certificate layout
     */
    public function certificateLayout(): BelongsTo
    {
        return $this->belongsTo(ExamCertificateLayout::class, 'exam_certificate_layout_id');
    }

    /**
     * Get the user who issued this certificate
     */
    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by_user_id');
    }

    /**
     * Scope to only issued certificates
     */
    public function scopeIssued($query)
    {
        return $query->where('status', 'issued');
    }

    /**
     * Scope to only draft certificates
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope to valid certificates
     */
    public function scopeValid($query)
    {
        return $query->where('status', 'issued')
            ->where(function ($q) {
                $q->whereNull('valid_until')
                    ->orWhere('valid_until', '>', now());
            });
    }

    /**
     * Scope to expired certificates
     */
    public function scopeExpired($query)
    {
        return $query->where('status', 'issued')
            ->whereNotNull('valid_until')
            ->where('valid_until', '<=', now());
    }

    /**
     * Check if certificate is valid
     */
    public function isValid(): bool
    {
        if ($this->status !== 'issued') {
            return false;
        }

        if ($this->valid_until === null) {
            return true;
        }

        return $this->valid_until->isFuture();
    }

    /**
     * Revoke certificate
     */
    public function revoke(string $reason): void
    {
        $this->status = 'revoked';
        $this->revocation_reason = $reason;
        $this->revoked_at = now();
        $this->save();
    }

    /**
     * Generate unique certificate number
     * Format: {AUTHORITY}-{TYPE}-{YEAR}-{NUMBER}
     */
    public static function generateCertificateNumber(string $authorityCode, string $examTypeCode): string
    {
        $year = now()->year;
        $prefix = "{$authorityCode}-{$examTypeCode}-{$year}";

        // Get highest number for this prefix
        $lastCertificate = static::where('certificate_number', 'like', "{$prefix}-%")
            ->orderByRaw("CAST(SUBSTRING(certificate_number FROM '([0-9]+)$') AS INTEGER) DESC")
            ->first();

        if ($lastCertificate) {
            // Extract number from last certificate
            preg_match('/(\d+)$/', $lastCertificate->certificate_number, $matches);
            $nextNumber = isset($matches[1]) ? (int) $matches[1] + 1 : 1;
        } else {
            $nextNumber = 1;
        }

        return sprintf('%s-%04d', $prefix, $nextNumber);
    }

    /**
     * Get included assessment records
     */
    public function getIncludedAssessmentRecords()
    {
        if (empty($this->included_assessments)) {
            return collect();
        }

        return ExamAssessment::whereIn('id', $this->included_assessments)->get();
    }
}
