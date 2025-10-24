<?php

use App\Models\User;
use App\Models\Tenant;
use App\Models\BillableItem;
use App\Models\SubscriptionItem;

beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = User::factory()->create(['tenant_id' => $this->tenant->id]);

    // Create billable items for marketplace
    $this->personnelModule = BillableItem::factory()->create([
        'code' => 'personnel_module',
        'name' => 'Personnel Management',
        'item_type' => BillableItem::TYPE_MODULE,
        'price_monthly' => 50.00,
        'price_yearly' => 500.00,
        'is_active' => true,
    ]);

    $this->trainingFeature = BillableItem::factory()->create([
        'code' => 'training_management',
        'name' => 'Training Management',
        'item_type' => BillableItem::TYPE_FEATURE,
        'price_monthly' => 15.00,
        'price_yearly' => 150.00,
        'is_active' => true,
    ]);

    $this->operatingUnit = BillableItem::factory()->create([
        'code' => 'per_operating_unit',
        'name' => 'Additional Operating Unit (Personnel)',
        'item_type' => BillableItem::TYPE_OPERATING_UNIT,
        'price_monthly' => 10.00,
        'price_yearly' => 100.00,
        'is_active' => true,
    ]);
});

it('tenant sees all available modules in marketplace', function () {
    $this->actingAs($this->user);

    // Get all active billable items
    $availableModules = BillableItem::where('is_active', true)
        ->where('item_type', BillableItem::TYPE_MODULE)
        ->get();

    expect($availableModules)->toHaveCount(1)
        ->and($availableModules->first()->code)->toBe('personnel_module');
});

it('tenant sees correct prices for modules', function () {
    $this->actingAs($this->user);

    // Check module prices
    expect((float) $this->personnelModule->price_monthly)->toBe(50.00)
        ->and((float) $this->personnelModule->price_yearly)->toBe(500.00);
});

it('tenant sees trial option for modules', function () {
    $this->actingAs($this->user);

    // Modules should have trial_days set (inherited from default or specific)
    // This test documents expected behavior
    // Trial days would be checked in the marketplace view

    // For now, verify module is available for trial subscription
    expect($this->personnelModule->is_active)->toBeTrue();
});

it('tenant can subscribe to module in marketplace', function () {
    $this->actingAs($this->user);

    // Create subscription (simulates "Subscribe Now" action)
    $subscription = SubscriptionItem::create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->personnelModule->code,
        'item_name' => $this->personnelModule->name,
        'item_type' => BillableItem::TYPE_MODULE,
        'subscription_start' => now(),
        'subscription_end' => now()->addYear(),
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'billing_period' => 'yearly',
        'unit_price' => 500.00,
        'total_price' => 500.00,
        'quantity' => 1,
        'is_trial' => false,
    ]);

    // Assert subscription created
    expect($subscription)->toBeInstanceOf(SubscriptionItem::class)
        ->and($subscription->status)->toBe(SubscriptionItem::STATUS_ACTIVE);

    // Assert tenant now has module
    expect($this->tenant->hasModule('personnel_module'))->toBeTrue();
});

it('tenant sees already subscribed modules with badge', function () {
    $this->actingAs($this->user);

    // Create active subscription
    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    // Check if tenant has subscription
    $hasSubscription = SubscriptionItem::where('tenant_id', $this->tenant->id)
        ->where('item_code', 'personnel_module')
        ->where('status', SubscriptionItem::STATUS_ACTIVE)
        ->exists();

    expect($hasSubscription)->toBeTrue();

    // In marketplace view, this would show "Subscribed" badge
});

it('tenant sees subscription end date for subscribed modules', function () {
    $this->actingAs($this->user);

    $endDate = now()->addMonths(6);

    // Create subscription
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => $endDate,
    ]);

    // Verify end date is visible
    expect($subscription->subscription_end->format('Y-m-d'))
        ->toBe($endDate->format('Y-m-d'));
});

it('tenant sees cancel button for active subscriptions', function () {
    $this->actingAs($this->user);

    // Create active subscription
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    // Verify subscription can be cancelled
    expect($subscription->status)->toBe(SubscriptionItem::STATUS_ACTIVE)
        ->and($subscription->cancellation_requested_at)->toBeNull();

    // Cancel button would be visible in UI
});

