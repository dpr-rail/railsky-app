<?php

use App\Models\InstalledModule;
use App\Models\Settings;
use App\Services\ModuleAccessService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    createTenant();
    Storage::fake('public');
});

function brandingMobileAccess(bool $enabled): void
{
    InstalledModule::query()->updateOrInsert(
        ['code' => 'mobile_app_access'],
        ['name' => 'Mobile App-Zugriff', 'item_type' => 'feature', 'is_enabled' => $enabled]
    );
    app(ModuleAccessService::class)->clearCache();
}

function setBrandingLogo(?string $path): void
{
    $settings = Settings::current();
    $settings->update(['logo' => $path]);
    Cache::forget('installation_settings');
}

it('returns the name and no logo when none is uploaded', function () {
    brandingMobileAccess(true);
    setBrandingLogo(null);

    $this->getJson('/api/v1/branding')
        ->assertOk()
        ->assertJsonPath('logo_url', null)
        ->assertJsonPath('logo_hash', null)
        ->assertJsonStructure(['name', 'logo_url', 'logo_hash']);

    $this->get('/api/v1/branding/logo')->assertNotFound();
});

it('serves the uploaded logo publicly', function () {
    brandingMobileAccess(true);
    Storage::disk('public')->put('tenant-logos/logo.png', 'PNGDATA');
    setBrandingLogo('tenant-logos/logo.png');

    $json = $this->getJson('/api/v1/branding')->assertOk()->json();
    expect($json['logo_url'])->toEndWith('/api/v1/branding/logo')
        ->and($json['logo_hash'])->not->toBeNull();

    $response = $this->get('/api/v1/branding/logo')->assertOk();
    expect($response->getContent())->toBe('PNGDATA');
    $response->assertHeader('ETag');

    $this->get('/api/v1/branding/logo', ['If-None-Match' => $response->headers->get('ETag')])
        ->assertStatus(304);
});

it('treats a logo file missing on disk as no logo', function () {
    brandingMobileAccess(true);
    setBrandingLogo('tenant-logos/gone.png');

    $this->getJson('/api/v1/branding')->assertOk()->assertJsonPath('logo_url', null);
});

it('is blocked when mobile_app_access is disabled', function () {
    brandingMobileAccess(false);

    $this->getJson('/api/v1/branding')->assertStatus(403)
        ->assertJson(['code' => 'MOBILE_APP_DISABLED']);
});
