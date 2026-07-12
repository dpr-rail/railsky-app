<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// use Illuminate\Database\Eloquent\SoftDeletes; // Check if table has deleted_at column

class EventStatus extends Model
{
    use HasFactory; // Removed SoftDeletes - verify if table has deleted_at column

    protected $fillable = [
        // 'tenant_id', // Not needed - each tenant has their own database
        'name',
        'name_de',
        'code',
        'description',
        'description_de',
        'color',
        'is_active',
        'is_final_status',
        'requires_approval',
        'notification_template',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_final_status' => 'boolean',
        'requires_approval' => 'boolean',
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

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Removed scopeForTenant - not needed as each tenant has their own database

    public function scopeFinalStatuses($query)
    {
        return $query->where('is_final_status', true);
    }

    public function scopeOpenStatuses($query)
    {
        return $query->where('is_final_status', false);
    }
}
