<?php

namespace Database\Factories;

use App\Models\User;
use App\PreferredLanguage;
use App\UserRole;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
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
     * Indicate that the user is a platform administrator.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Admin,
        ]);
    }

    /**
     * Indicate that the user is a verified seller.
     */
    public function verifiedSeller(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_verified_seller' => true,
            'preferred_language' => PreferredLanguage::Bn,
        ]);
    }

    /**
     * Give the user a verified Bangladeshi mobile number.
     */
    public function verifiedPhone(): static
    {
        return $this->state(fn (array $attributes): array => [
            'phone' => '018'.fake()->unique()->numerify('########'),
            'phone_verified_at' => now(),
        ]);
    }
}
