<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

uses(TestCase::class)
    ->beforeEach(function () {
        // Clear cache before each test
        $this->artisan('cache:clear');
    })
    ->in('Feature', 'Integration');

uses(TestCase::class)
    ->in('Unit');

/*
|--------------------------------------------------------------------------
| Traits
|--------------------------------------------------------------------------
*/

uses(RefreshDatabase::class)->in('Unit', 'Feature', 'Integration');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

expect()->extend('toBeActive', function () {
    return $this->toBe('active');
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

function createTenant(array $attributes = []): \App\Models\Tenant
{
    return \App\Models\Tenant::factory()->create($attributes);
}

function createUser(array $attributes = []): \App\Models\User
{
    return \App\Models\User::factory()->create($attributes);
}

function actingAsTenantAdmin(?\App\Models\Tenant $tenant = null): \App\Models\User
{
    $tenant = $tenant ?? createTenant();
    $user = createUser(['tenant_id' => $tenant->id]);

    // Assign tenant_admin role if roles are implemented
    // $user->assignRole('tenant_admin');

    test()->actingAs($user);

    return $user;
}

function actingAsSuperAdmin(): \App\Models\User
{
    $user = createUser();

    // Assign super_admin role if roles are implemented
    // $user->assignRole('super_admin');

    test()->actingAs($user);

    return $user;
}

function createSubscription(array $attributes = []): \App\Models\SubscriptionItem
{
    return \App\Models\SubscriptionItem::factory()->create($attributes);
}

function createBillableItem(array $attributes = []): \App\Models\BillableItem
{
    return \App\Models\BillableItem::factory()->create($attributes);
}

function createEmployee(array $attributes = []): \App\Models\Employee
{
    return \App\Models\Employee::factory()->create($attributes);
}
