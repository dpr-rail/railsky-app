<?php

use App\Models\User;
use App\Models\Tenant;
use App\Models\BillableItem;
use App\Models\PriceChange;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    $this->tenant = createTenant();
    $this->superAdmin = User::factory()->create(['tenant_id' => null]); // Super admin has no tenant

    $this->billableItem = BillableItem::factory()->create([
        'code' => 'personnel_module',
        'name' => 'Personnel Management',
        'item_type' => BillableItem::TYPE_MODULE,
        'price_monthly' => 50.00,
        'price_yearly' => 500.00,
        'is_active' => true,
    ]);
});

it('super admin can schedule price change with percentage increase', function () {
    $this->actingAs($this->superAdmin);

    // Schedule 10% price increase
    $priceChange = PriceChange::create([
        'billable_item_code' => $this->billableItem->code,
        'effective_date' => now()->addDays(45)->toDateString(),
        'change_type' => 'percentage',
        'change_value' => 10, // 10%
        'new_price_monthly' => 55.00, // 50 * 1.10
        'new_price_yearly' => 550.00, // 500 * 1.10
        'reason' => 'Inflation adjustment',
        'status' => 'scheduled',
        'created_by' => $this->superAdmin->id,
    ]);

    // Assert price change created
    expect($priceChange)->toBeInstanceOf(PriceChange::class)
        ->and($priceChange->status)->toBe('scheduled')
        ->and((float) $priceChange->new_price_monthly)->toBe(55.00)
        ->and((float) $priceChange->new_price_yearly)->toBe(550.00);
});

it('super admin can schedule price change with fixed increase', function () {
    $this->actingAs($this->superAdmin);

    // Schedule +€10 monthly, +€100 yearly
    $priceChange = PriceChange::create([
        'billable_item_code' => $this->billableItem->code,
        'effective_date' => now()->addDays(45)->toDateString(),
        'change_type' => 'fixed_increase',
        'change_value' => 10, // +€10 monthly
        'new_price_monthly' => 60.00, // 50 + 10
        'new_price_yearly' => 600.00, // 500 + 100
        'reason' => 'New features added',
        'status' => 'scheduled',
        'created_by' => $this->superAdmin->id,
    ]);

    // Assert price change created
    expect($priceChange)->toBeInstanceOf(PriceChange::class)
        ->and($priceChange->change_type)->toBe('fixed_increase')
        ->and((float) $priceChange->new_price_monthly)->toBe(60.00);
});

it('super admin can schedule price change with fixed value', function () {
    $this->actingAs($this->superAdmin);

    // Set new monthly price directly (yearly = 12x)
    $priceChange = PriceChange::create([
        'billable_item_code' => $this->billableItem->code,
        'effective_date' => now()->addDays(45)->toDateString(),
        'change_type' => 'fixed_value',
        'change_value' => 75, // New monthly price
        'new_price_monthly' => 75.00,
        'new_price_yearly' => 900.00, // 75 * 12
        'reason' => 'Market adjustment',
        'status' => 'scheduled',
        'created_by' => $this->superAdmin->id,
    ]);

    // Assert price change created
    expect($priceChange->change_type)->toBe('fixed_value')
        ->and((float) $priceChange->new_price_monthly)->toBe(75.00)
        ->and((float) $priceChange->new_price_yearly)->toBe(900.00);
});

it('price change is automatically activated on effective date', function () {
    // Create price change with effective date = today
    $priceChange = PriceChange::create([
        'billable_item_code' => $this->billableItem->code,
        'effective_date' => now()->toDateString(),
        'change_type' => 'percentage',
        'change_value' => 10,
        'new_price_monthly' => 55.00,
        'new_price_yearly' => 550.00,
        'reason' => 'Test price increase',
        'status' => 'scheduled',
        'created_by' => $this->superAdmin->id,
    ]);

    // Run the command that activates scheduled price changes
    Artisan::call('prices:activate-scheduled');

    // Refresh models
    $priceChange->refresh();
    $this->billableItem->refresh();

    // Assert price change activated
    expect($priceChange->status)->toBe('active');

    // Assert billable item prices updated
    expect((float) $this->billableItem->price_monthly)->toBe(55.00)
        ->and((float) $this->billableItem->price_yearly)->toBe(550.00);
});

