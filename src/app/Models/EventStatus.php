<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EventStatus extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'description',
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

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function securityEvents(): HasMany
    {
        return $this->hasMany(SecurityEvent::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeFinalStatuses($query)
    {
        return $query->where('is_final_status', true);
    }

    public function scopeOpenStatuses($query)
    {
        return $query->where('is_final_status', false);
    }
}