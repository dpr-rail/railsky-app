<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeTraining extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'training_course_id',
        'training_date',
        'expiry_date',
        'status',
        'score',
        'passed',
        'certificate_number',
        'trainer',
        'location',
        'cost',
        'feedback',
        'certificate_path',
    ];

    protected $casts = [
        'training_date' => 'date',
        'expiry_date' => 'date',
        'score' => 'decimal:2',
        'passed' => 'boolean',
        'cost' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function trainingCourse(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function hasPassed(): bool
    {
        return $this->passed === true;
    }

    public function isExpiring($days = 30): bool
    {
        if (! $this->expiry_date) {
            return false;
        }

        return $this->expiry_date->between(now(), now()->addDays($days));
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopePassed($query)
    {
        return $query->where('passed', true);
    }

    public function scopeExpiring($query, $days = 30)
    {
        return $query->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [now(), now()->addDays($days)]);
    }
}
