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
     * The factory password is fixed for test-fixture predictability only.
     * It is NEVER used by the production seeder (see DatabaseSeeder, which
     * generates a per-run random bootstrap password). Tests that need to
     * log in should pass an explicit password to ->create([...]).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'role' => 'staff',
            'is_active' => true,
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('factory-fixture-only'),
            'password_changed_at' => now(),
        ];
    }
}
