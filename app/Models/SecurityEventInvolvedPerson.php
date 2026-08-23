<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityEventInvolvedPerson extends Model
{
    use HasFactory;

    protected $table = 'security_event_involved_persons';

    protected $fillable = [
        'security_event_id',
        'employee_id',
        'employee_function_assignment_id',
        'involvement_type',
        'responsibility_level',
        'role_description',
        'actions_taken',
        'statement',
        'statement_verified',
        'statement_date',
        'notes',
    ];

    protected $casts = [
        'statement_verified' => 'boolean',
        'statement_date' => 'datetime',
    ];

    // Involvement types with German labels
    const INVOLVEMENT_TYPES = [
        'directly_involved' => 'Direkt beteiligt',
        'witness' => 'Zeuge',
        'affected' => 'Betroffen',
        'responsible' => 'Verantwortlich',
        'supervisor' => 'Aufsichtsperson',
        'other' => 'Sonstige',
    ];

    // Responsibility levels with German labels
    const RESPONSIBILITY_LEVELS = [
        'not_responsible' => 'Nicht verantwortlich',
        'partially_responsible' => 'Teils verantwortlich',
        'fully_responsible' => 'Voll verantwortlich',
        'unknown' => 'Unbekannt/Wird ermittelt',
    ];

    public function securityEvent(): BelongsTo
    {
        return $this->belongsTo(SecurityEvent::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function functionAssignment(): BelongsTo
    {
        return $this->belongsTo(EmployeeFunctionAssignment::class, 'employee_function_assignment_id');
    }

    public function getInvolvementTypeLabel(): string
    {
        return self::INVOLVEMENT_TYPES[$this->involvement_type] ?? $this->involvement_type;
    }

    public function getResponsibilityLevelLabel(): string
    {
        return self::RESPONSIBILITY_LEVELS[$this->responsibility_level] ?? $this->responsibility_level;
    }
}
