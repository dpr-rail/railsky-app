<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeQualification extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'competency_type_id',
        'certificate_number',
        'issue_date',
        'expiry_date',
        'issuing_authority',
        'status',
        'last_refresher_date',
        'next_refresher_date',
        'document_path',
        'notes',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'expiry_date' => 'date',
        'last_refresher_date' => 'date',
        'next_refresher_date' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function competencyType(): BelongsTo
    {
        return $this->belongsTo(QualificationType::class);
    }

    // Legacy relationship for backward compatibility
    public function qualificationType(): BelongsTo
    {
        return $this->belongsTo(QualificationType::class, 'competency_type_id');
    }

    public function isValid(): bool
    {
        return $this->status === 'valid';
    }

    public function isExpiring($days = 30): bool
    {
        if (! $this->expiry_date) {
            return false;
        }

        return $this->expiry_date->between(now(), now()->addDays($days));
    }

    public function scopeValid($query)
    {
        return $query->where('status', 'valid');
    }

    public function scopeExpiring($query, $days = 30)
    {
        return $query->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [now(), now()->addDays($days)]);
    }
}
