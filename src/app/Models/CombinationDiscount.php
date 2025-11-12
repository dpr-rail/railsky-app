<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class CombinationDiscount extends Model
{
    use HasFactory, SoftDeletes;

    const DISCOUNT_TYPE_PERCENTAGE = 'percentage';
    const DISCOUNT_TYPE_FIXED = 'fixed';

    protected $fillable = [
        'name',
        'description',
        'min_modules',
        'discount_type',
        'discount_value',
        'is_active',
        'valid_from',
        'valid_until',
    ];

    protected $casts = [
        'min_modules' => 'integer',
        'discount_value' => 'decimal:2',
        'is_active' => 'boolean',
        'valid_from' => 'date',
        'valid_until' => 'date',
    ];

    /**
     * Get the modules included in this combination discount
     */
    public function modules()
    {
        return $this->belongsToMany(
            BillableItem::class,
            'combination_discount_modules',
            'combination_discount_id',
            'module_code',
            'id',
            'code'
        );
    }

    /**
     * Check if this discount is currently valid (within date range)
     */
    public function isCurrentlyValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $now = now();

        if ($this->valid_from && $now->isBefore($this->valid_from)) {
            return false;
        }

        if ($this->valid_until && $now->isAfter($this->valid_until)) {
            return false;
        }

        return true;
    }

    /**
     * Check if a set of module codes qualifies for this discount
     */
    public function appliesTo(array $moduleCodes): bool
    {
        if (!$this->isCurrentlyValid()) {
            return false;
        }

        $requiredModuleCodes = $this->modules->pluck('code')->toArray();

        // Check if all required modules are in the provided module codes
        foreach ($requiredModuleCodes as $requiredCode) {
            if (!in_array($requiredCode, $moduleCodes)) {
                return false;
            }
        }

        // Check minimum modules requirement
        return count($moduleCodes) >= $this->min_modules;
    }

    /**
     * Calculate the discount amount for a given total price
     */
    public function calculateDiscount(float $totalPrice): float
    {
        if ($this->discount_type === self::DISCOUNT_TYPE_PERCENTAGE) {
            return round($totalPrice * ($this->discount_value / 100), 2);
        }

        // Fixed discount
        return min($this->discount_value, $totalPrice); // Don't discount more than total
    }

    /**
     * Get the best applicable discount for a set of modules
     */
    public static function getBestDiscountForModules(array $moduleCodes, float $totalPrice): ?self
    {
        $applicableDiscounts = self::where('is_active', true)
            ->get()
            ->filter(function ($discount) use ($moduleCodes) {
                return $discount->appliesTo($moduleCodes);
            });

        if ($applicableDiscounts->isEmpty()) {
            return null;
        }

        // Return the discount with the highest discount amount
        return $applicableDiscounts->sortByDesc(function ($discount) use ($totalPrice) {
            return $discount->calculateDiscount($totalPrice);
        })->first();
    }

    /**
     * Scope for active discounts
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for currently valid discounts (within date range)
     */
    public function scopeCurrentlyValid($query)
    {
        $now = now();
        return $query->where('is_active', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('valid_from')
                    ->orWhere('valid_from', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('valid_until')
                    ->orWhere('valid_until', '>=', $now);
            });
    }
}
