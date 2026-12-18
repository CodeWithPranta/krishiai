<?php

namespace Database\Factories;

use App\Models\Union;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Union>
 */
class UnionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->city();

        return [
            'upazila_id' => UpazilaFactory::new(),
            'name_en' => $name,
            'name_bn' => $name,
        ];
    }
}
