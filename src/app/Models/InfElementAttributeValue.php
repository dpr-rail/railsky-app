<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Infrastructure Element Attribute Value Model
 *
 * Stores the actual values for element attributes.
 * Part of the EAV (Entity-Attribute-Value) pattern for dynamic attributes.
 */
class InfElementAttributeValue extends Model
{
    use HasFactory;

    protected $table = 'inf_element_attribute_values';

    protected $fillable = [
        'element_id',
        'attribute_id',
        'value_string',
        'value_integer',
        'value_decimal',
        'value_boolean',
        'value_date',
        'value_datetime',
        'value_reference',
        'value_json',
    ];

    protected $casts = [
        'value_integer' => 'integer',
        'value_decimal' => 'decimal:6',
        'value_boolean' => 'boolean',
        'value_date' => 'date',
        'value_datetime' => 'datetime',
        'value_reference' => 'integer',
        'value_json' => 'array',
    ];

    // ========================================
    // Relationships
    // ========================================

    /**
     * Get the element this value belongs to.
     */
    public function element(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'element_id');
    }

    /**
     * Get the attribute definition.
     */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(InfElementTypeAttribute::class, 'attribute_id');
    }

    /**
     * Get the referenced element (for reference data type).
     */
    public function referencedElement(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'value_reference');
    }

    // ========================================
    // Accessors & Mutators
    // ========================================

    /**
     * Get the value based on the attribute's data type.
     *
     * @return mixed
     */
    public function getValue()
    {
        if (! $this->attribute) {
            return $this->value_string;
        }

        return match ($this->attribute->data_type) {
            InfElementTypeAttribute::TYPE_STRING,
            InfElementTypeAttribute::TYPE_TEXT,
            InfElementTypeAttribute::TYPE_ENUM,
            InfElementTypeAttribute::TYPE_FILE,
            InfElementTypeAttribute::TYPE_IMAGE => $this->value_string,
            InfElementTypeAttribute::TYPE_INTEGER => $this->value_integer,
            InfElementTypeAttribute::TYPE_DECIMAL => $this->value_decimal,
            InfElementTypeAttribute::TYPE_BOOLEAN => $this->value_boolean,
            InfElementTypeAttribute::TYPE_DATE => $this->value_date,
            InfElementTypeAttribute::TYPE_DATETIME => $this->value_datetime,
            InfElementTypeAttribute::TYPE_REFERENCE => $this->value_reference,
            default => $this->value_string,
        };
    }

    /**
     * Set the value based on the attribute's data type.
     *
     * @param  mixed  $value
     */
    public function setValue($value): void
    {
        if (! $this->attribute) {
            $this->value_string = $value;

            return;
        }

        // Clear all value columns first
        $this->value_string = null;
        $this->value_integer = null;
        $this->value_decimal = null;
        $this->value_boolean = null;
        $this->value_date = null;
        $this->value_datetime = null;
        $this->value_reference = null;
        $this->value_json = null;

        if ($value === null) {
            return;
        }

        $columns = $this->attribute->prepareValueForStorage($value);

        foreach ($columns as $column => $val) {
            $this->{$column} = $val;
        }
    }

    /**
     * Get the formatted display value.
     */
    public function getDisplayValueAttribute(): string
    {
        $value = $this->getValue();

        if ($value === null) {
            return '';
        }

        if (! $this->attribute) {
            return (string) $value;
        }

        return match ($this->attribute->data_type) {
            InfElementTypeAttribute::TYPE_BOOLEAN => $value ? __('Yes') : __('No'),
            InfElementTypeAttribute::TYPE_DATE => $value?->format('d.m.Y') ?? '',
            InfElementTypeAttribute::TYPE_DATETIME => $value?->format('d.m.Y H:i') ?? '',
            InfElementTypeAttribute::TYPE_DECIMAL => number_format(
                (float) $value,
                $this->attribute->decimal_places ?? 2,
                ',',
                '.'
            ),
            InfElementTypeAttribute::TYPE_ENUM => $this->getEnumLabel(),
            InfElementTypeAttribute::TYPE_REFERENCE => $this->referencedElement?->display_name ?? '',
            default => (string) $value,
        };
    }

    /**
     * Get the enum label for the current value.
     */
    protected function getEnumLabel(): string
    {
        if (! $this->attribute || ! $this->value_string) {
            return '';
        }

        $options = $this->attribute->enum_options ?? [];
        $locale = app()->getLocale();

        foreach ($options as $option) {
            if ($option['value'] === $this->value_string) {
                return $locale === 'de'
                    ? ($option['label_de'] ?? $option['value'])
                    : ($option['label_en'] ?? $option['label_de'] ?? $option['value']);
            }
        }

        return $this->value_string;
    }

    // ========================================
    // Scopes
    // ========================================

    /**
     * Scope to values for a specific attribute code.
     */
    public function scopeForAttribute($query, string $attributeCode)
    {
        return $query->whereHas('attribute', function ($q) use ($attributeCode) {
            $q->where('attribute_code', $attributeCode);
        });
    }

    /**
     * Scope to values for a specific element.
     */
    public function scopeForElement($query, int $elementId)
    {
        return $query->where('element_id', $elementId);
    }
}
