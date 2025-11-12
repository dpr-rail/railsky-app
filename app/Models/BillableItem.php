<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Cashier\Cashier;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class BillableItem extends Model
{
    use HasFactory, SoftDeletes;

    const TYPE_MODULE = 'module';
    const TYPE_OPERATING_UNIT = 'operating_unit';
    const TYPE_FEATURE = 'feature';

    protected $fillable = [
        'item_type',
        'code',
        'name',
        'description',
        'resource_group',
        'price_monthly',
        'price_yearly',
        'stripe_product_id',
        'stripe_price_id_monthly',
        'stripe_price_id_yearly',
        'is_core_feature',
        'requires_module',
        'max_quantity',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price_monthly' => 'decimal:2',
        'price_yearly' => 'decimal:2',
        'is_core_feature' => 'boolean',
        'max_quantity' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Get the required module if this is a feature
     */
    public function requiredModule()
    {
        return $this->belongsTo(BillableItem::class, 'requires_module', 'code');
    }

    /**
     * Get features that require this module
     */
    public function dependentFeatures()
    {
        return $this->hasMany(BillableItem::class, 'requires_module', 'code');
    }

    /**
     * Get subscription items for this billable item
     */
    public function subscriptionItems()
    {
        return $this->hasMany(SubscriptionItem::class, 'item_code', 'code');
    }

    /**
     * Get price changes for this billable item
     */
    public function priceChanges()
    {
        return $this->hasMany(PriceChange::class, 'billable_item_code', 'code');
    }

    /**
     * Create or update Stripe Product and Prices
     */
    public function syncToStripe(): void
    {
        $stripe = Cashier::stripe();

        // Get Stripe API key from system settings
        $stripeSecret = SystemSetting::get('stripe_secret_key');
        if (!$stripeSecret) {
            throw new \Exception('Stripe API key not configured in system settings');
        }

        \Stripe\Stripe::setApiKey($stripeSecret);

        // Create or update Product
        if ($this->stripe_product_id) {
            // Update existing product
            $product = \Stripe\Product::update($this->stripe_product_id, [
                'name' => $this->name,
                'description' => $this->description,
                'active' => $this->is_active,
                'metadata' => [
                    'code' => $this->code,
                    'item_type' => $this->item_type,
                ],
            ]);
        } else {
            // Create new product
            $product = \Stripe\Product::create([
                'name' => $this->name,
                'description' => $this->description,
                'active' => $this->is_active,
                'metadata' => [
                    'code' => $this->code,
                    'item_type' => $this->item_type,
                ],
            ]);
            $this->stripe_product_id = $product->id;
        }

        // Create or update monthly price
        if ($this->stripe_price_id_monthly) {
            // Archive old price and create new one (Stripe prices are immutable)
            \Stripe\Price::update($this->stripe_price_id_monthly, ['active' => false]);
        }

        $monthlyPrice = \Stripe\Price::create([
            'product' => $this->stripe_product_id,
            'unit_amount' => $this->price_monthly * 100, // Convert to cents
            'currency' => 'eur',
            'recurring' => [
                'interval' => 'month',
            ],
            'metadata' => [
                'billing_period' => 'monthly',
            ],
        ]);
        $this->stripe_price_id_monthly = $monthlyPrice->id;

        // Create or update yearly price
        if ($this->stripe_price_id_yearly) {
            \Stripe\Price::update($this->stripe_price_id_yearly, ['active' => false]);
        }

        $yearlyPrice = \Stripe\Price::create([
            'product' => $this->stripe_product_id,
            'unit_amount' => $this->price_yearly * 100, // Convert to cents
            'currency' => 'eur',
            'recurring' => [
                'interval' => 'year',
            ],
            'metadata' => [
                'billing_period' => 'yearly',
            ],
        ]);
        $this->stripe_price_id_yearly = $yearlyPrice->id;

        $this->save();
    }

    /**
     * Scope for active items
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for modules only
     */
    public function scopeModules($query)
    {
        return $query->where('item_type', self::TYPE_MODULE);
    }

    /**
     * Scope for features only
     */
    public function scopeFeatures($query)
    {
        return $query->where('item_type', self::TYPE_FEATURE);
    }

    /**
     * Scope for operating units only
     */
    public function scopeOperatingUnits($query)
    {
        return $query->where('item_type', self::TYPE_OPERATING_UNIT);
    }
}
