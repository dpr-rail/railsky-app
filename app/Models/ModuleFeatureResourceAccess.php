<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModuleFeatureResourceAccess extends Model
{
    protected $table = 'module_feature_resource_access';

    /**
     * This model lives in the CENTRAL database (landlord)
     * NOT in tenant databases!
     */
    protected $connection = 'pgsql';

    protected $fillable = [
        'billable_item_code',
        'resource_permission_id',
        'can_access',
    ];

    protected $casts = [
        'can_access' => 'boolean',
    ];

    /**
     * Get the billable item (module/feature)
     */
    public function billableItem(): BelongsTo
    {
        return $this->belongsTo(BillableItem::class, 'billable_item_code', 'code');
    }

    /**
     * Get the resource permission
     */
    public function resourcePermission(): BelongsTo
    {
        return $this->belongsTo(ResourcePermission::class);
    }

    /**
     * Scope for access granted
     */
    public function scopeGranted($query)
    {
        return $query->where('can_access', true);
    }

    /**
     * Scope for access denied
     */
    public function scopeDenied($query)
    {
        return $query->where('can_access', false);
    }

    /**
     * Scope for specific module/feature
     */
    public function scopeForItem($query, string $itemCode)
    {
        return $query->where('billable_item_code', $itemCode);
    }

    /**
     * Grant access for a module/feature to a resource
     */
    public static function grant(string $itemCode, int $resourcePermissionId): self
    {
        return self::updateOrCreate(
            [
                'billable_item_code' => $itemCode,
                'resource_permission_id' => $resourcePermissionId,
            ],
            [
                'can_access' => true,
            ]
        );
    }

    /**
     * Deny access for a module/feature to a resource
     */
    public static function deny(string $itemCode, int $resourcePermissionId): self
    {
        return self::updateOrCreate(
            [
                'billable_item_code' => $itemCode,
                'resource_permission_id' => $resourcePermissionId,
            ],
            [
                'can_access' => false,
            ]
        );
    }

    /**
     * Revoke access (delete entry)
     */
    public static function revoke(string $itemCode, int $resourcePermissionId): bool
    {
        return self::where('billable_item_code', $itemCode)
            ->where('resource_permission_id', $resourcePermissionId)
            ->delete();
    }
}
