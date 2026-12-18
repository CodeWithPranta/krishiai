<?php

namespace Database\Factories;

use App\Models\AiResponseCache;
use App\PreferredLanguage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiResponseCache>
 */
class AiResponseCacheFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $question = fake()->unique()->sentence();

        return [
            'question_hash' => hash('sha256', $question.'|bn'),
            'normalized_question' => $question,
            'language' => PreferredLanguage::Bn,
            'cached_reply' => fake()->paragraph(),
            'medicine_ids' => [],
            'hit_count' => 1,
        ];
    }
}
