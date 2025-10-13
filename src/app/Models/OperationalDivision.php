<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class OperationalDivision extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'type', // 'eiu' or 'evu'
        'description',
        'address',
        'street',
        'house_number',
        'postal_code',
        'city',
        'country',
        'contact_email',
        'contact_phone',
        'is_primary',
        'status',
        'settings',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'settings' => 'array',
    ];

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function employeeDivisionAssignments(): HasMany
    {
        return $this->hasMany(EmployeeDivisionAssignment::class);
    }

    public function assignedEmployees()
    {
        return $this->belongsToMany(Employee::class, 'employee_division_assignments')
                   ->withPivot(['deployment_location_id', 'supervisor_id', 'role', 'fte', 'start_date', 'end_date', 'is_primary', 'is_active'])
                   ->wherePivot('is_active', true)
                   ->wherePivot('start_date', '<=', now())
                   ->where(function ($query) {
                       $query->wherePivotNull('end_date')
                             ->orWherePivot('end_date', '>=', now());
                   });
    }

    public function deploymentLocations(): HasMany
    {
        return $this->hasMany(DeploymentLocation::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_operational_divisions')
                   ->withPivot('role', 'permissions', 'is_manager')
                   ->withTimestamps();
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isInfrastructureUnit(): bool
    {
        return $this->type === 'eiu';
    }

    public function isTransportUnit(): bool
    {
        return $this->type === 'evu';
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Function visibility relationships
    public function functionVisibilities()
    {
        return $this->hasMany(FunctionAssignmentDivisionVisibility::class);
    }

    public function visibleFunctionAssignments()
    {
        return $this->belongsToMany(EmployeeFunctionAssignment::class, 'function_assignment_division_visibility')
                   ->withPivot(['is_active', 'notes'])
                   ->withTimestamps()
                   ->wherePivot('is_active', true);
    }

    public function getVisibleFunctionAssignmentsForEmployee($employeeId)
    {
        return $this->visibleFunctionAssignments()
                   ->where('employee_function_assignments.employee_id', $employeeId)
                   ->where('employee_function_assignments.is_active', true);
    }
}