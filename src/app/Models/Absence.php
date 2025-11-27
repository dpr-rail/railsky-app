<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absence extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'type',
        'start_date',
        'end_date',
        'half_day_start',
        'half_day_end',
        'days',
        'reason',
        'certificate_number',
        'document_path',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'half_day_start' => 'boolean',
        'half_day_end' => 'boolean',
        'days' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->status === 'requested';
    }

    public function isVacation(): bool
    {
        return $this->type === 'vacation';
    }

    public function isSickLeave(): bool
    {
        return in_array($this->type, ['sick', 'sick_child']);
    }

    public function getTypeNameAttribute(): string
    {
        $types = [
            'vacation' => 'Urlaub',
            'sick' => 'Krankheit',
            'sick_child' => 'Kind krank',
            'special_leave' => 'Sonderurlaub',
            'unpaid_leave' => 'Unbezahlter Urlaub',
            'maternity' => 'Mutterschutz',
            'paternity' => 'Elternzeit',
            'training' => 'Fortbildung',
            'business_trip' => 'Dienstreise',
            'home_office' => 'Homeoffice',
        ];

        return $types[$this->type] ?? $this->type;
    }

    public function scopePending($query)
    {
        return $query->where('status', 'requested');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->where(function ($q) use ($startDate, $endDate) {
            $q->whereBetween('start_date', [$startDate, $endDate])
                ->orWhereBetween('end_date', [$startDate, $endDate])
                ->orWhere(function ($q2) use ($startDate, $endDate) {
                    $q2->where('start_date', '<=', $startDate)
                        ->where('end_date', '>=', $endDate);
                });
        });
    }
}
