<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeFunctionAssignment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'employee_id',
        'employee_function_id',
        'operational_division_id',
        'assigned_at',
        'valid_until',
        'is_primary',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'assigned_at' => 'date',
        'valid_until' => 'date',
        'is_primary' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function employeeFunction(): BelongsTo
    {
        return $this->belongsTo(EmployeeFunction::class);
    }

    public function operationalDivision(): BelongsTo
    {
        return $this->belongsTo(OperationalDivision::class);
    }

    public function scopeForDivision($query, $divisionId)
    {
        return $query->where('operational_division_id', $divisionId);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Visibility relationships
    public function divisionVisibilities()
    {
        return $this->hasMany(FunctionAssignmentDivisionVisibility::class);
    }

    public function visibleInDivisions()
    {
        return $this->belongsToMany(OperationalDivision::class, 'function_assignment_division_visibility')
                   ->withPivot(['is_active', 'notes'])
                   ->withTimestamps()
                   ->wherePivot('is_active', true);
    }

    public function isVisibleInDivision($divisionId): bool
    {
        return $this->visibleInDivisions()->where('operational_divisions.id', $divisionId)->exists();
    }

    public function addVisibilityToDivision($divisionId, $notes = null): void
    {
        FunctionAssignmentDivisionVisibility::updateOrCreate(
            [
                'employee_function_assignment_id' => $this->id,
                'operational_division_id' => $divisionId,
            ],
            [
                'is_active' => true,
                'notes' => $notes,
            ]
        );
    }

    public function removeVisibilityFromDivision($divisionId): void
    {
        FunctionAssignmentDivisionVisibility::where([
            'employee_function_assignment_id' => $this->id,
            'operational_division_id' => $divisionId,
        ])->delete();
    }
}
