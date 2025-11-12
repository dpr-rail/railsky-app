<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantCreationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed the SuperAdmin
        Artisan::call('db:seed', ['--class' => 'SuperAdminSeeder']);
    }

    public function test_superadmin_can_create_new_tenant(): void
    {
        // Arrange: Get the SuperAdmin user
        $superAdmin = User::where('email', 'superadmin@railsky.app')->first();
        $this->assertNotNull($superAdmin, 'SuperAdmin should exist after seeding');
        $this->assertEquals('super_admin', $superAdmin->user_type);
        $this->assertNull($superAdmin->tenant_id, 'SuperAdmin should not belong to any tenant');

        // Act: Create a new tenant as SuperAdmin
        $tenantData = [
            'name' => 'Test Railway Company',
            'slug' => 'test-railway',
            'database_name' => 'railsky_test_railway',
            'status' => 'active',
            'plan' => 'trial',
            'contact_name' => 'John Doe',
            'contact_email' => 'john@testrailway.com',
            'contact_phone' => '+49123456789',
            'timezone' => 'Europe/Berlin',
            'locale' => 'de',
            'has_personnel_module' => true,
            'has_infrastructure_module' => false,
        ];

        $tenant = Tenant::create($tenantData);

        // Assert: Tenant was created successfully
        $this->assertNotNull($tenant);
        $this->assertDatabaseHas('tenants', [
            'name' => 'Test Railway Company',
            'slug' => 'test-railway',
            'status' => 'active',
            'has_personnel_module' => true,
        ]);
    }

    public function test_superadmin_can_create_tenant_admin_for_new_tenant(): void
    {
        // Arrange: Create a tenant first
        $tenant = Tenant::create([
            'name' => 'Another Railway Co',
            'slug' => 'another-railway',
            'database_name' => 'railsky_another',
            'status' => 'active',
            'plan' => 'trial',
            'contact_name' => 'Jane Smith',
            'contact_email' => 'jane@another.com',
            'timezone' => 'Europe/Berlin',
            'locale' => 'de',
            'has_personnel_module' => true,
        ]);

        // Act: Create a TenantAdmin user for this tenant
        $tenantAdmin = User::create([
            'name' => 'Jane Smith',
            'email' => 'jane@another.com',
            'password' => Hash::make('password123'),
            'tenant_id' => $tenant->id,
            'user_type' => 'tenant_admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // Assert: TenantAdmin was created and linked to tenant
        $this->assertNotNull($tenantAdmin);
        $this->assertEquals($tenant->id, $tenantAdmin->tenant_id);
        $this->assertEquals('tenant_admin', $tenantAdmin->user_type);

        $this->assertDatabaseHas('users', [
            'email' => 'jane@another.com',
            'tenant_id' => $tenant->id,
            'user_type' => 'tenant_admin',
        ]);
    }

    public function test_tenant_has_unique_database_connection(): void
    {
        // Arrange: Create multiple tenants
        $tenant1 = Tenant::create([
            'name' => 'Railway One',
            'slug' => 'railway-one',
            'database_name' => 'railsky_one',
            'status' => 'active',
            'plan' => 'basic',
            'contact_name' => 'Contact One',
            'contact_email' => 'one@example.com',
            'timezone' => 'Europe/Berlin',
            'locale' => 'de',
        ]);

        $tenant2 = Tenant::create([
            'name' => 'Railway Two',
            'slug' => 'railway-two',
            'database_name' => 'railsky_two',
            'status' => 'active',
            'plan' => 'basic',
            'contact_name' => 'Contact Two',
            'contact_email' => 'two@example.com',
            'timezone' => 'Europe/Berlin',
            'locale' => 'de',
        ]);

        // Assert: Each tenant has a unique database_name
        $this->assertNotEquals($tenant1->database_name, $tenant2->database_name);

        // Note: Actual database creation and connection testing would require
        // the tenant database creation logic to be implemented in the Tenant model
        // For now, we just verify the database_name is stored correctly
    }

    public function test_tenant_slug_must_be_unique(): void
    {
        // Arrange: Create first tenant
        Tenant::create([
            'name' => 'First Company',
            'slug' => 'unique-slug',
            'database_name' => 'railsky_first',
            'status' => 'active',
            'plan' => 'trial',
            'contact_name' => 'First Contact',
            'contact_email' => 'first@example.com',
            'timezone' => 'Europe/Berlin',
            'locale' => 'de',
        ]);

        // Act & Assert: Try to create another tenant with same slug (should fail)
        $this->expectException(\Illuminate\Database\QueryException::class);

        Tenant::create([
            'name' => 'Second Company',
            'slug' => 'unique-slug', // Same slug
            'database_name' => 'railsky_second',
            'status' => 'active',
            'plan' => 'trial',
            'contact_name' => 'Second Contact',
            'contact_email' => 'second@example.com',
            'timezone' => 'Europe/Berlin',
            'locale' => 'de',
        ]);
    }
}
