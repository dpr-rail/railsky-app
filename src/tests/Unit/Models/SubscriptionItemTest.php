<?php

use App\Models\BillableItem;
use App\Models\SubscriptionItem;
use App\Models\Tenant;

it('can be created with valid attributes', function () {
    $tenant = createTenant();
    $billableItem = BillableItem::factory()->create();

    $subscription = SubscriptionItem::create([
        'tenant_id' => $tenant->id,
        'item_code' => $billableItem->code,
        'item_name' => $billableItem->name,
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

    expect($subscription)->toBeInstanceOf(SubscriptionItem::class)
        ->and($subscription->status)->toBe('active')
        ->and($subscription->isActive())->toBeTrue();
});

it('checks if subscription is active correctly', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonth(),
    ]);

    expect($subscription->isActive())->toBeTrue();
});

it('checks if subscription is expired', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => SubscriptionItem::STATUS_EXPIRED,
        'subscription_end' => now()->subDay(),
    ]);

    expect($subscription->isExpired())->toBeTrue();
});

it('can check if in read-only period', function () {
    $subscription = SubscriptionItem::factory()->create([
        'subscription_end' => now()->subDays(15),
        'status' => SubscriptionItem::STATUS_READ_ONLY,
    ]);

    expect($subscription->isInReadOnlyPeriod())->toBeTrue();
});

it('can be reactivated by tenant within grace period', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => SubscriptionItem::STATUS_EXPIRED,
        'subscription_end' => now()->subDays(15),
    ]);

    expect($subscription->canBeReactivatedByTenant())->toBeTrue();
});

it('cannot be reactivated by tenant after grace period', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => SubscriptionItem::STATUS_DEACTIVATED,
        'subscription_end' => now()->subDays(35),
    ]);

    expect($subscription->canBeReactivatedByTenant())->toBeFalse();
});

it('can be reactivated by super admin after 30 days', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => SubscriptionItem::STATUS_DEACTIVATED,
        'subscription_end' => now()->subDays(50),
    ]);

    expect($subscription->canBeReactivatedBySuperAdmin())->toBeTrue();
});

it('cannot be reactivated by super admin after 120 days', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => SubscriptionItem::STATUS_DEACTIVATED,
        'subscription_end' => now()->subDays(125),
    ]);

    expect($subscription->canBeReactivatedBySuperAdmin())->toBeFalse();
});

it('moves to read-only status correctly', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => SubscriptionItem::STATUS_EXPIRED,
    ]);

    $subscription->moveToReadOnly();

    expect($subscription->status)->toBe(SubscriptionItem::STATUS_READ_ONLY);
});

it('deactivates correctly', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => SubscriptionItem::STATUS_READ_ONLY,
    ]);

    $subscription->deactivate();

    expect($subscription->status)->toBe(SubscriptionItem::STATUS_DEACTIVATED);
});

it('can be reactivated with yearly billing', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => SubscriptionItem::STATUS_EXPIRED,
        'subscription_end' => now()->subDays(10),
    ]);

    $subscription->reactivate('yearly', false);

    expect($subscription->status)->toBeActive()
        ->and($subscription->subscription_end->isFuture())->toBeTrue()
        ->and($subscription->billing_period)->toBe('yearly')
        ->and($subscription->is_trial)->toBeFalse();
});

it('can request cancellation', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addMonth(),
    ]);

    $subscription->requestCancellation('Too expensive');

    expect($subscription->cancellation_requested_at)->not->toBeNull()
        ->and($subscription->cancellation_reason)->toBe('Too expensive')
        ->and($subscription->isCancellationPending())->toBeTrue();
});

it('can revert cancellation', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'cancellation_requested_at' => now(),
        'cancellation_date' => now()->addMonth()->toDateString(),
    ]);

    $subscription->cancelCancellation();

    expect($subscription->cancellation_requested_at)->toBeNull()
        ->and($subscription->cancellation_date)->toBeNull()
        ->and($subscription->isCancellationPending())->toBeFalse();
});

it('belongs to a tenant', function () {
    $tenant = createTenant();
    $subscription = SubscriptionItem::factory()->create(['tenant_id' => $tenant->id]);

    expect($subscription->tenant)->toBeInstanceOf(Tenant::class)
        ->and($subscription->tenant->id)->toBe($tenant->id);
});

it('belongs to a billable item', function () {
    $billableItem = BillableItem::factory()->create();
    $subscription = SubscriptionItem::factory()->create(['item_code' => $billableItem->code]);

    expect($subscription->billableItem)->toBeInstanceOf(BillableItem::class)
        ->and($subscription->billableItem->code)->toBe($billableItem->code);
});
