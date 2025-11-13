<?php

use App\Models\BillableItem;
use App\Models\SubscriptionItem;
use App\Models\Tenant;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    // Create a test billable module
    $this->module = BillableItem::factory()->create([
        'code' => 'personnel_module',
        'name' => 'Personnel Management',
        'item_type' => BillableItem::TYPE_MODULE,
        'price_monthly' => 50.00,
        'price_yearly' => 500.00,
        'is_active' => true,
    ]);

    $this->tenant = createTenant();
});

it('can subscribe to module with trial period', function () {
    // Create trial subscription
    $subscription = SubscriptionItem::create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->module->code,
        'item_name' => $this->module->name,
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

    // Assert subscription created correctly
    expect($subscription)->toBeInstanceOf(SubscriptionItem::class)
        ->and($subscription->status)->toBe(SubscriptionItem::STATUS_ACTIVE)
        ->and($subscription->is_trial)->toBeTrue()
        ->and(now()->diffInDays($subscription->subscription_end, false))->toBeGreaterThanOrEqual(29)
        ->and(now()->diffInDays($subscription->subscription_end, false))->toBeLessThanOrEqual(30);

    // Assert tenant can access module
    expect($this->tenant->hasModule('personnel_module'))->toBeTrue();
});

it('can subscribe to module with paid yearly subscription', function () {
    // Create yearly subscription
    $subscription = SubscriptionItem::create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->module->code,
        'item_name' => $this->module->name,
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

    // Assert subscription created correctly
    expect($subscription)->toBeInstanceOf(SubscriptionItem::class)
        ->and($subscription->status)->toBe(SubscriptionItem::STATUS_ACTIVE)
        ->and($subscription->is_trial)->toBeFalse()
        ->and($subscription->billing_period)->toBe('yearly')
        ->and((float) $subscription->unit_price)->toBe(500.00)
        ->and(now()->diffInDays($subscription->subscription_end, false))->toBeGreaterThanOrEqual(364);

    // Assert tenant can access module
    expect($this->tenant->hasModule('personnel_module'))->toBeTrue();
});

it('can add feature to existing module subscription', function () {
    // First create module subscription
    $moduleSubscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    // Create feature billable item
    $feature = BillableItem::factory()->create([
        'code' => 'training_management',
        'name' => 'Training Management',
        'item_type' => BillableItem::TYPE_FEATURE,
        'price_yearly' => 150.00,
    ]);

    // Add feature subscription (runs until module subscription ends)
    $featureSubscription = SubscriptionItem::create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $feature->code,
        'item_name' => $feature->name,
        'item_type' => BillableItem::TYPE_FEATURE,
        'subscription_start' => now(),
        'subscription_end' => $moduleSubscription->subscription_end, // Same end date as module
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'billing_period' => 'yearly',
        'unit_price' => 150.00,
        'total_price' => 150.00,
        'quantity' => 1,
        'is_trial' => false,
    ]);

    // Assert feature subscription created
    expect($featureSubscription->subscription_end->toDateString())
        ->toBe($moduleSubscription->subscription_end->toDateString());

    // Assert tenant can access both module and feature
    expect($this->tenant->hasModule('personnel_module'))->toBeTrue()
        ->and($this->tenant->hasFeature('training_management'))->toBeTrue();
});

it('automatically expires subscription after subscription_end', function () {
    // Create subscription that already ended
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_start' => now()->subDays(40),
        'subscription_end' => now()->subDays(10),
    ]);

    // Run the command that processes subscription statuses
    $this->artisan('subscriptions:process-statuses')
        ->assertSuccessful();

    // Assert subscription moved to read_only status (command processes expired -> read_only immediately)
    $subscription->refresh();
    expect($subscription->status)->toBeIn([SubscriptionItem::STATUS_EXPIRED, SubscriptionItem::STATUS_READ_ONLY]);

    // Assert tenant lost access to module
    expect($this->tenant->hasModule('personnel_module'))->toBeFalse();
});

it('can reactivate subscription in grace period', function () {
    // Create expired subscription within 30-day grace period
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_EXPIRED,
        'subscription_end' => now()->subDays(15), // 15 days ago
    ]);

    // Run status processor to move to read_only
    $this->artisan('subscriptions:process-statuses')
        ->assertSuccessful();

    $subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionItem::STATUS_READ_ONLY);

    // Tenant can reactivate
    expect($subscription->canBeReactivatedByTenant())->toBeTrue();

    // Reactivate subscription
    $subscription->reactivate('yearly', false);

    // Assert subscription is active again
    expect($subscription->status)->toBe(SubscriptionItem::STATUS_ACTIVE)
        ->and($subscription->subscription_end->isFuture())->toBeTrue()
        ->and(now()->diffInDays($subscription->subscription_end, false))->toBeGreaterThanOrEqual(364);

    // Assert tenant regained access
    expect($this->tenant->hasModule('personnel_module'))->toBeTrue();
});

it('deactivates subscription 30 days after grace period', function () {
    // Create subscription that's been expired for 35 days
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_READ_ONLY,
        'subscription_end' => now()->subDays(35),
    ]);

    // Run status processor
    $this->artisan('subscriptions:process-statuses')
        ->assertSuccessful();

    // Assert subscription moved to deactivated
    $subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionItem::STATUS_DEACTIVATED);

    // Assert tenant cannot self-reactivate
    expect($subscription->canBeReactivatedByTenant())->toBeFalse();

    // Assert tenant lost access
    expect($this->tenant->hasModule('personnel_module'))->toBeFalse();
});

it('allows super admin to reactivate deactivated subscription within 120 days', function () {
    // Create deactivated subscription (50 days after expiration)
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_DEACTIVATED,
        'subscription_end' => now()->subDays(50),
    ]);

    // Assert super-admin can reactivate
    expect($subscription->canBeReactivatedBySuperAdmin())->toBeTrue();

    // Reactivate
    $subscription->reactivate('yearly', false);

    // Assert subscription is active
    expect($subscription->status)->toBe(SubscriptionItem::STATUS_ACTIVE)
        ->and($subscription->subscription_end->isFuture())->toBeTrue();

    // Assert tenant regained access
    expect($this->tenant->hasModule('personnel_module'))->toBeTrue();
});

it('marks subscription as eligible for deletion after 120 days', function () {
    // Create deactivated subscription (125 days after expiration)
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_DEACTIVATED,
        'subscription_end' => now()->subDays(125),
    ]);

    // Mock Log to capture deletion eligibility logging
    Log::spy();

    // Run status processor
    $this->artisan('subscriptions:process-statuses')
        ->assertSuccessful();

    // Assert logging occurred for deletion-eligible subscription
    Log::shouldHaveReceived('info')
        ->with(\Mockery::pattern('/Subscription \d+ .* marked for permanent deletion after 120 days/'));

    // Assert cannot be reactivated by anyone
    expect($subscription->canBeReactivatedByTenant())->toBeFalse()
        ->and($subscription->canBeReactivatedBySuperAdmin())->toBeFalse();
});
