<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Infrastructure Symbol Library Model
 *
 * Stores reusable SVG symbols for schematic plan visualization.
 * Includes standard railway symbols according to regulations (Ril 301, ESO).
 */
class InfSymbolLibrary extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inf_symbol_library';

    protected $fillable = [
        'code',
        'name_de',
        'name_en',
        'category',
        'subcategory',
        'svg_content',
        'viewbox_width',
        'viewbox_height',
        'anchor_x_percent',
        'anchor_y_percent',
        'value_x_percent',
        'value_y_percent',
        'value_font_size',
        'standard_reference',
        'is_system_symbol',
        'is_active',
        'linear_part',
        'description_de',
        'description_en',
    ];

    protected $casts = [
        'viewbox_width' => 'decimal:2',
        'viewbox_height' => 'decimal:2',
        'anchor_x_percent' => 'decimal:2',
        'anchor_y_percent' => 'decimal:2',
        'value_x_percent' => 'decimal:2',
        'value_y_percent' => 'decimal:2',
        'value_font_size' => 'decimal:2',
        'is_system_symbol' => 'boolean',
        'is_active' => 'boolean',
    ];

    // ========================================
    // Scopes
    // ========================================

    /**
     * Scope to only active symbols.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to only system symbols.
     */
    public function scopeSystemSymbols($query)
    {
        return $query->where('is_system_symbol', true);
    }

    /**
     * Scope to only custom (non-system) symbols.
     */
    public function scopeCustomSymbols($query)
    {
        return $query->where('is_system_symbol', false);
    }

    /**
     * Scope by category.
     */
    public function scopeCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope by subcategory.
     */
    public function scopeSubcategory($query, string $subcategory)
    {
        return $query->where('subcategory', $subcategory);
    }

    /**
     * Scope to only linear symbol parts.
     */
    public function scopeLinearPart($query, string $part)
    {
        return $query->where('linear_part', $part);
    }

    /**
     * Scope to only start symbols for linear elements.
     */
    public function scopeStartSymbols($query)
    {
        return $query->where('linear_part', 'start');
    }

    /**
     * Scope to only middle symbols for linear elements.
     */
    public function scopeMiddleSymbols($query)
    {
        return $query->where('linear_part', 'middle');
    }

    /**
     * Scope to only end symbols for linear elements.
     */
    public function scopeEndSymbols($query)
    {
        return $query->where('linear_part', 'end');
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
     * Get the localized description based on current locale.
     */
    public function getDescriptionAttribute(): ?string
    {
        $locale = app()->getLocale();

        return $locale === 'de' ? $this->description_de : ($this->description_en ?? $this->description_de);
    }

    /**
     * Check if this symbol can be deleted.
     */
    public function getCanDeleteAttribute(): bool
    {
        return ! $this->is_system_symbol;
    }

    /**
     * Get the SVG with dynamic value inserted.
     */
    public function getSvgWithValue(?string $value = null): string
    {
        if ($value === null || $this->value_x_percent === null) {
            return $this->svg_content;
        }

        // Insert value text at specified position
        $valueX = $this->viewbox_width * ($this->value_x_percent / 100);
        $valueY = $this->viewbox_height * ($this->value_y_percent / 100);
        $fontSize = $this->value_font_size ?? 20;

        $valueText = sprintf(
            '<text x="%s" y="%s" text-anchor="middle" dominant-baseline="middle" font-size="%s" font-weight="bold" fill="#000">%s</text>',
            $valueX,
            $valueY,
            $fontSize,
            htmlspecialchars($value)
        );

        // Insert before closing </svg> tag
        return str_replace('</svg>', $valueText.'</svg>', $this->svg_content);
    }

    /**
     * Get the viewBox string for SVG.
     */
    public function getViewBoxAttribute(): string
    {
        return sprintf('0 0 %s %s', $this->viewbox_width, $this->viewbox_height);
    }

    // ========================================
    // Static Methods
    // ========================================

    /**
     * Get all available categories.
     */
    public static function getCategories(): array
    {
        return [
            'signal' => 'Signale',
            'sign' => 'Tafeln/Zeichen',
            'track' => 'Gleisanlagen',
            'structure' => 'Bauwerke',
            'electrification' => 'Elektrifizierung',
            'geometry' => 'Gleisgeometrie',
        ];
    }

    /**
     * Get symbols grouped by category for dropdown.
     */
    public static function getGroupedForSelect(): array
    {
        $symbols = self::active()->orderBy('category')->orderBy('name_de')->get();

        $grouped = [];
        foreach ($symbols as $symbol) {
            $categoryName = self::getCategories()[$symbol->category] ?? $symbol->category;
            $grouped[$categoryName][$symbol->id] = $symbol->name_de;
        }

        return $grouped;
    }
}
