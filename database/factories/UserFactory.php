<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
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
            'role' => User::ROLE_DEMO,
            'license_type' => 'demo',
            'status' => 'active',
            'max_sessions' => 1,
            'license_expires_at' => now()->addDays(30),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            if (!Schema::hasTable('roles') || !Schema::hasTable('model_has_roles')) {
                return;
            }

            $spatieRole = match ($user->role) {
                User::ROLE_SUPER_ADMIN => 'super_admin',
                User::ROLE_BUSINESS => 'team_owner',
                User::ROLE_TECH => 'team_worker',
                User::ROLE_INDIVIDUAL => 'individual',
                default => 'demo',
            };

            if (\Spatie\Permission\Models\Role::where('name', $spatieRole)->exists()) {
                $user->syncRoles([$spatieRole]);
            }
        });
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
}
