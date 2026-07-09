<?php

use App\Models\InstalledModule;
use App\Models\User;
use App\Services\ModuleAccessService;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    createTenant();
});

function setMobileAppAccess(bool $enabled): void
{
    InstalledModule::query()->updateOrInsert(
        ['code' => 'mobile_app_access'],
        ['name' => 'Mobile App-Zugriff', 'item_type' => 'feature', 'is_enabled' => $enabled]
    );
    app(ModuleAccessService::class)->clearCache();
}

it('blocks the mobile login endpoint when mobile_app_access is disabled', function () {
    setMobileAppAccess(false);

    User::factory()->create([
        'email' => 'mobile@example.com',
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'mobile@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ]);

    $response->assertStatus(403)
        ->assertJson(['code' => 'MOBILE_APP_DISABLED']);
});

it('allows the mobile login endpoint when mobile_app_access is enabled', function () {
    setMobileAppAccess(true);

    User::factory()->create([
        'email' => 'mobile@example.com',
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'mobile@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure(['token', 'user']);
});

it('blocks a protected api route when mobile_app_access is disabled even with a valid token', function () {
    setMobileAppAccess(true);

    $user = User::factory()->create(['is_active' => true]);
    $token = $user->createToken('Test Device')->plainTextToken;

    setMobileAppAccess(false);

    $response = $this->withHeaders(['Authorization' => 'Bearer '.$token])
        ->getJson('/api/v1/auth/me');

    $response->assertStatus(403)
        ->assertJson(['code' => 'MOBILE_APP_DISABLED']);
});

it('gates a personnel API route behind the personal_management module', function () {
    setMobileAppAccess(true);

    InstalledModule::query()->updateOrInsert(
        ['code' => 'personal_management'],
        ['name' => 'Personalmanagement', 'item_type' => 'module', 'is_enabled' => false]
    );
    app(ModuleAccessService::class)->clearCache();

    $user = User::factory()->create(['is_active' => true]);
    $token = $user->createToken('Test Device')->plainTextToken;

    $response = $this->withHeaders(['Authorization' => 'Bearer '.$token])
        ->getJson('/api/v1/personnel/employees');

    $response->assertStatus(403)
        ->assertJson(['code' => 'MODULE_DISABLED']);
});
