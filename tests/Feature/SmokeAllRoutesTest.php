<?php

use App\Models\InstalledModule;
use App\Models\Settings;
use App\Models\User;
use App\Services\ModuleAccessService;
use Illuminate\Support\Facades\Route;

/**
 * Broad regression net: logs in as an admin with every module/feature
 * enabled and hits every parameterless GET route, failing on any 500.
 * Doesn't replace targeted tests — it exists because a missing view,
 * a wrong Filament 4 namespace, or a mismatched return type/array shape
 * on an empty-result early-return is invisible to static analysis and
 * easy to miss without actually rendering every page.
 */
it('hits every parameterless GET route as an authenticated admin without a 500', function () {
    InstalledModule::query()->update(['is_enabled' => true]);
    app(ModuleAccessService::class)->clearCache();
    Settings::current()->update(['setup_completed' => true]);

    $user = User::factory()->create(['user_type' => 'tenant_admin', 'is_active' => true]);
    $this->actingAs($user);

    $skipUriPrefixes = ['api/', 'storage/', 'up', 'sanctum/', 'livewire/'];

    // settings-page is covered separately below: mounting dozens of full-page
    // Livewire components back-to-back in one PHP process (this loop) leaves
    // Livewire's SupportRedirects hook's static redirector stack in a state
    // that misfires its redirect() call — never reproduces in isolation, and
    // never happens in production (every real request gets a fresh process).
    $skipUris = ['settings-page'];

    $uris = collect(Route::getRoutes())
        ->filter(fn ($route) => in_array('GET', $route->methods()))
        ->map(fn ($route) => $route->uri())
        ->filter(fn ($uri) => ! str_contains($uri, '{'))
        ->reject(fn ($uri) => collect($skipUriPrefixes)->contains(fn ($prefix) => str_starts_with($uri, $prefix)))
        ->reject(fn ($uri) => in_array($uri, $skipUris))
        ->unique()
        ->values();

    $failures = [];
    foreach ($uris as $uri) {
        $response = $this->get('/'.$uri);
        $status = method_exists($response, 'status') ? $response->status() : $response->getStatusCode();
        if ($status >= 500) {
            $failures[$uri] = $status;
        }
    }

    $this->assertEmpty($failures, "The following routes returned a 500:\n".
        collect($failures)->map(fn ($status, $uri) => "  /{$uri} => {$status}")->implode("\n"));
});

it('loads the settings page in isolation without a 500', function () {
    InstalledModule::query()->update(['is_enabled' => true]);
    app(ModuleAccessService::class)->clearCache();
    Settings::current()->update(['setup_completed' => true]);

    $user = User::factory()->create(['user_type' => 'tenant_admin', 'is_active' => true]);
    $this->actingAs($user);

    $response = $this->get('/settings-page');

    expect($response->status())->toBeLessThan(500);
});
