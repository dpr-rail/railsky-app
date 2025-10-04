<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EventType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'csv_id',
        'code',
        'name',
        'name_de',
        'description',
        'description_de',
        'category',
        'broader',
        'color',
        'is_active',
        'requires_immediate_notification',
        'default_severity_level_id',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'requires_immediate_notification' => 'boolean',
    ];

    public function defaultSeverityLevel(): BelongsTo
    {
        return $this->belongsTo(SeverityLevel::class, 'default_severity_level_id');
    }

    public function securityEvents(): HasMany
    {
        return $this->hasMany(SecurityEvent::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

}