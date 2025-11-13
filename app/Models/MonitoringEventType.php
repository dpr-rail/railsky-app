<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Models\Role;

class MonitoringEventType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'code',
        'name',
        'name_de',
        'description',
        'description_de',
        'visible_to_roles',
        'default_evaluation_criteria',
        'requires_location',
        'requires_documentation',
        'allows_scoring',
        'default_max_score',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'visible_to_roles' => 'array',
        'default_evaluation_criteria' => 'array',
        'requires_location' => 'boolean',
        'requires_documentation' => 'boolean',
        'allows_scoring' => 'boolean',
        'is_active' => 'boolean',
        'default_max_score' => 'integer',
        'sort_order' => 'integer',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function monitoringEvents(): HasMany
    {
        return $this->hasMany(MonitoringEvent::class);
    }

    // Helper methods for visibility
    public function isVisibleToRole($roleId): bool
    {
        if (! $this->visible_to_roles) {
            return true; // Wenn nicht spezifiziert, für alle sichtbar
        }

        return in_array($roleId, $this->visible_to_roles);
    }

    public function getVisibleRoles()
    {
        if (! $this->visible_to_roles) {
            return collect();
        }

        return Role::whereIn('id', $this->visible_to_roles)->get();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeVisibleToRole($query, $roleId)
    {
        return $query->where(function ($q) use ($roleId) {
            $q->whereNull('visible_to_roles')
                ->orWhereJsonContains('visible_to_roles', $roleId);
        });
    }
}
