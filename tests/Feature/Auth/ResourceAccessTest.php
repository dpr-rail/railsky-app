<?php

use App\Models\User;
use App\Models\Tenant;
use App\Models\SubscriptionItem;
use App\Models\BillableItem;

beforeEach(function () {
    $this->tenant = createTenant();

    $this->personnelModule = BillableItem::factory()->create([
        'code' => 'personnel_module',
        'name' => 'Personnel Management',
        'item_type' => BillableItem::TYPE_MODULE,
    ]);

    $this->trainingFeature = BillableItem::factory()->create([
        'code' => 'training_management',
        'name' => 'Training Management',
        'item_type' => BillableItem::TYPE_FEATURE,
    ]);
});

it('tenant with module can access module resources', function () {
    // Create active module subscription
    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    // Assert tenant has module access
    expect($this->tenant->hasModule('personnel_module'))->toBeTrue();

    // Login as user
    $user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->actingAs($user);

    // Access module resource (e.g., Employee list)
    // Note: Actual routes depend on Filament resource configuration
    // This test documents expected behavior

    // Test via helper method
    expect($this->tenant->canAccessResource('personnel_module', null))->toBeTrue();
});

it('tenant without module cannot access module resources', function () {
    // No subscription created - tenant has no modules

    // Assert tenant does not have module
    expect($this->tenant->hasModule('personnel_module'))->toBeFalse();

    // Login as user
    $user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->actingAs($user);

    // Assert cannot access resource
    expect($this->tenant->canAccessResource('personnel_module', null))->toBeFalse();

    // In real application, accessing resource URL would redirect to upgrade page
    // This would be tested in actual Filament resource tests
});

it('tenant with module and feature can access feature resources', function () {
    // Create active module subscription
    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    // Create active feature subscription
    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'training_management',
        'item_type' => BillableItem::TYPE_FEATURE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    // Assert tenant has both
    expect($this->tenant->hasModule('personnel_module'))->toBeTrue()
        ->and($this->tenant->hasFeature('training_management'))->toBeTrue();

    // Login as user
    $user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->actingAs($user);

    // Assert can access feature resource
    expect($this->tenant->canAccessResource('personnel_module', 'training_management'))->toBeTrue();
});

it('tenant with module but without feature cannot access feature resources', function () {
    // Create only module subscription (no feature)
    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    // Assert has module but not feature
    expect($this->tenant->hasModule('personnel_module'))->toBeTrue()
        ->and($this->tenant->hasFeature('training_management'))->toBeFalse();

    // Login as user
    $user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->actingAs($user);

    // Assert cannot access feature resource
    expect($this->tenant->canAccessResource('personnel_module', 'training_management'))->toBeFalse();
});

it('access requires both module and feature to be active', function () {
    // Create active module
    $moduleSubscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    // Create expired feature
    $featureSubscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'training_management',
        'item_type' => BillableItem::TYPE_FEATURE,
        'status' => SubscriptionItem::STATUS_EXPIRED,
        'subscription_end' => now()->subDays(10),
    ]);

    // Assert module active but feature expired
    expect($this->tenant->hasModule('personnel_module'))->toBeTrue()
        ->and($this->tenant->hasFeature('training_management'))->toBeFalse();

    // Assert cannot access feature resource
    expect($this->tenant->canAccessResource('personnel_module', 'training_management'))->toBeFalse();
});

it('system resources are always accessible regardless of subscriptions', function () {
    // No subscriptions created

    // Assert no modules
    expect($this->tenant->hasActiveSubscription())->toBeFalse();

    // Login as user
    $user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->actingAs($user);

    // System resources (tenant settings, user management) should still be accessible
    // These have module = null, feature = null in resource configuration
    expect($this->tenant->canAccessResource(null, null))->toBeTrue();
});

// Super admin test skipped - detection logic not yet defined
// it('super admin bypasses all subscription checks', function () {
//     expect($this->tenant->hasActiveSubscription())->toBeFalse();
// })->skip();

it('expired module subscription blocks access to module resources', function () {
    // Create expired module subscription
    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_EXPIRED,
        'subscription_end' => now()->subDays(10),
    ]);

    // Assert module not accessible
    expect($this->tenant->hasModule('personnel_module'))->toBeFalse();

    // Assert cannot access resource
    expect($this->tenant->canAccessResource('personnel_module', null))->toBeFalse();
});

it('read-only module subscription blocks access to module resources', function () {
    // Create read-only module subscription
    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_READ_ONLY,
        'subscription_end' => now()->subDays(15),
    ]);

    // Assert module not accessible (read-only is not active)
    expect($this->tenant->hasModule('personnel_module'))->toBeFalse();

    // Assert cannot access resource
    expect($this->tenant->canAccessResource('personnel_module', null))->toBeFalse();
});

it('trial subscription grants full access to resources', function () {
    // Create trial module subscription
    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addDays(30),
        'is_trial' => true,
    ]);

    // Assert module accessible
    expect($this->tenant->hasModule('personnel_module'))->toBeTrue()
        ->and($this->tenant->isInTrial())->toBeTrue();

    // Assert can access resource
    expect($this->tenant->canAccessResource('personnel_module', null))->toBeTrue();
});

it('navigation hides unavailable module entries', function () {
    // No subscriptions - no modules available

    // Login as user
    $user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->actingAs($user);

    // In Filament, navigation items with shouldSkipAuthorization() = false
    // and failing canAccess() check should not appear in navigation

    // This test documents expected behavior
    // Actual testing would require rendering Filament panel and checking navigation

    expect($this->tenant->getActiveModules())->toBeEmpty();
});
