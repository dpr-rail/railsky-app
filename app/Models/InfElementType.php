<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Infrastructure Element Type Model
 *
 * Represents a type of infrastructure element in a hierarchical tree structure.
 * System types are seeded by default and can be customized by tenants.
 * Tenants can also create their own custom element types.
 */
class InfElementType extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inf_element_types';

    protected $fillable = [
        'parent_id',
        'code',
        'name_de',
        'name_en',
        'icon',
        'color',
        'railml_type',
        'is_point_element',
        'is_system_type',
        'is_active',
        'show_in_vzg',
        'show_in_timetable',
        'show_code',
        'show_name',
        'is_service_facility',
        'service_kind',
        'sort_order',
        // Map type visibility
        'show_on_geographic',
        'show_on_schematic',
        'show_on_geometric',
        'geometric_layer',
        // Schematic visualization
        'schematic_type',
        'symbol_map_svg',
        'schematic_point_svg',
        'schematic_start_svg',
        'schematic_middle_svg',
        'schematic_end_svg',
        'schematic_value_attribute',
        'schematic_value_position',
        'schematic_default_side',
        'schematic_scale_factor',
        'schematic_base_width_mm',
        'schematic_base_height_mm',
    ];

    protected $casts = [
        'is_point_element' => 'boolean',
        'is_system_type' => 'boolean',
        'is_active' => 'boolean',
        'show_in_vzg' => 'boolean',
        'show_in_timetable' => 'boolean',
        'show_code' => 'boolean',
        'show_name' => 'boolean',
        'is_service_facility' => 'boolean',
        'show_on_geographic' => 'boolean',
        'show_on_schematic' => 'boolean',
        'show_on_geometric' => 'boolean',
        'sort_order' => 'integer',
        'schematic_scale_factor' => 'decimal:2',
        'schematic_base_width_mm' => 'decimal:2',
        'schematic_base_height_mm' => 'decimal:2',
    ];

    // ========================================
    // Relationships
    // ========================================

    /**
     * Get the parent element type (for hierarchical structure).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(InfElementType::class, 'parent_id');
    }

    /**
     * Get child element types.
     */
    public function children(): HasMany
    {
        return $this->hasMany(InfElementType::class, 'parent_id')->orderBy('sort_order');
    }

    /**
     * Get all descendants (recursive).
     */
    public function descendants(): HasMany
    {
        return $this->children()->with('descendants');
    }

    /**
     * Get all elements of this type.
     */
    public function elements(): HasMany
    {
        return $this->hasMany(InfElement::class, 'element_type_id');
    }

    /**
     * Get attribute definitions for this element type.
     * Note: Named 'typeAttributes' because 'attributes' is a reserved Eloquent property.
     */
    public function typeAttributes(): HasMany
    {
        return $this->hasMany(InfElementTypeAttribute::class, 'element_type_id')->orderBy('display_order');
    }

    /**
     * Get all types that reference this type in their attributes.
     */
    public function referencedByAttributes(): HasMany
    {
        return $this->hasMany(InfElementTypeAttribute::class, 'reference_element_type_id');
    }

    /**
     * Get inspection cycles for this element type.
     */
    public function inspectionCycles(): HasMany
    {
        return $this->hasMany(InfInspectionCycle::class, 'element_type_id');
    }

    public function inspectionChecklists(): HasMany
    {
        return $this->hasMany(InfInspectionChecklist::class, 'element_type_id')->orderBy('sort_order');
    }

    // ========================================
    // Scopes
    // ========================================

    /**
     * Scope to only active element types.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to only root-level types (no parent).
     */
    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Scope to only system types.
     */
    public function scopeSystemTypes($query)
    {
        return $query->where('is_system_type', true);
    }

    /**
     * Scope to only custom (non-system) types.
     */
    public function scopeCustomTypes($query)
    {
        return $query->where('is_system_type', false);
    }

    /**
     * Scope to only point elements.
     */
    public function scopePointElements($query)
    {
        return $query->where('is_point_element', true);
    }

    /**
     * Scope to only linear elements (with km range).
     */
    public function scopeLinearElements($query)
    {
        return $query->where('is_point_element', false);
    }

    /**
     * Scope to only types shown in VzG (Geschwindigkeitsverzeichnis).
     */
    public function scopeShownInVzg($query)
    {
        return $query->where('show_in_vzg', true);
    }

    /**
     * Scope to only types shown in timetable.
     */
    public function scopeShownInTimetable($query)
    {
        return $query->where('show_in_timetable', true);
    }

    /**
     * Scope to only types shown on geographic (Leaflet) map.
     */
    public function scopeShownOnGeographic($query)
    {
        return $query->where('show_on_geographic', true);
    }

    /**
     * Scope to only types shown on schematic (Streckenband) map.
     */
    public function scopeShownOnSchematic($query)
    {
        return $query->where('show_on_schematic', true);
    }

    /**
     * Scope to only types shown on geometric (Gleisgeometrischer Lageplan) map.
     */
    public function scopeShownOnGeometric($query)
    {
        return $query->where('show_on_geometric', true);
    }

    /**
     * Scope to filter by geometric layer type.
     */
    public function scopeForGeometricLayer($query, string $layer)
    {
        return $query->where('geometric_layer', $layer);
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
     * Get the full path of the element type (e.g., "Track Infrastructure > Switch").
     */
    public function getFullPathAttribute(): string
    {
        $path = [$this->name];
        $parent = $this->parent;

        while ($parent) {
            array_unshift($path, $parent->name);
            $parent = $parent->parent;
        }

        return implode(' > ', $path);
    }

    /**
     * Get the depth level in the hierarchy (0 = root).
     */
    public function getDepthAttribute(): int
    {
        $depth = 0;
        $parent = $this->parent;

        while ($parent) {
            $depth++;
            $parent = $parent->parent;
        }

        return $depth;
    }

    /**
     * Check if this type has any children.
     */
    public function getHasChildrenAttribute(): bool
    {
        return $this->children()->exists();
    }

    /**
     * Check if this type can be deleted (no elements, no children, not system type).
     */
    public function getCanDeleteAttribute(): bool
    {
        if ($this->is_system_type) {
            return false;
        }

        return ! $this->elements()->exists() && ! $this->children()->exists();
    }

    // ========================================
    // Methods
    // ========================================

    /**
     * Get all ancestor IDs including self.
     */
    public function getAncestorIds(): array
    {
        $ids = [$this->id];
        $parent = $this->parent;

        while ($parent) {
            $ids[] = $parent->id;
            $parent = $parent->parent;
        }

        return $ids;
    }

    /**
     * Get all descendant IDs including self.
     */
    public function getDescendantIds(): array
    {
        $ids = [$this->id];

        foreach ($this->children as $child) {
            $ids = array_merge($ids, $child->getDescendantIds());
        }

        return $ids;
    }

    /**
     * Check if this type is an ancestor of another type.
     */
    public function isAncestorOf(InfElementType $type): bool
    {
        return in_array($this->id, $type->getAncestorIds());
    }

    /**
     * Check if this type is a descendant of another type.
     */
    public function isDescendantOf(InfElementType $type): bool
    {
        return in_array($type->id, $this->getAncestorIds());
    }

    /**
     * Get inherited attributes from parent types.
     */
    public function getInheritedAttributes()
    {
        $attributes = collect();
        $parent = $this->parent;

        while ($parent) {
            $attributes = $attributes->merge($parent->typeAttributes);
            $parent = $parent->parent;
        }

        return $attributes;
    }

    /**
     * Get all attributes including inherited.
     */
    public function getAllAttributes()
    {
        return $this->getInheritedAttributes()->merge($this->typeAttributes);
    }
}
