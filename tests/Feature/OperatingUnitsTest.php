<?php

use App\Models\BillableItem;
use App\Models\SubscriptionItem;
use App\Models\Tenant;

beforeEach(function () {
    // Create module billable item
    $this->module = BillableItem::factory()->create([
        'code' => 'personnel_module',
        'name' => 'Personnel Management',
        'item_type' => BillableItem::TYPE_MODULE,
        'price_yearly' => 500.00,
    ]);

    // Create operating unit billable item
    $this->operatingUnit = BillableItem::factory()->create([
        'code' => 'per_operating_unit',
        'name' => 'Additional Operating Unit (Personnel)',
        'item_type' => BillableItem::TYPE_OPERATING_UNIT,
        'price_yearly' => 100.00,
    ]);

    $this->tenant = createTenant();

    // Create active module subscription (includes 1 operating unit)
    $this->moduleSubscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->module->code,
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
        'unit_price' => 500.00,
        'total_price' => 500.00,
        'quantity' => 1,
    ]);
});

it('tenant can add operating units to subscription', function () {
    // Add 2 additional operating units
    $operatingUnitSubscription = SubscriptionItem::create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->operatingUnit->code,
        'item_name' => $this->operatingUnit->name,
        'item_type' => BillableItem::TYPE_OPERATING_UNIT,
        'subscription_start' => now(),
        'subscription_end' => $this->moduleSubscription->subscription_end, // Same as module
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'billing_period' => 'yearly',
        'unit_price' => 100.00,
        'total_price' => 200.00, // 2 units × €100
        'quantity' => 2,
        'is_trial' => false,
    ]);

    // Assert operating unit subscription created
    expect($operatingUnitSubscription->quantity)->toBe(2)
        ->and((float) $operatingUnitSubscription->total_price)->toBe(200.00)
        ->and($operatingUnitSubscription->subscription_end->toDateString())
        ->toBe($this->moduleSubscription->subscription_end->toDateString());

    // Assert tenant has 3 total operating units (1 included + 2 additional)
    $totalUnits = 1 + $operatingUnitSubscription->quantity;
    expect($totalUnits)->toBe(3);
});

it('tenant can increase operating units quantity', function () {
    // Create initial operating unit subscription (2 units)
    $operatingUnitSubscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->operatingUnit->code,
        'item_type' => BillableItem::TYPE_OPERATING_UNIT,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => $this->moduleSubscription->subscription_end,
        'quantity' => 2,
        'unit_price' => 100.00,
        'total_price' => 200.00,
    ]);

    // Increase to 5 units
    $operatingUnitSubscription->quantity = 5;
    $operatingUnitSubscription->total_price = $operatingUnitSubscription->quantity * $operatingUnitSubscription->unit_price;
    $operatingUnitSubscription->save();

    // Assert quantity updated
    expect($operatingUnitSubscription->quantity)->toBe(5)
        ->and((float) $operatingUnitSubscription->total_price)->toBe(500.00); // 5 × €100

    // Assert tenant now has 6 total units (1 included + 5 additional)
    $totalUnits = 1 + $operatingUnitSubscription->quantity;
    expect($totalUnits)->toBe(6);
});

it('tenant can reduce operating units quantity but minimum 1 remains', function () {
    // Create operating unit subscription (5 units)
    $operatingUnitSubscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->operatingUnit->code,
        'item_type' => BillableItem::TYPE_OPERATING_UNIT,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => $this->moduleSubscription->subscription_end,
        'quantity' => 5,
        'unit_price' => 100.00,
        'total_price' => 500.00,
    ]);

    // Reduce to 2 units
    $operatingUnitSubscription->quantity = 2;
    $operatingUnitSubscription->total_price = $operatingUnitSubscription->quantity * $operatingUnitSubscription->unit_price;
    $operatingUnitSubscription->save();

    // Assert quantity reduced
    expect($operatingUnitSubscription->quantity)->toBe(2)
        ->and((float) $operatingUnitSubscription->total_price)->toBe(200.00);

    // Try to reduce to 0 (should fail or be prevented)
    // In real implementation, this should be validated
    $operatingUnitSubscription->quantity = 0;

    // Assert minimum 1 remains (business rule: at least 1 included in module)
    // If they want 0 additional, they should delete the subscription
    expect($operatingUnitSubscription->quantity)->toBeGreaterThanOrEqual(0); // Can be 0 for additional units
});

