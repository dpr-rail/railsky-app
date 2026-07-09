<?php

use App\Filament\Admin\Resources\EmployeeResource;
use App\Models\InstalledModule;
use App\Models\Settings;
use App\Models\User;
use App\Services\ModuleAccessService;

beforeEach(function () {
    createTenant();
});

it('reports a module as disabled by default', function () {
    InstalledModule::query()->updateOrInsert(
        ['code' => 'personal_management'],
        ['name' => 'Personalmanagement', 'item_type' => 'module', 'is_enabled' => false]
    );

    expect(app(ModuleAccessService::class)->isModuleEnabled('personal_management'))->toBeFalse();
});

it('reports a module as enabled once toggled on', function () {
    InstalledModule::query()->updateOrInsert(
        ['code' => 'personal_management'],
        ['name' => 'Personalmanagement', 'item_type' => 'module', 'is_enabled' => true]
    );

    expect(app(ModuleAccessService::class)->isModuleEnabled('personal_management'))->toBeTrue();
});

it('checks both module and feature requirements together', function () {
    InstalledModule::query()->updateOrInsert(
        ['code' => 'infrastructure_module'],
        ['name' => 'Infrastruktur', 'item_type' => 'module', 'is_enabled' => true]
    );
    InstalledModule::query()->updateOrInsert(
        ['code' => 'inf_train_control'],
        ['name' => 'ZLB', 'item_type' => 'feature', 'parent_module_code' => 'infrastructure_module', 'is_enabled' => false]
    );

    $service = app(ModuleAccessService::class);

    expect($service->canAccess('infrastructure_module', null))->toBeTrue()
        ->and($service->canAccess('infrastructure_module', 'inf_train_control'))->toBeFalse();

    InstalledModule::query()->where('code', 'inf_train_control')->update(['is_enabled' => true]);
    $service->clearCache();

    expect($service->canAccess('infrastructure_module', 'inf_train_control'))->toBeTrue();
});

it('gates a Filament resource behind its required module via HasModuleAccess', function () {
    InstalledModule::query()->updateOrInsert(
        ['code' => 'personal_management'],
        ['name' => 'Personalmanagement', 'item_type' => 'module', 'is_enabled' => false]
    );

    expect(EmployeeResource::canAccess())->toBeFalse();

    InstalledModule::query()->where('code', 'personal_management')->update(['is_enabled' => true]);
    app(ModuleAccessService::class)->clearCache();

    $user = User::factory()->create(['user_type' => 'tenant_admin', 'is_active' => true]);
    $this->actingAs($user);

    expect(EmployeeResource::canAccess())->toBeTrue();
});

it('redirects to the module settings page until setup is completed', function () {
    Settings::current()->update(['setup_completed' => false]);

    $user = User::factory()->create(['user_type' => 'tenant_admin', 'is_active' => true]);
    $this->actingAs($user);

    $response = $this->get('/');

    $response->assertRedirect(\App\Filament\Admin\Pages\ModuleSettings::getUrl());
});

it('allows normal panel access once setup is completed', function () {
    Settings::current()->update(['setup_completed' => true]);

    $user = User::factory()->create(['user_type' => 'tenant_admin', 'is_active' => true]);
    $this->actingAs($user);

    $response = $this->get('/');

    expect($response->status())->not->toBe(302);
});
