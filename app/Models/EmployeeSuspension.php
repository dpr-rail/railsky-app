<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeSuspension extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'employee_function_assignment_id',
        'suspension_reason_id',
        'suspended_by_employee_id',
        'created_by',
        'start_date',
        'end_date',
        'status',
        'decision_authority',
        'suspension_order_number',
        'severity_level',
        'description',
        'underlying_incident',
        'incident_type',
        'incident_id',
        'action_plan',
        'conditions_for_reinstatement',
        'review_date',
        'appeal_period_end',
        'document_references',
        'notes',
        'lifted_date',
        'lifted_by_employee_id',
        'lift_reason',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'review_date' => 'date',
        'appeal_period_end' => 'date',
        'lifted_date' => 'datetime',
        'is_active' => 'boolean',
        'document_references' => 'array',
    ];

    // Severity Levels
    const SEVERITY_LEVELS = [
        'low' => 'Niedrig',
        'medium' => 'Mittel',
        'high' => 'Hoch',
        'critical' => 'Kritisch',
    ];

    // Status options
    const STATUSES = [
        'pending' => 'Vorläufig',
        'active' => 'Aktiv',
        'lifted' => 'Aufgehoben',
        'expired' => 'Abgelaufen',
        'appealed' => 'Angefochten',
    ];

    /**
     * is_active is fully derived from status — kept as a real column (not an accessor) only
     * because scopeActive()/isCurrentlyActive() and the list table's icon column query/display it
     * directly. There is no longer a form field for it (see EmployeeSuspensionResource::form());
     * this is the single place that keeps it in sync so every write path (standalone Resource,
     * EmployeeOverview's generic modal actions, factories, tinker) gets the same value.
     */
    protected static function booted(): void
    {
        static::saving(function (self $suspension) {
            $suspension->is_active = $suspension->status === 'active';
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function functionAssignment(): BelongsTo
    {
        return $this->belongsTo(EmployeeFunctionAssignment::class, 'employee_function_assignment_id');
    }

    public function suspensionReason(): BelongsTo
    {
        return $this->belongsTo(SuspensionReason::class);
    }

    public function suspendedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'suspended_by_employee_id');
    }

    public function liftedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'lifted_by_employee_id');
    }

    public function incident()
    {
        return $this->morphTo();
    }

    public function actionPlan(): HasOne
    {
        return $this->hasOne(EmployeeActionPlan::class, 'employee_suspension_id');
    }

    public function actionPlanTasks(): HasManyThrough
    {
        return $this->hasManyThrough(
            EmployeeActionPlanTask::class,
            EmployeeActionPlan::class,
            'employee_suspension_id', // Foreign key on action_plans table
            'employee_action_plan_id', // Foreign key on action_plan_tasks table
            'id', // Local key on suspensions table
            'id' // Local key on action_plans table
        );
    }

    public function workflowSteps(): HasMany
    {
        return $this->hasMany(SuspensionWorkflowStep::class);
    }

    public function isCurrentlyActive(): bool
    {
        return $this->is_active &&
               $this->status === 'active' &&
               $this->start_date->isPast() &&
               (! $this->end_date || $this->end_date->isFuture());
    }

    public function isExpired(): bool
    {
        return $this->end_date && $this->end_date->isPast() && $this->status !== 'lifted';
    }

    public function canBeAppealed(): bool
    {
        return $this->appeal_period_end && $this->appeal_period_end->isFuture();
    }

    public function requiresReview(): bool
    {
        return $this->review_date && $this->review_date->isPast() && $this->status === 'active';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->where('status', 'active');
    }

    public function scopeExpired($query)
    {
        return $query->where('end_date', '<', now())->where('status', '!=', 'lifted');
    }

    public function scopeRequiringReview($query)
    {
        return $query->where('review_date', '<', now())->where('status', 'active');
    }

    // Available incident types that can be referenced
    public static function getAvailableIncidentTypes(): array
    {
        return [
            'medical_examination' => 'Medizinische Untersuchung',
            'employee_monitoring_event_execution' => 'Überwachungsereignis',
            'security_event' => 'Sicherheitsereignis',
            'manual' => 'Manueller Eintrag',
        ];
    }

    public function getIncidentDisplayName(): ?string
    {
        if (! $this->incident_type || ! $this->incident_id) {
            return $this->underlying_incident;
        }

        switch ($this->incident_type) {
            case 'medical_examination':
                $incident = \App\Models\MedicalExamination::find($this->incident_id);

                return $incident ? "Medizinische Untersuchung: {$incident->examination_type} vom ".$incident->examination_date->format('d.m.Y') : 'Unbekannte medizinische Untersuchung';

            case 'employee_monitoring_event_execution':
                $incident = \App\Models\EmployeeMonitoringEventExecution::find($this->incident_id);

                return $incident ? "Überwachungsereignis: {$incident->name} vom ".$incident->planned_date?->format('d.m.Y') : 'Unbekanntes Überwachungsereignis';

            case 'security_event':
                $incident = \App\Models\SecurityEvent::find($this->incident_id);
                if ($incident) {
                    $date = $incident->occurrence_date ? $incident->occurrence_date->format('d.m.Y') : 'Kein Datum';

                    return "Sicherheitsereignis: {$incident->title} vom {$date}";
                }

                return 'Unbekanntes Sicherheitsereignis';

            default:
                return $this->underlying_incident;
        }
    }
}
