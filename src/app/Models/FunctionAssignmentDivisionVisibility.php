<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FunctionAssignmentDivisionVisibility extends Model
{
    protected $fillable = [
        'employee_function_assignment_id',
        'operational_division_id',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function employeeFunctionAssignment(): BelongsTo
    {
        return $this->belongsTo(EmployeeFunctionAssignment::class);
    }

    public function operationalDivision(): BelongsTo
    {
        return $this->belongsTo(OperationalDivision::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
