<?php

namespace Database\Factories;

use App\Models\ChatSession;
use App\Models\User;
use App\PreferredLanguage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatSession>
 */
class ChatSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'guest_token' => null,
            'title' => fake()->sentence(4),
            'detected_crop' => null,
            'detected_disease' => null,
            'language' => PreferredLanguage::Bn,
        ];
    }

    /**
     * Indicate that the session belongs to an anonymous guest.
     */
    public function guest(): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => null,
            'guest_token' => fake()->regexify('[A-Za-z0-9]{40}'),
        ]);
    }
}