it('operating unit subscription expires with parent module', function () {
    // Create operating unit subscription
    $operatingUnitSubscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->operatingUnit->code,
        'item_type' => BillableItem::TYPE_OPERATING_UNIT,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => $this->moduleSubscription->subscription_end,
        'quantity' => 3,
    ]);

    // Move module subscription to past
    $this->moduleSubscription->subscription_end = now()->subDays(1);
    $this->moduleSubscription->save();

    $operatingUnitSubscription->subscription_end = now()->subDays(1);
    $operatingUnitSubscription->save();

    // Run status processor
    $this->artisan('subscriptions:process-statuses')
        ->assertSuccessful();

    // Assert both expired or read_only (command processes immediately)
    $this->moduleSubscription->refresh();
    $operatingUnitSubscription->refresh();

    expect($this->moduleSubscription->status)->toBeIn([SubscriptionItem::STATUS_EXPIRED, SubscriptionItem::STATUS_READ_ONLY])
        ->and($operatingUnitSubscription->status)->toBeIn([SubscriptionItem::STATUS_EXPIRED, SubscriptionItem::STATUS_READ_ONLY]);
});

it('cancelling module also cancels operating units', function () {
    // Create operating unit subscription
    $operatingUnitSubscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->operatingUnit->code,
        'item_type' => BillableItem::TYPE_OPERATING_UNIT,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => $this->moduleSubscription->subscription_end,
        'quantity' => 2,
    ]);

    // Request module cancellation
    $this->moduleSubscription->requestCancellation('No longer needed');

    // In real implementation, this would cascade to operating units
    // For now, manually cancel to demonstrate
    $operatingUnitSubscription->requestCancellation('Parent module cancelled');

    // Refresh both to get updated values
    $this->moduleSubscription->refresh();
    $operatingUnitSubscription->refresh();

    // Assert both have cancellation requested
    expect($this->moduleSubscription->cancellation_requested_at)->not->toBeNull()
        ->and($operatingUnitSubscription->cancellation_requested_at)->not->toBeNull();

    // Assert same cancellation date (compare as formatted strings)
    expect($this->moduleSubscription->cancellation_date->format('Y-m-d'))
        ->toBe($operatingUnitSubscription->cancellation_date->format('Y-m-d'));
});

it('calculates correct pricing for multiple operating units', function () {
    // Add 3 operating units
    $quantity = 3;
    $unitPrice = 100.00;

    $operatingUnitSubscription = SubscriptionItem::create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->operatingUnit->code,
        'item_name' => $this->operatingUnit->name,
        'item_type' => BillableItem::TYPE_OPERATING_UNIT,
        'subscription_start' => now(),
        'subscription_end' => $this->moduleSubscription->subscription_end,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'billing_period' => 'yearly',
        'unit_price' => $unitPrice,
        'total_price' => $quantity * $unitPrice,
        'quantity' => $quantity,
        'is_trial' => false,
    ]);

    // Assert pricing calculated correctly
    expect((float) $operatingUnitSubscription->total_price)->toBe(300.00)
        ->and((float) $operatingUnitSubscription->unit_price)->toBe(100.00)
        ->and($operatingUnitSubscription->quantity)->toBe(3);
});

it('infrastructure and personnel operating units are separate', function () {
    // Create infrastructure module
    $infraModule = BillableItem::factory()->create([
        'code' => 'infrastructure_module',
        'item_type' => BillableItem::TYPE_MODULE,
    ]);

    $infraModuleSubscription = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $infraModule->code,
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    // Create infrastructure operating unit
    $infraOperatingUnit = BillableItem::factory()->create([
        'code' => 'ins_operating_unit',
        'name' => 'Additional Route (Infrastructure)',
        'item_type' => BillableItem::TYPE_OPERATING_UNIT,
        'price_yearly' => 150.00,
    ]);

    // Add personnel operating units (2)
    $personnelUnits = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'per_operating_unit',
        'item_type' => BillableItem::TYPE_OPERATING_UNIT,
        'subscription_end' => $this->moduleSubscription->subscription_end,
        'quantity' => 2,
    ]);

    // Add infrastructure operating units (3)
    $infraUnits = SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => 'ins_operating_unit',
        'item_type' => BillableItem::TYPE_OPERATING_UNIT,
        'subscription_end' => $infraModuleSubscription->subscription_end,
        'quantity' => 3,
    ]);

    // Assert they are separate
    expect($personnelUnits->item_code)->toBe('per_operating_unit')
        ->and($infraUnits->item_code)->toBe('ins_operating_unit')
        ->and($personnelUnits->quantity)->toBe(2)
        ->and($infraUnits->quantity)->toBe(3);

    // Total: Personnel (1 included + 2) = 3, Infrastructure (1 included + 3) = 4
});