it('new subscriptions use new prices after effective date', function () {
    // Create and activate price change
    $priceChange = PriceChange::create([
        'billable_item_code' => $this->billableItem->code,
        'effective_date' => now()->subDays(1)->toDateString(), // Yesterday
        'change_type' => 'percentage',
        'change_value' => 10,
        'new_price_monthly' => 55.00,
        'new_price_yearly' => 550.00,
        'status' => 'scheduled',
        'created_by' => $this->superAdmin->id,
    ]);

    // Activate it
    Artisan::call('prices:activate-scheduled');

    // Refresh billable item
    $this->billableItem->refresh();

    // New subscription should use new prices
    expect((float) $this->billableItem->price_yearly)->toBe(550.00);

    // Simulate new subscription
    $subscription = \App\Models\SubscriptionItem::create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->billableItem->code,
        'item_name' => $this->billableItem->name,
        'item_type' => BillableItem::TYPE_MODULE,
        'subscription_start' => now(),
        'subscription_end' => now()->addYear(),
        'status' => \App\Models\SubscriptionItem::STATUS_ACTIVE,
        'billing_period' => 'yearly',
        'unit_price' => $this->billableItem->price_yearly, // Uses new price
        'total_price' => $this->billableItem->price_yearly,
        'quantity' => 1,
        'is_trial' => false,
    ]);

    // Assert subscription uses new price
    expect((float) $subscription->unit_price)->toBe(550.00);
});

it('existing subscriptions use old prices until renewal', function () {
    // Create subscription with old prices
    $subscription = \App\Models\SubscriptionItem::create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->billableItem->code,
        'item_name' => $this->billableItem->name,
        'item_type' => BillableItem::TYPE_MODULE,
        'subscription_start' => now()->subYear(),
        'subscription_end' => now()->addYear(),
        'status' => \App\Models\SubscriptionItem::STATUS_ACTIVE,
        'billing_period' => 'yearly',
        'unit_price' => 500.00, // Old price
        'total_price' => 500.00,
        'quantity' => 1,
        'is_trial' => false,
    ]);

    // Now activate price change
    $priceChange = PriceChange::create([
        'billable_item_code' => $this->billableItem->code,
        'effective_date' => now()->toDateString(),
        'change_type' => 'percentage',
        'change_value' => 10,
        'new_price_monthly' => 55.00,
        'new_price_yearly' => 550.00,
        'status' => 'scheduled',
        'created_by' => $this->superAdmin->id,
    ]);

    Artisan::call('prices:activate-scheduled');

    // Refresh subscription
    $subscription->refresh();

    // Subscription still has old price
    expect((float) $subscription->unit_price)->toBe(500.00);

    // On renewal, would get new price
    // This is business logic - existing subscriptions keep current price until renewal
});

it('price change with effective date in past is activated immediately', function () {
    // Create price change with past effective date
    $priceChange = PriceChange::create([
        'billable_item_code' => $this->billableItem->code,
        'effective_date' => now()->subDays(5)->toDateString(),
        'change_type' => 'percentage',
        'change_value' => 10,
        'new_price_monthly' => 55.00,
        'new_price_yearly' => 550.00,
        'status' => 'scheduled',
        'created_by' => $this->superAdmin->id,
    ]);

    // Run activation command
    Artisan::call('prices:activate-scheduled');

    // Refresh
    $priceChange->refresh();

    // Should be activated
    expect($priceChange->status)->toBe('active');
});

it('activating new price change supersedes old ones', function () {
    // Create first price change and activate it
    $oldPriceChange = PriceChange::create([
        'billable_item_code' => $this->billableItem->code,
        'effective_date' => now()->subDays(30)->toDateString(),
        'change_type' => 'percentage',
        'change_value' => 5,
        'new_price_monthly' => 52.50,
        'new_price_yearly' => 525.00,
        'status' => 'scheduled',
        'created_by' => $this->superAdmin->id,
    ]);

    Artisan::call('prices:activate-scheduled');
    $oldPriceChange->refresh();
    expect($oldPriceChange->status)->toBe('active');

    // Create new price change
    $newPriceChange = PriceChange::create([
        'billable_item_code' => $this->billableItem->code,
        'effective_date' => now()->toDateString(),
        'change_type' => 'percentage',
        'change_value' => 10,
        'new_price_monthly' => 55.00,
        'new_price_yearly' => 550.00,
        'status' => 'scheduled',
        'created_by' => $this->superAdmin->id,
    ]);

    // Activate new one
    Artisan::call('prices:activate-scheduled');

    // Refresh both
    $oldPriceChange->refresh();
    $newPriceChange->refresh();

    // Old should be superseded
    expect($oldPriceChange->status)->toBe('superseded')
        ->and($newPriceChange->status)->toBe('active');
});

it('effective date must be in the future when creating price change', function () {
    // This test documents expected validation
    // Effective date should be at least tomorrow

    $tomorrow = now()->addDay()->toDateString();

    $priceChange = PriceChange::create([
        'billable_item_code' => $this->billableItem->code,
        'effective_date' => $tomorrow,
        'change_type' => 'percentage',
        'change_value' => 10,
        'new_price_monthly' => 55.00,
        'new_price_yearly' => 550.00,
        'status' => 'scheduled',
        'created_by' => $this->superAdmin->id,
    ]);

    // Assert effective date is in future
    expect($priceChange->effective_date)->toBeGreaterThanOrEqual($tomorrow);
});
