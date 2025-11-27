<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class PriceChange extends Model
{
    use CentralConnection;

    const CHANGE_TYPE_PERCENTAGE = 'percentage';

    const CHANGE_TYPE_FIXED_INCREASE = 'fixed_increase';

    const CHANGE_TYPE_FIXED_VALUE = 'fixed_value';

    const STATUS_SCHEDULED = 'scheduled';

    const STATUS_ACTIVE = 'active';

    const STATUS_SUPERSEDED = 'superseded';

    protected $fillable = [
        'billable_item_code',
        'effective_date',
        'change_type',
        'change_value',
        'new_price_monthly',
        'new_price_yearly',
        'reason',
        'status',
        'created_by',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'change_value' => 'decimal:2',
        'new_price_monthly' => 'decimal:2',
        'new_price_yearly' => 'decimal:2',
    ];

    /**
     * Get the billable item this price change is for
     */
    public function billableItem(): BelongsTo
    {
        return $this->belongsTo(BillableItem::class, 'billable_item_code', 'code');
    }

    /**
     * Get the user who created this price change
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Calculate and set the new prices based on current prices and change type
     */
    public function calculateNewPrices(BillableItem $item): void
    {
        $currentMonthly = $item->price_monthly;
        $currentYearly = $item->price_yearly;

        switch ($this->change_type) {
            case self::CHANGE_TYPE_PERCENTAGE:
                // Calculate percentage increase
                $multiplier = 1 + ($this->change_value / 100);
                $this->new_price_monthly = round($currentMonthly * $multiplier, 2);
                $this->new_price_yearly = round($currentYearly * $multiplier, 2);
                break;

            case self::CHANGE_TYPE_FIXED_INCREASE:
                // Add fixed amount to both prices
                $this->new_price_monthly = $currentMonthly + $this->change_value;
                $this->new_price_yearly = $currentYearly + ($this->change_value * 12);
                break;

            case self::CHANGE_TYPE_FIXED_VALUE:
                // Set to fixed monthly value, yearly is 12x
                $this->new_price_monthly = $this->change_value;
                $this->new_price_yearly = $this->change_value * 12;
                break;
        }
    }

    /**
     * Get the active price change for a billable item on a specific date
     */
    public static function getActivePriceChange(string $itemCode, $date = null)
    {
        $date = $date ?? now();

        return self::where('billable_item_code', $itemCode)
            ->where('effective_date', '<=', $date)
            ->where('status', self::STATUS_ACTIVE)
            ->orderBy('effective_date', 'desc')
            ->first();
    }

    /**
     * Get the next scheduled price change for a billable item
     */
    public static function getNextScheduledPriceChange(string $itemCode)
    {
        return self::where('billable_item_code', $itemCode)
            ->where('effective_date', '>', now())
            ->where('status', self::STATUS_SCHEDULED)
            ->orderBy('effective_date', 'asc')
            ->first();
    }

    /**
     * Mark this price change as active and supersede previous ones
     */
    public function activate(): void
    {
        // Mark all previous price changes for this item as superseded
        self::where('billable_item_code', $this->billable_item_code)
            ->where('id', '!=', $this->id)
            ->whereIn('status', [self::STATUS_ACTIVE, self::STATUS_SCHEDULED])
            ->update(['status' => self::STATUS_SUPERSEDED]);

        // Activate this one
        $this->status = self::STATUS_ACTIVE;
        $this->save();

        // Update the billable item's current prices
        $item = $this->billableItem;
        if ($item) {
            $item->price_monthly = $this->new_price_monthly;
            $item->price_yearly = $this->new_price_yearly;
            $item->save();
        }
    }

    /**
     * Check if this price change should be activated (effective date has passed)
     */
    public function shouldBeActivated(): bool
    {
        return $this->status === self::STATUS_SCHEDULED
            && $this->effective_date->isPast();
    }
}
