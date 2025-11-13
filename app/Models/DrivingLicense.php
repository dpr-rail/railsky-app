<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrivingLicense extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'license_number',
        'jru_number',
        'issue_date',
        'expiry_date',
        'issuing_authority',
        'adr_license',
        'adr_expiry_date',
        'document_path',
        'status',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'expiry_date' => 'date',
        'adr_license' => 'boolean',
        'adr_expiry_date' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function isValid(): bool
    {
        return $this->status === 'valid' && ! $this->expiry_date->isPast();
    }

    public function isExpiring($days = 30): bool
    {
        return $this->expiry_date->between(now(), now()->addDays($days));
    }
}
