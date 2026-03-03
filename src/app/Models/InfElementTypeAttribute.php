<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Infrastructure Element Type Attribute Model
 *
 * Defines an attribute that can be assigned to elements of a specific type.
 * Part of the EAV (Entity-Attribute-Value) pattern for dynamic attributes.
 */
class InfElementTypeAttribute extends Model
{
    use HasFactory;

    protected $table = 'inf_element_type_attributes';

    protected $fillable = [
        'element_type_id',
        'attribute_code',
        'label_de',
        'label_en',
        'data_type',
        'is_required',
        'is_system_attribute',
        'is_railml_attribute',
        'railml_source',
        'default_value',
        'validation_rules',
        'enum_options',
        'reference_element_type_id',
        'decimal_places',
        'display_order',
        'show_in_list',
        'show_in_map_popup',
        'show_in_vzg',
        'group_name',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_system_attribute' => 'boolean',
        'is_railml_attribute' => 'boolean',
        'validation_rules' => 'array',
        'enum_options' => 'array',
        'decimal_places' => 'integer',
        'display_order' => 'integer',
        'show_in_list' => 'boolean',
        'show_in_map_popup' => 'boolean',
        'show_in_vzg' => 'boolean',
    ];

    /**
     * Available data types
     */
    const TYPE_STRING = 'string';

    const TYPE_TEXT = 'text';

    const TYPE_INTEGER = 'integer';

    const TYPE_DECIMAL = 'decimal';

    const TYPE_BOOLEAN = 'boolean';

    const TYPE_DATE = 'date';

    const TYPE_DATETIME = 'datetime';

    const TYPE_ENUM = 'enum';

    const TYPE_REFERENCE = 'reference';

    const TYPE_FILE = 'file';

    const TYPE_IMAGE = 'image';

    const DATA_TYPES = [
        self::TYPE_STRING,
        self::TYPE_TEXT,
        self::TYPE_INTEGER,
        self::TYPE_DECIMAL,
        self::TYPE_BOOLEAN,
        self::TYPE_DATE,
        self::TYPE_DATETIME,
        self::TYPE_ENUM,
        self::TYPE_REFERENCE,
        self::TYPE_FILE,
        self::TYPE_IMAGE,
    ];

    // ========================================
    // Relationships
    // ========================================

    /**
     * Get the element type this attribute belongs to.
     */
    public function elementType(): BelongsTo
    {
        return $this->belongsTo(InfElementType::class, 'element_type_id');
    }

    /**
     * Get the referenced element type (for reference data type).
     */
    public function referenceElementType(): BelongsTo
    {
        return $this->belongsTo(InfElementType::class, 'reference_element_type_id');
    }

    /**
     * Get all values for this attribute across all elements.
     */
    public function values(): HasMany
    {
        return $this->hasMany(InfElementAttributeValue::class, 'attribute_id');
    }

    // ========================================
    // Accessors & Mutators
    // ========================================

    /**
     * Get the localized label based on current locale.
     */
    public function getLabelAttribute(): string
    {
        $locale = app()->getLocale();

        return $locale === 'de' ? $this->label_de : ($this->label_en ?? $this->label_de);
    }

    /**
     * Get enum options as an associative array for select fields.
     */
    public function getEnumOptionsArrayAttribute(): array
    {
        if ($this->data_type !== self::TYPE_ENUM || ! $this->enum_options) {
            return [];
        }

        $locale = app()->getLocale();
        $result = [];

        foreach ($this->enum_options as $option) {
            $label = $locale === 'de'
                ? ($option['label_de'] ?? $option['value'])
                : ($option['label_en'] ?? $option['label_de'] ?? $option['value']);

            $result[$option['value']] = $label;
        }

        return $result;
    }

    /**
     * Check if this attribute can be deleted.
     */
    public function getCanDeleteAttribute(): bool
    {
        if ($this->is_system_attribute) {
            return false;
        }

        return ! $this->values()->exists();
    }

    // ========================================
    // Methods
    // ========================================

    /**
     * Get Laravel validation rules for this attribute.
     */
    public function getValidationRules(): array
    {
        $rules = [];

        if ($this->is_required) {
            $rules[] = 'required';
        } else {
            $rules[] = 'nullable';
        }

        switch ($this->data_type) {
            case self::TYPE_STRING:
                $rules[] = 'string';
                $rules[] = 'max:255';
                break;
            case self::TYPE_TEXT:
                $rules[] = 'string';
                break;
            case self::TYPE_INTEGER:
                $rules[] = 'integer';
                break;
            case self::TYPE_DECIMAL:
                $rules[] = 'numeric';
                break;
            case self::TYPE_BOOLEAN:
                $rules[] = 'boolean';
                break;
            case self::TYPE_DATE:
                $rules[] = 'date';
                break;
            case self::TYPE_DATETIME:
                $rules[] = 'date';
                break;
            case self::TYPE_ENUM:
                $values = array_column($this->enum_options ?? [], 'value');
                $rules[] = 'in:'.implode(',', $values);
                break;
            case self::TYPE_REFERENCE:
                $rules[] = 'integer';
                $rules[] = 'exists:inf_elements,id';
                break;
            case self::TYPE_FILE:
            case self::TYPE_IMAGE:
                $rules[] = 'string';
                break;
        }

        // Merge with custom validation rules
        if ($this->validation_rules) {
            $rules = array_merge($rules, $this->validation_rules);
        }

        return $rules;
    }

    /**
     * Prepare a value for storage in the appropriate column.
     *
     * @param  mixed  $value
     */
    public function prepareValueForStorage($value): array
    {
        $columns = [
            'value_string' => null,
            'value_integer' => null,
            'value_decimal' => null,
            'value_boolean' => null,
            'value_date' => null,
            'value_datetime' => null,
            'value_reference' => null,
            'value_json' => null,
        ];

        if ($value === null) {
            return $columns;
        }

        switch ($this->data_type) {
            case self::TYPE_STRING:
            case self::TYPE_TEXT:
            case self::TYPE_ENUM:
            case self::TYPE_FILE:
            case self::TYPE_IMAGE:
                $columns['value_string'] = (string) $value;
                break;
            case self::TYPE_INTEGER:
                $columns['value_integer'] = (int) $value;
                break;
            case self::TYPE_DECIMAL:
                $columns['value_decimal'] = (float) $value;
                break;
            case self::TYPE_BOOLEAN:
                $columns['value_boolean'] = (bool) $value;
                break;
            case self::TYPE_DATE:
                $columns['value_date'] = $value instanceof \DateTimeInterface
                    ? $value->format('Y-m-d')
                    : $value;
                break;
            case self::TYPE_DATETIME:
                $columns['value_datetime'] = $value;
                break;
            case self::TYPE_REFERENCE:
                $columns['value_reference'] = (int) $value;
                break;
        }

        return $columns;
    }

    /**
     * Get the value column name for this data type.
     */
    public function getValueColumnName(): string
    {
        return match ($this->data_type) {
            self::TYPE_STRING, self::TYPE_TEXT, self::TYPE_ENUM, self::TYPE_FILE, self::TYPE_IMAGE => 'value_string',
            self::TYPE_INTEGER => 'value_integer',
            self::TYPE_DECIMAL => 'value_decimal',
            self::TYPE_BOOLEAN => 'value_boolean',
            self::TYPE_DATE => 'value_date',
            self::TYPE_DATETIME => 'value_datetime',
            self::TYPE_REFERENCE => 'value_reference',
            default => 'value_string',
        };
    }
}
