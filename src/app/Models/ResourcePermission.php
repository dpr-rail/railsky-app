<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResourcePermission extends Model
{
    // Resource types
    const TYPE_RESOURCE = 'resource';

    const TYPE_PAGE = 'page';

    const TYPE_TABLE = 'table';

    /**
     * This model lives in the CENTRAL database (landlord)
     * NOT in tenant databases!
     */
    protected $connection = 'pgsql';

    protected $fillable = [
        'resource_type',
        'resource_class',
        'resource_name',
        'resource_group',
        'is_system_resource',
        'description',
    ];

    protected $casts = [
        'is_system_resource' => 'boolean',
    ];

    /**
     * Get all access rules for this resource
     */
    public function accessRules(): HasMany
    {
        return $this->hasMany(ModuleFeatureResourceAccess::class);
    }

    /**
     * Get modules/features that have access to this resource
     */
    public function allowedItems()
    {
        return $this->accessRules()
            ->where('can_access', true)
            ->with('billableItem');
    }

    /**
     * Check if a specific module/feature has access
     */
    public function hasAccess(string $itemCode): bool
    {
        return $this->accessRules()
            ->where('billable_item_code', $itemCode)
            ->where('can_access', true)
            ->exists();
    }

    /**
     * Get all modules/features that can access this resource
     */
    public function getAccessibleByItemCodes(): array
    {
        return $this->allowedItems()
            ->pluck('billable_item_code')
            ->toArray();
    }

    /**
     * Scope for Filament Resources only
     */
    public function scopeResources($query)
    {
        return $query->where('resource_type', self::TYPE_RESOURCE);
    }

    /**
     * Scope for Filament Pages only
     */
    public function scopePages($query)
    {
        return $query->where('resource_type', self::TYPE_PAGE);
    }

    /**
     * Scope for Database Tables only
     */
    public function scopeTables($query)
    {
        return $query->where('resource_type', self::TYPE_TABLE);
    }

    /**
     * Scope for system resources
     */
    public function scopeSystemResources($query)
    {
        return $query->where('is_system_resource', true);
    }

    /**
     * Scope for non-system resources
     */
    public function scopeSubscriptionBased($query)
    {
        return $query->where('is_system_resource', false);
    }
}
