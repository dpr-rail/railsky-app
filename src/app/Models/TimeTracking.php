<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeTracking extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'duty_roster_entry_id',
        'work_date',
        'check_in',
        'check_out',
        'break_minutes',
        'worked_hours',
        'overtime_hours',
        'type',
        'project',
        'cost_center',
        'activities',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'work_date' => 'date',
        'check_in' => 'datetime',
        'check_out' => 'datetime',
        'break_minutes' => 'integer',
        'worked_hours' => 'decimal:2',
        'overtime_hours' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function dutyRosterEntry(): BelongsTo
    {
        return $this->belongsTo(DutyRosterEntry::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function calculateWorkedHours(): float
    {
        if (! $this->check_in || ! $this->check_out) {
            return 0;
        }

        $minutes = $this->check_in->diffInMinutes($this->check_out);
        $minutes -= $this->break_minutes;

        return round($minutes / 60, 2);
    }

    public function isInProgress(): bool
    {
        return $this->status === 'in_progress' && $this->check_in && ! $this->check_out;
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function scopePending($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeByEmployee($query, $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('work_date', [$startDate, $endDate]);
    }
}
