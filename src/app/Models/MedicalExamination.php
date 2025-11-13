<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalExamination extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'medical_examination_type_id',
        'examination_date',
        'next_examination_date',
        'result',
        'restrictions',
        'examining_doctor',
        'certificate_number',
        'document_path',
        'notes',
    ];

    protected $casts = [
        'examination_date' => 'date',
        'next_examination_date' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function medicalExaminationType(): BelongsTo
    {
        return $this->belongsTo(MedicalExaminationType::class);
    }

    public function isFit(): bool
    {
        return in_array($this->result, ['fit', 'fit_with_restrictions']);
    }

    public function isDue($days = 30): bool
    {
        return $this->next_examination_date->between(now(), now()->addDays($days));
    }

    public function scopeDue($query, $days = 30)
    {
        return $query->whereBetween('next_examination_date', [now(), now()->addDays($days)]);
    }

    public function scopeByType($query, $typeId)
    {
        return $query->where('medical_examination_type_id', $typeId);
    }

    public function getExaminationTypeNameAttribute(): string
    {
        return $this->medicalExaminationType?->name ?? 'Unbekannter Typ';
    }
}
