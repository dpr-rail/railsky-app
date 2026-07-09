<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Registry entry for an installable module or feature and whether it is
 * currently enabled on this installation. See ModuleAccessService for the
 * cached access checks and HasModuleAccess for the Filament gating trait.
 */
class InstalledModule extends Model
{
    public const TYPE_MODULE = 'module';

    public const TYPE_FEATURE = 'feature';

    protected $table = 'installed_modules';

    protected $fillable = [
        'code',
        'name',
        'description',
        'item_type',
        'parent_module_code',
        'is_enabled',
        'sort_order',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function parentModule(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_module_code', 'code');
    }

    public function features(): HasMany
    {
        return $this->hasMany(self::class, 'parent_module_code', 'code');
    }

    public function scopeModules($query)
    {
        return $query->where('item_type', self::TYPE_MODULE);
    }

    public function scopeFeatures($query)
    {
        return $query->where('item_type', self::TYPE_FEATURE);
    }

    public function scopeEnabled($query)
    {
        return $query->where('is_enabled', true);
    }
}
