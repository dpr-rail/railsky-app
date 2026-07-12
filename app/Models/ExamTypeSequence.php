<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamTypeSequence extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exam_type_id',
        'name',
        'name_de',
        'code',
        'sequence_order',
        'prerequisite_sequence_id',
        'prerequisite_result',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sequence_order' => 'integer',
    ];

    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'de' && $this->name_de
            ? $this->name_de
            : $this->name;
    }

    /**
     * Get the exam type this sequence belongs to
     */
    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class);
    }

    /**
     * Get the prerequisite sequence
     */
    public function prerequisiteSequence(): BelongsTo
    {
        return $this->belongsTo(ExamTypeSequence::class, 'prerequisite_sequence_id');
    }

    /**
     * Get the sequences that have this as a prerequisite
     */
    public function dependentSequences(): HasMany
    {
        return $this->hasMany(ExamTypeSequence::class, 'prerequisite_sequence_id');
    }

    /**
     * Get the registrations for this sequence
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(ExamRegistration::class);
    }

    /**
     * Get the eligibility criteria for this sequence
     */
    public function eligibilityCriteria(): HasMany
    {
        return $this->hasMany(ExamEligibilityCriterion::class);
    }

    /**
     * Scope to only active sequences
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to order by sequence
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sequence_order');
    }
}
