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
     * Auto-assign the admin role (with every generated Resource/Page
     * permission) when user_type is admin, mirroring what
     * AdminSeeder + RolesAndPermissionsSeeder do together in production.
     * Without this, factories creating ['user_type' => 'admin']
     * would fail every per-Resource permission check added in
     * HasModuleAccess, since tests don't run the seeders and the column
     * alone grants no Spatie permissions.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (\App\Models\User $user) {
            if ($user->user_type !== 'admin') {
                return;
            }

            (new \Database\Seeders\RolesAndPermissionsSeeder)->run();

            $role = \Spatie\Permission\Models\Role::firstOrCreate(
                ['name' => 'admin', 'guard_name' => 'web']
            );

            if (! $user->hasRole('admin')) {
                $user->assignRole($role);
            }
        });
    }
}
