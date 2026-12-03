<?php

namespace Database\Factories;

use App\Models\CmdbObjectType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CmdbObjectType> */
class CmdbObjectTypeFactory extends Factory
{
    protected $model = CmdbObjectType::class;

    public function definition(): array
    {
        return ['name' => $this->faker->unique()->words(3, true)];
    }
}