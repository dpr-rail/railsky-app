<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SeverityLevel extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'name_de',
        'code',
        'description',
        'description_de',
        'color',
        'numeric_value',
        'csm_mapping',
        'is_active',
        'requires_immediate_escalation',
        'notification_template',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'requires_immediate_escalation' => 'boolean',
        'numeric_value' => 'integer',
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

    public function securityEvents(): HasMany
    {
        return $this->hasMany(SecurityEvent::class);
    }

    public function eventTypes(): HasMany
    {
        return $this->hasMany(EventType::class, 'default_severity_level_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrderBySeverity($query)
    {
        return $query->orderBy('numeric_value', 'desc');
    }
}
