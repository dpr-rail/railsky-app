<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SecurityEvent extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'event_number',
        'title',
        'description',
        'event_type_id',
        'severity_level_id',
        'event_status_id',
        'occurrence_date',
        'occurrence_time',
        'location',
        'reported_by_employee_id',
        'assigned_to_employee_id',
        'csm_classification',
        'immediate_actions_taken',
        'investigation_findings',
        'corrective_actions',
        'preventive_actions',
        'follow_up_required',
        'follow_up_date',
        'closed_at',
        'closed_by_employee_id',
        'attachments',
        'witness_statements',
        'investigation_notes',
    ];

    protected $casts = [
        'occurrence_date' => 'date',
        'occurrence_time' => 'datetime',
        'follow_up_date' => 'date',
        'closed_at' => 'datetime',
        'follow_up_required' => 'boolean',
        'attachments' => 'array',
        'witness_statements' => 'array',
        'investigation_notes' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!$model->event_number) {
                $model->event_number = static::generateEventNumber();
            }
        });
    }

    // CSM Classifications
    const CSM_CLASSIFICATIONS = [
        'serious_accident' => 'Schwerer Unfall',
        'accident' => 'Unfall',
        'serious_incident' => 'Schwere Störung',
        'incident' => 'Störung',
        'precursor' => 'Vorläufer',
        'not_classified' => 'Nicht klassifiziert',
    ];

    public function eventType(): BelongsTo
    {
        return $this->belongsTo(EventType::class);
    }

    public function severityLevel(): BelongsTo
    {
        return $this->belongsTo(SeverityLevel::class);
    }

    public function eventStatus(): BelongsTo
    {
        return $this->belongsTo(EventStatus::class);
    }

    public function reportedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reported_by_employee_id');
    }

    public function assignedToEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_to_employee_id');
    }

    public function closedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'closed_by_employee_id');
    }

    public function involvedPersons(): HasMany
    {
        return $this->hasMany(SecurityEventInvolvedPerson::class);
    }

    // Generate unique event number
    public static function generateEventNumber(): string
    {
        $year = date('Y');
        $prefix = "SE-{$year}-";

        $lastEvent = static::where('event_number', 'like', $prefix . '%')
            ->orderBy('event_number', 'desc')
            ->first();

        if ($lastEvent) {
            $lastNumber = intval(substr($lastEvent->event_number, strlen($prefix)));
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    // Check if event requires immediate attention
    public function requiresImmediateAttention(): bool
    {
        return ($this->severityLevel && $this->severityLevel->requires_immediate_escalation) ||
               ($this->eventType && $this->eventType->requires_immediate_notification) ||
               in_array($this->csm_classification, ['serious_accident', 'serious_incident']);
    }

    // Check if event is overdue for follow-up
    public function isOverdueForFollowUp(): bool
    {
        return $this->follow_up_required &&
               $this->follow_up_date &&
               $this->follow_up_date->isPast() &&
               (!$this->eventStatus || !$this->eventStatus->is_final_status);
    }
}