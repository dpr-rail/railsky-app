<?php

namespace App\Models;

use App\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'operational_division_id',
        'deployment_location_id',
        'employee_number',
        'first_name',
        'last_name',
        'title',
        'birth_date',
        'birth_place',
        // 'nationality',
        'nationality_code',
        'gender',
        'email',
        'phone',
        'mobile',
        'emergency_contact',
        'emergency_phone',
        'street',
        'house_number',
        'postal_code',
        'city',
        'country',
        'entry_date',
        'exit_date',
        'employment_type',
        'contract_type',
        'contract_end_date',
        'weekly_hours',
        'vacation_days',
        'department',
        'position',
        'supervisor_id',
        'bank_name',
        'iban',
        'bic',
        'social_security_number',
        'tax_id',
        'tax_class',
        'health_insurance',
        'pension_insurance_number',
        'status',
        'notes',
        'metadata',
        'passport_photo',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'entry_date' => 'date',
        'exit_date' => 'date',
        'contract_end_date' => 'date',
        'weekly_hours' => 'decimal:2',
        'vacation_days' => 'integer',
        'metadata' => 'array',
    ];

    // Relationships
    // tenant() queries the central-DB Tenant record; needed by commands that run outside tenant context.
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function operationalDivision(): BelongsTo
    {
        return $this->belongsTo(OperationalDivision::class);
    }

    public function deploymentLocation(): BelongsTo
    {
        return $this->belongsTo(DeploymentLocation::class);
    }

    public function nationality(): BelongsTo
    {
        return $this->belongsTo(Nationality::class, 'nationality_code', 'code');
    }

    // Legacy relationship for backward compatibility
    public function operatingUnit(): BelongsTo
    {
        return $this->belongsTo(OperationalDivision::class, 'operational_division_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(Employee::class, 'supervisor_id');
    }

    public function directReports(): HasMany
    {
        return $this->subordinates();
    }

    public function divisionAssignments(): HasMany
    {
        return $this->hasMany(EmployeeDivisionAssignment::class);
    }

    public function activeDivisionAssignments(): HasMany
    {
        return $this->hasMany(EmployeeDivisionAssignment::class)
            ->active()
            ->current();
    }

    public function primaryDivisionAssignment()
    {
        return $this->hasOne(EmployeeDivisionAssignment::class)
            ->active()
            ->current()
            ->primary();
    }

    public function operationalDivisions()
    {
        return $this->belongsToMany(OperationalDivision::class, 'employee_division_assignments')
            ->withPivot(['deployment_location_id', 'supervisor_id', 'role', 'fte', 'start_date', 'end_date', 'is_primary', 'is_active'])
            ->wherePivot('is_active', true)
            ->wherePivot('start_date', '<=', now())
            ->where(function ($query) {
                $query->wherePivotNull('end_date')
                    ->orWherePivot('end_date', '>=', now());
            });
    }

    // Function visibility methods
    public function getFunctionAssignmentsVisibleInDivision($divisionId)
    {
        return $this->functionAssignments()
            ->whereHas('visibleInDivisions', function ($query) use ($divisionId) {
                $query->where('operational_divisions.id', $divisionId);
            })
            ->active();
    }

    public function addFunctionVisibilityToDivision($functionAssignmentId, $divisionId, $notes = null)
    {
        $functionAssignment = $this->functionAssignments()->find($functionAssignmentId);
        if ($functionAssignment) {
            $functionAssignment->addVisibilityToDivision($divisionId, $notes);
        }
    }

    public function removeFunctionVisibilityFromDivision($functionAssignmentId, $divisionId)
    {
        $functionAssignment = $this->functionAssignments()->find($functionAssignmentId);
        if ($functionAssignment) {
            $functionAssignment->removeVisibilityFromDivision($divisionId);
        }
    }

    public function getFunctionAssignments()
    {
        return $this->hasMany(EmployeeFunctionAssignment::class);
    }

    // Alias for existing method for consistency
    public function functionAssignments()
    {
        return $this->getFunctionAssignments();
    }

    // Alias for search widget compatibility
    public function employeeFunctionAssignments()
    {
        return $this->getFunctionAssignments();
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(EmployeeQualification::class);
    }

    public function drivingLicenses(): HasMany
    {
        return $this->hasMany(DrivingLicense::class);
    }

    public function languageSkills(): HasMany
    {
        return $this->hasMany(LanguageSkill::class);
    }

    public function additionalCertificates(): HasMany
    {
        return $this->hasMany(AdditionalCertificate::class);
    }

    public function medicalExaminations(): HasMany
    {
        return $this->hasMany(MedicalExamination::class);
    }

    /**
     * Get the employee's age
     */
    public function getAgeAttribute(): int
    {
        if (! $this->birth_date) {
            return 30; // Default fallback age
        }

        return $this->birth_date->age;
    }

    public function timeTrackings(): HasMany
    {
        return $this->hasMany(TimeTracking::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    public function vacationEntitlements(): HasMany
    {
        return $this->hasMany(VacationEntitlement::class);
    }

    public function trainings(): HasMany
    {
        return $this->hasMany(EmployeeTraining::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(EmployeeNote::class);
    }

    public function monitorings(): HasMany
    {
        return $this->hasMany(EmployeeMonitoring::class);
    }

    public function suspensions(): HasMany
    {
        return $this->hasMany(EmployeeSuspension::class);
    }

    public function actionPlans(): HasMany
    {
        return $this->hasMany(EmployeeActionPlan::class);
    }

    public function actionPlanTasks(): HasManyThrough
    {
        return $this->hasManyThrough(
            EmployeeActionPlanTask::class,
            EmployeeActionPlan::class,
            'employee_id',           // Foreign key on action_plans table
            'employee_action_plan_id', // Foreign key on action_plan_tasks table
            'id',                    // Local key on employees table
            'id'                     // Local key on action_plans table
        );
    }

    public function securityEvents()
    {
        return $this->belongsToMany(SecurityEvent::class, 'security_event_involved_persons')
            ->withPivot(['involvement_type', 'responsibility_level', 'role_description', 'actions_taken', 'statement'])
            ->withTimestamps();
    }

    // Helper methods
    public function getFullNameAttribute(): string
    {
        return trim("{$this->title} {$this->first_name} {$this->last_name}");
    }

    public function getAddressAttribute(): string
    {
        return "{$this->street} {$this->house_number}, {$this->postal_code} {$this->city}";
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function getCurrentVacationEntitlement(): ?VacationEntitlement
    {
        return $this->vacationEntitlements()
            ->where('year', date('Y'))
            ->first();
    }

    public function getExpiringQualifications($days = 30)
    {
        return $this->qualifications()
            ->where('status', '!=', 'expired')
            ->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [now(), now()->addDays($days)])
            ->get();
    }

    public function getUpcomingMedicalExaminations($days = 60)
    {
        return $this->medicalExaminations()
            ->whereBetween('next_examination_date', [now(), now()->addDays($days)])
            ->get();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByDepartment($query, $department)
    {
        return $query->where('department', $department);
    }

    public function scopeByOperatingUnit($query, $operatingUnitId)
    {
        return $query->where('operational_division_id', $operatingUnitId);
    }

    public function scopeByDeploymentLocation($query, $deploymentLocationId)
    {
        return $query->where('deployment_location_id', $deploymentLocationId);
    }

    // Relationship for Details tab (self-reference)
    public function self()
    {
        return $this->hasOne(self::class, 'id', 'id');
    }

    protected static function boot()
    {
        parent::boot();

        // Automatically assign supervisor when deployment location is set
        static::creating(function ($employee) {
            if ($employee->deployment_location_id && ! $employee->supervisor_id) {
                $deploymentLocation = DeploymentLocation::find($employee->deployment_location_id);
                if ($deploymentLocation && $deploymentLocation->supervisor_id) {
                    $employee->supervisor_id = $deploymentLocation->supervisor_id;
                }
            }
        });

        static::updating(function ($employee) {
            if ($employee->isDirty('deployment_location_id')) {
                if ($employee->deployment_location_id) {
                    $deploymentLocation = DeploymentLocation::find($employee->deployment_location_id);
                    if ($deploymentLocation && $deploymentLocation->supervisor_id) {
                        $employee->supervisor_id = $deploymentLocation->supervisor_id;
                    }
                } else {
                    // If deployment location is removed, keep manual supervisor assignment
                    // Don't automatically clear supervisor_id
                }
            }
        });
    }
}
