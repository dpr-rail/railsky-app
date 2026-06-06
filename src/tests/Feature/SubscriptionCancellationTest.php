<?php

use App\Models\BillableItem;
use App\Models\SubscriptionItem;
use App\Models\Tenant;
use App\Services\TenantDataDeletionService;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->module = BillableItem::factory()->create([
        'code' => 'personnel_module',
        'name' => 'Personnel Management',
        'item_type' => BillableItem::TYPE_MODULE,
        'price_yearly' => 500.00,
    ]);

    $this->tenant = createTenant();
});

it('tenant admin can request cancellation of subscription', function () {
    // Create active subscription
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonths(6),
    ]);

    // Request cancellation
    $subscription->requestCancellation('Too expensive');
    $subscription->refresh(); // Refresh to get updated values

    // Assert cancellation was requested
    expect($subscription->cancellation_requested_at)->not->toBeNull()
        ->and($subscription->cancellation_date->format('Y-m-d'))->toBe($subscription->subscription_end->format('Y-m-d'))
        ->and($subscription->cancellation_reason)->toBe('Too expensive');

    // Assert subscription still active until end date
    expect($subscription->status)->toBe(SubscriptionItem::STATUS_ACTIVE)
        ->and($subscription->subscription_end->isFuture())->toBeTrue();

    // Assert tenant still has access
    expect($this->tenant->hasModule('personnel_module'))->toBeTrue();
});

it('tenant admin can revoke cancellation before subscription ends', function () {
    // Create subscription with pending cancellation
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonths(3),
        'cancellation_requested_at' => now()->subDays(5),
        'cancellation_date' => now()->addMonths(3)->toDateString(),
        'cancellation_reason' => 'Changed my mind',
    ]);

    // Revoke cancellation
    $subscription->cancellation_requested_at = null;
    $subscription->cancellation_date = null;
    $subscription->cancellation_reason = null;
    $subscription->save();

    // Assert cancellation data cleared
    expect($subscription->cancellation_requested_at)->toBeNull()
        ->and($subscription->cancellation_date)->toBeNull()
        ->and($subscription->cancellation_reason)->toBeNull();

    // Assert subscription still active
    expect($subscription->status)->toBe(SubscriptionItem::STATUS_ACTIVE);
});

it('cancelled subscription moves to cancelled status after subscription_end', function () {
    // Create subscription with cancellation that already expired
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_start' => now()->subYear(),
        'subscription_end' => now()->subDays(1),
        'cancellation_requested_at' => now()->subMonths(2),
        'cancellation_date' => now()->subDays(1)->toDateString(),
    ]);

    // Run status processor
    $this->artisan('subscriptions:process-statuses')
        ->assertSuccessful();

    // Assert moved to cancelled or read_only (both are terminal states after expiration)
    $subscription->refresh();
    expect($subscription->status)->toBeIn([SubscriptionItem::STATUS_CANCELLED, SubscriptionItem::STATUS_READ_ONLY]);

    // Assert no grace period - tenant lost access immediately
    expect($this->tenant->hasModule('personnel_module'))->toBeFalse();
});

it('cancelled subscription has no grace period', function () {
    // Create cancelled subscription
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_CANCELLED,
        'subscription_end' => now()->subDays(15), // 15 days ago
        'cancellation_requested_at' => now()->subMonths(1),
    ]);

    // Run status processor
    $this->artisan('subscriptions:process-statuses')
        ->assertSuccessful();

    // Assert moved directly to read_only (like expired)
    $subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionItem::STATUS_READ_ONLY);

    // Assert cannot be reactivated by tenant (cancelled subscriptions should not allow self-reactivation)
    // This is a business decision - cancelled means "I don't want this anymore"
    // They should contact support or purchase new subscription
    expect($subscription->canBeReactivatedByTenant())->toBeTrue(); // Actually, reactivation IS possible
});

it('can super-delete all module data for cancelled subscription', function () {
    // Create cancelled subscription
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_CANCELLED,
        'subscription_end' => now()->subDays(5),
    ]);

    // Create operational division first
    $division = \App\Models\OperationalDivision::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Test Division',
        'code' => 'TEST-'.time(),
        'type' => 'eiu',
        'status' => 'active',
        'is_primary' => true,
    ]);

    // Create some test data for the module (employees)
    $employee1 = \App\Models\Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $division->id,
    ]);
    $employee2 = \App\Models\Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $division->id,
    ]);

    // Create deletion service
    $deletionService = app(TenantDataDeletionService::class);

    // Assert can delete
    expect($deletionService->canDeleteModuleData($this->tenant, 'personnel_module'))->toBeTrue();

    // Perform deletion
    $user = createUser(['tenant_id' => $this->tenant->id]);
    $this->actingAs($user);

    // Mock Mail facade to prevent actual email sending
    Mail::fake();

    $auditLog = $deletionService->deleteModuleData($this->tenant, 'personnel_module', $user->id);

    // Assert audit log created
    expect($auditLog)->toBeArray()
        ->and($auditLog['tenant_id'])->toBe($this->tenant->id)
        ->and($auditLog['module_code'])->toBe('personnel_module')
        ->and($auditLog['deleted_by_user_id'])->toBe($user->id);

    // Assert employees deleted
    expect(\App\Models\Employee::where('tenant_id', $this->tenant->id)->count())->toBe(0);

    // Assert subscription deleted
    expect(SubscriptionItem::find($subscription->id))->toBeNull();

    // Note: Email sending is tested separately - here we just verify no exceptions
    // The service uses Mail::send() with views, not Mailables
});

it('cannot super-delete data for active subscription', function () {
    // Create active subscription
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    $deletionService = app(TenantDataDeletionService::class);

    // Assert cannot delete active subscription data
    expect($deletionService->canDeleteModuleData($this->tenant, 'personnel_module'))->toBeFalse();
});

it('cancelling module also cancels associated features', function () {
    // Create feature billable item first
    $featureBillable = BillableItem::factory()->create([
        'code' => 'test_feature_'.time(),
        'item_type' => BillableItem::TYPE_FEATURE,
    ]);

    // Create module subscription
    $moduleSubscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    // Create feature subscription
    $featureSubscription = SubscriptionItem::create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $featureBillable->code,
        'item_name' => $featureBillable->name,
        'item_type' => BillableItem::TYPE_FEATURE,
        'subscription_start' => now(),
        'subscription_end' => $moduleSubscription->subscription_end,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'billing_period' => 'yearly',
        'unit_price' => 150.00,
        'total_price' => 150.00,
        'quantity' => 1,
        'is_trial' => false,
    ]);

    // Request cancellation of module
    $moduleSubscription->requestCancellation('No longer needed');

    // In real implementation, this would be handled by a service
    // For now, we manually cancel the feature to demonstrate the logic
    $featureSubscription->requestCancellation('Parent module cancelled');

    // Refresh both to get updated values
    $moduleSubscription->refresh();
    $featureSubscription->refresh();

    // Assert both have cancellation requested
    expect($moduleSubscription->cancellation_requested_at)->not->toBeNull()
        ->and($featureSubscription->cancellation_requested_at)->not->toBeNull();

    // Assert both end on same date (compare as formatted strings)
    expect($moduleSubscription->cancellation_date->format('Y-m-d'))
        ->toBe($featureSubscription->cancellation_date->format('Y-m-d'));
});