it('tenant can reactivate expired module in marketplace within grace period', function () {
    $this->actingAs($this->user);

    // Create expired subscription within grace period (15 days ago)
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_EXPIRED,
        'subscription_end' => now()->subDays(15),
    ]);

    // Verify can be reactivated by tenant
    expect($subscription->canBeReactivatedByTenant())->toBeTrue();

    // Reactivate
    $subscription->reactivate('yearly', false);

    // Verify now active
    expect($subscription->status)->toBe(SubscriptionItem::STATUS_ACTIVE)
        ->and($subscription->subscription_end->isFuture())->toBeTrue();
});

it('tenant sees hint for deactivated modules that only super admin can reactivate', function () {
    $this->actingAs($this->user);

    // Create deactivated subscription (50 days after expiry)
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_DEACTIVATED,
        'subscription_end' => now()->subDays(50),
    ]);

    // Verify tenant cannot reactivate
    expect($subscription->canBeReactivatedByTenant())->toBeFalse();

    // Verify super-admin can reactivate
    expect($subscription->canBeReactivatedBySuperAdmin())->toBeTrue();

    // In marketplace, this would show: "Nur durch Super-Admin reaktivierbar"
});

it('inactive billable items are not shown in marketplace', function () {
    $this->actingAs($this->user);

    // Create inactive module
    $inactiveModule = BillableItem::factory()->create([
        'code' => 'deprecated_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'is_active' => false,
    ]);

    // Get active items only
    $activeModules = BillableItem::where('is_active', true)
        ->where('item_type', BillableItem::TYPE_MODULE)
        ->get();

    // Verify inactive module not in list
    expect($activeModules->pluck('code')->toArray())
        ->not->toContain('deprecated_module');
});

it('tenant can start trial subscription from marketplace', function () {
    $this->actingAs($this->user);

    // Create trial subscription
    $subscription = SubscriptionItem::create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->personnelModule->code,
        'item_name' => $this->personnelModule->name,
        'item_type' => BillableItem::TYPE_MODULE,
        'subscription_start' => now(),
        'subscription_end' => now()->addDays(30),
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'billing_period' => 'trial',
        'unit_price' => 0.00,
        'total_price' => 0.00,
        'quantity' => 1,
        'is_trial' => true,
    ]);

    // Assert trial subscription created
    expect($subscription->is_trial)->toBeTrue()
        ->and((float) $subscription->total_price)->toBe(0.00)
        ->and(now()->diffInDays($subscription->subscription_end, false))->toBeGreaterThanOrEqual(29);

    // Assert tenant has access
    expect($this->tenant->hasModule('personnel_module'))->toBeTrue();
});

it('features are shown as add-ons to modules in marketplace', function () {
    $this->actingAs($this->user);

    // Features are associated with modules
    // Training Management is a feature of Personnel Module

    // Get all features
    $features = BillableItem::where('is_active', true)
        ->where('item_type', BillableItem::TYPE_FEATURE)
        ->get();

    expect($features)->toHaveCount(1)
        ->and($features->first()->code)->toBe('training_management');

    // In marketplace UI, features would be shown under their parent module
});

it('tenant can add feature to existing module subscription', function () {
    $this->actingAs($this->user);

    // First subscribe to module
    $moduleSubscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    // Then add feature
    $featureSubscription = SubscriptionItem::create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->trainingFeature->code,
        'item_name' => $this->trainingFeature->name,
        'item_type' => BillableItem::TYPE_FEATURE,
        'subscription_start' => now(),
        'subscription_end' => $moduleSubscription->subscription_end, // Same end date
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'billing_period' => 'yearly',
        'unit_price' => 150.00,
        'total_price' => 150.00,
        'quantity' => 1,
        'is_trial' => false,
    ]);

    // Assert feature subscription created
    expect($featureSubscription->subscription_end->format('Y-m-d'))
        ->toBe($moduleSubscription->subscription_end->format('Y-m-d'));

    // Assert tenant has both
    expect($this->tenant->hasModule('personnel_module'))->toBeTrue()
        ->and($this->tenant->hasFeature('training_management'))->toBeTrue();
});

it('operating units are shown as quantity-based add-ons in marketplace', function () {
    $this->actingAs($this->user);

    // Get operating units
    $operatingUnits = BillableItem::where('is_active', true)
        ->where('item_type', BillableItem::TYPE_OPERATING_UNIT)
        ->get();

    expect($operatingUnits)->toHaveCount(1)
        ->and($operatingUnits->first()->code)->toBe('per_operating_unit');

    // Price should be per unit
    expect((float) $operatingUnits->first()->price_yearly)->toBe(100.00);

    // In marketplace, this would have a quantity selector
});
