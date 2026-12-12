<?php

use App\Models\InstalledModule;
use App\Services\ModuleAccessService;
use App\Support\ModuleLanding;
use Illuminate\Http\Request;

beforeEach(function () {
    createTenant();
    foreach (['personal_management', 'infrastructure_module'] as $code) {
        InstalledModule::query()->updateOrInsert(
            ['code' => $code],
            ['name' => $code, 'item_type' => 'module', 'is_enabled' => true]
        );
    }
    app(ModuleAccessService::class)->clearCache();
    $this->actingAs(createUser([]));
});

it('sends the user to the dashboard of the module they switch to', function () {
    $this->withSession(['module_context' => 'personnel'])
        ->post('/admin/switch-module', ['module' => 'infrastructure', 'redirect' => '/employees'])
        ->assertRedirect(route('filament.admin.pages.infrastructure-dashboard', absolute: false));
});

it('returns to the page last viewed in that module', function () {
    $this->withSession([
        'module_context' => 'personnel',
        'module_last_urls' => ['infrastructure' => '/inf-lines?tableSearch=abc'],
    ])->post('/admin/switch-module', ['module' => 'infrastructure', 'redirect' => '/employees'])
        ->assertRedirect('/inf-lines?tableSearch=abc');
});

it('keeps the current page when the active module is clicked again', function () {
    $this->withSession(['module_context' => 'personnel'])
        ->post('/admin/switch-module', ['module' => 'personnel', 'redirect' => '/employees'])
        ->assertRedirect('/employees');
});

it('ignores a remembered url that is not a local path', function () {
    $this->withSession([
        'module_context' => 'personnel',
        'module_last_urls' => ['infrastructure' => '//evil.example/x'],
    ])->post('/admin/switch-module', ['module' => 'infrastructure'])
        ->assertRedirect(route('filament.admin.pages.infrastructure-dashboard', absolute: false));
});

it('remembers only plain page views, not livewire or json requests', function () {
    $session = app('session.store');

    $page = Request::create('/employees?page=2', 'GET');
    $page->setLaravelSession($session);
    ModuleLanding::remember($page, 'personnel');
    expect($session->get('module_last_urls.personnel'))->toBe('/employees?page=2');

    $livewire = Request::create('/livewire/update', 'POST');
    $livewire->setLaravelSession($session);
    ModuleLanding::remember($livewire, 'personnel');

    $json = Request::create('/inf-lines', 'GET', server: ['HTTP_ACCEPT' => 'application/json']);
    $json->setLaravelSession($session);
    ModuleLanding::remember($json, 'infrastructure');

    expect($session->get('module_last_urls.personnel'))->toBe('/employees?page=2')
        ->and($session->get('module_last_urls.infrastructure'))->toBeNull();
});
