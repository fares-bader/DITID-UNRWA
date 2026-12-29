<?php

namespace Database\Factories;

use App\Models\CmdbCustomList;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CmdbCustomList>
 */
class CmdbCustomListFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->words(3, true),
            'values' => ['Production', 'Testing', 'Development'],
        ];
    }
}
