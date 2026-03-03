<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Infrastructure Restriction Icon Model
 *
 * Stores icons for speed restrictions and warnings.
 * Icons can be SVG content or base64-encoded images.
 */
class InfRestrictionIcon extends Model
{
    use HasFactory;

    protected $table = 'inf_restriction_icons';

    protected $fillable = [
        'code',
        'name_de',
        'name_en',
        'svg_content',
        'base64_image',
        'category',
        'is_system_icon',
        'sort_order',
    ];

    protected $casts = [
        'is_system_icon' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Icon categories
     */
    const CATEGORY_SPEED = 'speed';

    const CATEGORY_WARNING = 'warning';

    const CATEGORY_INFORMATION = 'information';

    const CATEGORIES = [
        self::CATEGORY_SPEED => 'Speed',
        self::CATEGORY_WARNING => 'Warning',
        self::CATEGORY_INFORMATION => 'Information',
    ];

    // ========================================
    // Relationships
    // ========================================

    /**
     * Get all restrictions using this icon.
     */
    public function restrictions(): HasMany
    {
        return $this->hasMany(InfSpeedRestriction::class, 'icon_code', 'code');
    }

    // ========================================
    // Scopes
    // ========================================

    /**
     * Scope to system icons only.
     */
    public function scopeSystemIcons($query)
    {
        return $query->where('is_system_icon', true);
    }

    /**
     * Scope to custom icons only.
     */
    public function scopeCustomIcons($query)
    {
        return $query->where('is_system_icon', false);
    }

    /**
     * Scope to icons of a specific category.
     */
    public function scopeInCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    // ========================================
    // Accessors & Mutators
    // ========================================

    /**
     * Get the localized name based on current locale.
     */
    public function getNameAttribute(): string
    {
        $locale = app()->getLocale();

        return $locale === 'de' ? $this->name_de : ($this->name_en ?? $this->name_de);
    }

    /**
     * Get the category label.
     */
    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    /**
     * Get the image source for display (data URI or SVG).
     */
    public function getImageSrcAttribute(): ?string
    {
        if ($this->svg_content) {
            return 'data:image/svg+xml;base64,'.base64_encode($this->svg_content);
        }

        if ($this->base64_image) {
            // Assume PNG if no mime type in base64
            if (str_starts_with($this->base64_image, 'data:')) {
                return $this->base64_image;
            }

            return 'data:image/png;base64,'.$this->base64_image;
        }

        return null;
    }

    /**
     * Check if this icon has an image.
     */
    public function getHasImageAttribute(): bool
    {
        return ! empty($this->svg_content) || ! empty($this->base64_image);
    }

    /**
     * Check if this icon can be deleted.
     */
    public function getCanDeleteAttribute(): bool
    {
        if ($this->is_system_icon) {
            return false;
        }

        return ! $this->restrictions()->exists();
    }

    // ========================================
    // Methods
    // ========================================

    /**
     * Set icon from SVG string.
     */
    public function setFromSvg(string $svgContent): void
    {
        $this->svg_content = $svgContent;
        $this->base64_image = null;
        $this->save();
    }

    /**
     * Set icon from base64 image.
     */
    public function setFromBase64(string $base64Image): void
    {
        $this->base64_image = $base64Image;
        $this->svg_content = null;
        $this->save();
    }

    /**
     * Import icons from XML file (La icons).
     */
    public static function importFromXml(string $xmlContent): int
    {
        $xml = simplexml_load_string($xmlContent);
        $count = 0;

        foreach ($xml->icon as $iconNode) {
            $code = (string) $iconNode['code'];
            $nameDe = (string) $iconNode['name_de'];
            $nameEn = (string) $iconNode['name_en'] ?? null;
            $category = (string) $iconNode['category'] ?? self::CATEGORY_INFORMATION;
            $imageData = (string) $iconNode;

            self::updateOrCreate(
                ['code' => $code],
                [
                    'name_de' => $nameDe,
                    'name_en' => $nameEn,
                    'base64_image' => $imageData,
                    'category' => $category,
                    'is_system_icon' => false,
                ]
            );

            $count++;
        }

        return $count;
    }
}
