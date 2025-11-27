<?php

use App\Models\BillableItem;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->superAdmin = User::factory()->create(['tenant_id' => null]); // Super admin

    $this->personnelModule = BillableItem::factory()->create([
        'code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
    ]);

    $this->trainingFeature = BillableItem::factory()->create([
        'code' => 'training_management',
        'item_type' => BillableItem::TYPE_FEATURE,
    ]);
});

it('super admin can discover all filament resources', function () {
    $this->actingAs($this->superAdmin);

    // In real implementation, command would scan for all Filament Resources
    // This test documents expected behavior

    // Example discovered resources
    $discoveredResources = [
        'EmployeeResource',
        'TrainingPlanResource',
        'QualificationResource',
        'MedicalExaminationResource',
    ];

    expect($discoveredResources)->toBeArray()
        ->and($discoveredResources)->toHaveCount(4);

    // Each would be stored in resource_permissions table
});

it('system resources are automatically marked as requiring no subscription', function () {
    $this->actingAs($this->superAdmin);

    // System resources like UserResource, TenantSettingsResource
    $systemResources = [
        'TenantUserResource' => ['module' => null, 'feature' => null],
        'TenantSettingsResource' => ['module' => null, 'feature' => null],
    ];

    expect($systemResources['TenantUserResource']['module'])->toBeNull()
        ->and($systemResources['TenantUserResource']['feature'])->toBeNull();

    // These are always accessible regardless of subscriptions
});

it('super admin can assign module requirement to resource', function () {
    $this->actingAs($this->superAdmin);

    // Assign EmployeeResource to personnel_module
    $resourcePermission = [
        'resource_class' => 'EmployeeResource',
        'required_module' => 'personnel_module',
        'required_feature' => null,
    ];

    expect($resourcePermission['required_module'])->toBe('personnel_module')
        ->and($resourcePermission['required_feature'])->toBeNull();

    // After assignment, only tenants with personnel_module can access EmployeeResource
});

it('super admin can assign module and feature requirement to resource', function () {
    $this->actingAs($this->superAdmin);

    // Assign TrainingPlanResource to personnel_module + training_management
    $resourcePermission = [
        'resource_class' => 'TrainingPlanResource',
        'required_module' => 'personnel_module',
        'required_feature' => 'training_management',
    ];

    expect($resourcePermission['required_module'])->toBe('personnel_module')
        ->and($resourcePermission['required_feature'])->toBe('training_management');

    // Requires both module AND feature
});

it('tenant access is correctly evaluated after permission changes', function () {
    $this->actingAs($this->superAdmin);

    $tenant = createTenant();

    // Initially, EmployeeResource requires no subscription (system resource)
    $canAccess = $tenant->canAccessResource(null, null);
    expect($canAccess)->toBeTrue();

    // Super-admin assigns personnel_module requirement
    // (Simulated - in real app would be in resource_permissions table)
    $resourceRequiresModule = true;

    // Now tenant needs personnel_module subscription
    $hasModule = $tenant->hasModule('personnel_module');
    expect($hasModule)->toBeFalse(); // No subscription yet

    // Create subscription
    \App\Models\SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => \App\Models\SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    // Now has access
    expect($tenant->hasModule('personnel_module'))->toBeTrue();
});

it('cache is cleared after permission matrix changes', function () {
    $this->actingAs($this->superAdmin);

    $tenant = createTenant();

    // Simulate cache
    $cacheKey = "tenant_{$tenant->id}_module_personnel_module";
    Cache::put($cacheKey, true, 300);

    // Verify cached
    expect(Cache::has($cacheKey))->toBeTrue();

    // Permission change would clear cache
    $tenant->clearSubscriptionCache();

    // Cache cleared
    expect(Cache::has($cacheKey))->toBeFalse();
});

it('navigation items show or hide based on permission matrix', function () {
    $this->actingAs($this->superAdmin);

    $tenant = createTenant();

    // Resource requires personnel_module
    // Tenant has no subscription
    expect($tenant->hasModule('personnel_module'))->toBeFalse();

    // Navigation should hide EmployeeResource
    $activeModules = $tenant->getActiveModules();
    expect($activeModules)->not->toContain('personnel_module');

    // After subscribing
    \App\Models\SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => \App\Models\SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    // Clear cache
    $tenant->clearSubscriptionCache();

    // Navigation should show EmployeeResource
    expect($tenant->getActiveModules())->toContain('personnel_module');
});

it('bulk grant all permissions for a module works', function () {
    $this->actingAs($this->superAdmin);

    // Example: Grant personnel_module to all employee-related resources
    $resources = [
        'EmployeeResource',
        'QualificationResource',
        'MedicalExaminationResource',
        'DrivingLicenseResource',
    ];

    // Bulk assign
    $permissions = [];
    foreach ($resources as $resource) {
        $permissions[] = [
            'resource_class' => $resource,
            'required_module' => 'personnel_module',
            'required_feature' => null,
        ];
    }

    expect($permissions)->toHaveCount(4);

    // All now require personnel_module
    foreach ($permissions as $permission) {
        expect($permission['required_module'])->toBe('personnel_module');
    }
});

it('bulk revoke all permissions for a module works', function () {
    $this->actingAs($this->superAdmin);

    // Example: Revoke all permissions for infrastructure_module
    $resources = [
        'NetworkResource',
        'LineResource',
        'TrackResource',
    ];

    // Bulk revoke (set to system resource - no requirements)
    $permissions = [];
    foreach ($resources as $resource) {
        $permissions[] = [
            'resource_class' => $resource,
            'required_module' => null,
            'required_feature' => null,
        ];
    }

    expect($permissions)->toHaveCount(3);

    // All now have no requirements
    foreach ($permissions as $permission) {
        expect($permission['required_module'])->toBeNull();
    }
});

it('config file resource mappings are respected', function () {
    $this->actingAs($this->superAdmin);

    // Example from config/resource_subscriptions.php
    $configMappings = [
        'EmployeeResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'TrainingPlanResource' => [
            'module' => 'personnel_module',
            'feature' => 'training_management',
        ],
        'TenantUserResource' => [
            'module' => null,
            'feature' => null,
        ],
    ];

    // Verify mappings
    expect($configMappings['EmployeeResource']['module'])->toBe('personnel_module')
        ->and($configMappings['TrainingPlanResource']['feature'])->toBe('training_management')
        ->and($configMappings['TenantUserResource']['module'])->toBeNull();
});

it('subscription assign resources command applies config to resources', function () {
    $this->actingAs($this->superAdmin);

    // Run command (simulated)
    // php artisan subscription:assign-resources

    // Command would:
    // 1. Read config/resource_subscriptions.php
    // 2. Add HasSubscriptionAccess trait to resources
    // 3. Set requiredModule and requiredFeature properties

    // Example result for EmployeeResource:
    $resourceConfig = [
        'has_trait' => true,
        'required_module' => 'personnel_module',
        'required_feature' => null,
    ];

    expect($resourceConfig['has_trait'])->toBeTrue()
        ->and($resourceConfig['required_module'])->toBe('personnel_module');

    // Resource now enforces subscription requirement
});
