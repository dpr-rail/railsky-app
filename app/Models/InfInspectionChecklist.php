<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Infrastructure Inspection Checklist Model
 *
 * Defines reusable checklists per element type for structured inspection execution.
 *
 * Module: Infrastructure
 */
class InfInspectionChecklist extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inf_inspection_checklists';

    protected $fillable = [
        'element_type_id',
        'name',
        'name_de',
        'description',
        'description_de',
        'photos',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'photos' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'de' && $this->name_de
            ? $this->name_de
            : $this->name;
    }

    public function getDisplayDescriptionAttribute(): ?string
    {
        return app()->getLocale() === 'de' && $this->description_de
            ? $this->description_de
            : $this->description;
    }

    public function elementType(): BelongsTo
    {
        return $this->belongsTo(InfElementType::class, 'element_type_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InfInspectionChecklistItem::class, 'checklist_id')->orderBy('sort_order');
    }

    public function executions(): HasMany
    {
        return $this->hasMany(InfInspectionExecution::class, 'checklist_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
