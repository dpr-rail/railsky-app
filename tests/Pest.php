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

function createTenant(array $attributes = []): \App\Models\Settings
{
    $settings = \App\Models\Settings::current();
    if (! empty($attributes)) {
        $settings->update($attributes);
    }

    // TODO(Phase 4): many tables still have a NOT NULL tenant_id FK pointing at the
    // legacy "tenants" table (schema consolidation not done yet). Insert a matching
    // stub row so those FK constraints don't break tests until Phase 4 removes them.
    if (\Illuminate\Support\Facades\Schema::hasTable('tenants')) {
        \Illuminate\Support\Facades\DB::table('tenants')->updateOrInsert(
            ['id' => $settings->id],
            [
                'name' => $settings->name ?: 'Railsky',
                'slug' => 'installation-'.$settings->id,
                'database_name' => 'railsky',
                'contact_name' => $settings->contact_name ?? 'Admin',
                'contact_email' => $settings->contact_email ?? 'admin@example.com',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    return $settings;
}

function createUser(array $attributes = []): \App\Models\User
{
    return \App\Models\User::factory()->create($attributes);
}

function actingAsTenantAdmin(?\App\Models\Settings $tenant = null): \App\Models\User
{
    $tenant = $tenant ?? createTenant();
    $user = createUser(['tenant_id' => $tenant->id]);

    // Assign tenant_admin role if roles are implemented
    // $user->assignRole('tenant_admin');

    test()->actingAs($user);

    return $user;
}

function createEmployee(array $attributes = []): \App\Models\Employee
{
    return \App\Models\Employee::factory()->create($attributes);
}
