<?php

use App\Models\Tenant;
use App\Models\User;
use App\Models\SubscriptionItem;
use App\Models\BillableItem;

it('can be created with valid attributes', function () {
    $tenant = Tenant::create([
        'name' => 'Test Railway Company',
        'slug' => 'test-railway',
        'database_name' => 'tenant_test_railway',
        'status' => 'active',
        'plan' => 'trial',
        'max_users' => 10,
        'max_operating_units' => 1,
        'contact_name' => 'John Doe',
        'contact_email' => 'john@example.com',
    ]);

    expect($tenant)->toBeInstanceOf(Tenant::class)
        ->and($tenant->name)->toBe('Test Railway Company')
        ->and($tenant->slug)->toBe('test-railway');
});

it('has many users', function () {
    $tenant = createTenant();
    $user1 = createUser(['tenant_id' => $tenant->id]);
    $user2 = createUser(['tenant_id' => $tenant->id, 'email' => 'another@example.com']);

    expect($tenant->users)->toHaveCount(2)
        ->and($tenant->users->first())->toBeInstanceOf(User::class)
        ->and($tenant->users->pluck('id')->toArray())->toContain($user1->id, $user2->id);
});

it('has many subscription items', function () {
    $tenant = createTenant();
    $billableItem1 = BillableItem::factory()->create(['code' => 'module_1']);
    $billableItem2 = BillableItem::factory()->create(['code' => 'module_2']);

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $billableItem1->code,
    ]);
    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $billableItem2->code,
    ]);

    expect($tenant->subscriptionItems)->toHaveCount(2)
        ->and($tenant->subscriptionItems->first())->toBeInstanceOf(SubscriptionItem::class);
});

it('checks if tenant has an active module', function () {
    $tenant = createTenant();
    $billableItem = BillableItem::factory()->create([
        'code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
    ]);

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $billableItem->code,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonth(),
    ]);

    expect($tenant->hasModule('personnel_module'))->toBeTrue()
        ->and($tenant->hasModule('non_existent_module'))->toBeFalse();
});

it('checks if tenant has an active feature', function () {
    $tenant = createTenant();
    $billableItem = BillableItem::factory()->create([
        'code' => 'api_access',
        'item_type' => BillableItem::TYPE_FEATURE,
    ]);

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $billableItem->code,
        'item_type' => BillableItem::TYPE_FEATURE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonth(),
    ]);

    expect($tenant->hasFeature('api_access'))->toBeTrue()
        ->and($tenant->hasFeature('non_existent_feature'))->toBeFalse();
});

it('checks if tenant can access a resource with module and feature', function () {
    $tenant = createTenant();
    $module = BillableItem::factory()->create([
        'code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
    ]);
    $feature = BillableItem::factory()->create([
        'code' => 'training_management',
        'item_type' => BillableItem::TYPE_FEATURE,
    ]);

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $module->code,
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonth(),
    ]);
    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $feature->code,
        'item_type' => BillableItem::TYPE_FEATURE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonth(),
    ]);

    expect($tenant->canAccessResource('personnel_module', 'training_management'))->toBeTrue()
        ->and($tenant->canAccessResource('personnel_module', null))->toBeTrue()
        ->and($tenant->canAccessResource('infrastructure_module', null))->toBeFalse();
});

it('checks if tenant can access resource with only module required', function () {
    $tenant = createTenant();
    $module = BillableItem::factory()->create([
        'code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
    ]);

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $module->code,
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonth(),
    ]);

    expect($tenant->canAccessResource('personnel_module', null))->toBeTrue()
        ->and($tenant->canAccessResource('personnel_module', 'non_existent_feature'))->toBeFalse();
});

it('checks if tenant has any active subscription', function () {
    $tenant = createTenant();

    expect($tenant->hasActiveSubscription())->toBeFalse();

    $billableItem = BillableItem::factory()->create();
    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $billableItem->code,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonth(),
    ]);

    expect($tenant->hasActiveSubscription())->toBeTrue();
});

