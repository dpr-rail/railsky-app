<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VacationEntitlement extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'year',
        'entitled_days',
        'extra_days',
        'taken_days',
        'planned_days',
        'remaining_days',
        'carry_over_deadline',
        'notes',
    ];

    protected $casts = [
        'year' => 'integer',
        'entitled_days' => 'integer',
        'extra_days' => 'integer',
        'taken_days' => 'decimal:2',
        'planned_days' => 'decimal:2',
        'remaining_days' => 'decimal:2',
        'carry_over_deadline' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function updateRemainingDays(): void
    {
        $this->remaining_days = ($this->entitled_days + $this->extra_days) - ($this->taken_days + $this->planned_days);
        $this->save();
    }
}
