<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Auto-assign the matching Spatie role (with full module CRUD
     * permissions) when user_type is tenant_admin, mirroring what
     * AdminSeeder + RolesAndPermissionsSeeder do together in production.
     * Without this, factories creating ['user_type' => 'tenant_admin']
     * would fail every module-permission check added in HasModuleAccess,
     * since tests don't run the seeders and the column alone grants no
     * Spatie permissions.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (\App\Models\User $user) {
            if ($user->user_type !== 'tenant_admin') {
                return;
            }

            $role = \Spatie\Permission\Models\Role::firstOrCreate(
                ['name' => 'tenant_admin', 'guard_name' => 'web']
            );

            $modulePermissions = [];
            foreach (\Database\Seeders\RolesAndPermissionsSeeder::MODULE_CODES as $code) {
                foreach (\Database\Seeders\RolesAndPermissionsSeeder::CRUD_ACTIONS as $action) {
                    $modulePermissions[] = "{$action}_{$code}";
                }
            }
            foreach ($modulePermissions as $permission) {
                \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
            }
            $role->givePermissionTo($modulePermissions);

            if (! $user->hasRole('tenant_admin')) {
                $user->assignRole($role);
            }
        });
    }
}