it('returns all active module codes', function () {
    $tenant = createTenant();
    $module1 = BillableItem::factory()->create([
        'code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
    ]);
    $module2 = BillableItem::factory()->create([
        'code' => 'infrastructure_module',
        'item_type' => BillableItem::TYPE_MODULE,
    ]);

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $module1->code,
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonth(),
    ]);
    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $module2->code,
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonth(),
    ]);

    $activeModules = $tenant->getActiveModules();

    expect($activeModules)->toBeArray()
        ->and($activeModules)->toHaveCount(2)
        ->and($activeModules)->toContain('personnel_module', 'infrastructure_module');
});

it('returns all active feature codes', function () {
    $tenant = createTenant();
    $feature1 = BillableItem::factory()->create([
        'code' => 'api_access',
        'item_type' => BillableItem::TYPE_FEATURE,
    ]);
    $feature2 = BillableItem::factory()->create([
        'code' => 'training_management',
        'item_type' => BillableItem::TYPE_FEATURE,
    ]);

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $feature1->code,
        'item_type' => BillableItem::TYPE_FEATURE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonth(),
    ]);
    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $feature2->code,
        'item_type' => BillableItem::TYPE_FEATURE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonth(),
    ]);

    $activeFeatures = $tenant->getActiveFeatures();

    expect($activeFeatures)->toBeArray()
        ->and($activeFeatures)->toHaveCount(2)
        ->and($activeFeatures)->toContain('api_access', 'training_management');
});

it('checks if tenant is in trial period', function () {
    $tenant = createTenant();
    $billableItem = BillableItem::factory()->create();

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $billableItem->code,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'is_trial' => true,
        'subscription_end' => now()->addDays(15),
    ]);

    expect($tenant->isInTrial())->toBeTrue();
});

it('returns expiring subscriptions within specified days', function () {
    $tenant = createTenant();
    $billableItem1 = BillableItem::factory()->create(['code' => 'expiring_soon']);
    $billableItem2 = BillableItem::factory()->create(['code' => 'expiring_later']);

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $billableItem1->code,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addDays(15),
    ]);
    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $billableItem2->code,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addDays(60),
    ]);

    $expiring = $tenant->getExpiringSubscriptions(30);

    expect($expiring)->toHaveCount(1)
        ->and($expiring[0]['item_code'])->toBe('expiring_soon');
});

it('clears subscription cache', function () {
    $tenant = createTenant();

    // This should not throw an exception
    $tenant->clearSubscriptionCache();

    expect(true)->toBeTrue();
});

it('does not have module when subscription is expired', function () {
    $tenant = createTenant();
    $billableItem = BillableItem::factory()->create([
        'code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
    ]);

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $billableItem->code,
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_EXPIRED,
        'subscription_end' => now()->subDay(),
    ]);

    expect($tenant->hasModule('personnel_module'))->toBeFalse();
});

it('does not have feature when subscription is in read-only', function () {
    $tenant = createTenant();
    $billableItem = BillableItem::factory()->create([
        'code' => 'api_access',
        'item_type' => BillableItem::TYPE_FEATURE,
    ]);

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $billableItem->code,
        'item_type' => BillableItem::TYPE_FEATURE,
        'status' => SubscriptionItem::STATUS_READ_ONLY,
        'subscription_end' => now()->subDays(10),
    ]);

    expect($tenant->hasFeature('api_access'))->toBeFalse();
});

it('correctly counts quantity for operating units', function () {
    $tenant = createTenant();
    $operatingUnit = BillableItem::factory()->create([
        'code' => 'per_operating_unit',
        'item_type' => BillableItem::TYPE_OPERATING_UNIT,
    ]);

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => $operatingUnit->code,
        'item_type' => BillableItem::TYPE_OPERATING_UNIT,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonth(),
        'quantity' => 5,
    ]);

    // Get quantity through subscription relationship
    $quantity = $tenant->subscriptionItems()
        ->where('item_code', 'per_operating_unit')
        ->where('status', SubscriptionItem::STATUS_ACTIVE)
        ->first()->quantity;

    expect($quantity)->toBe(5);
});
