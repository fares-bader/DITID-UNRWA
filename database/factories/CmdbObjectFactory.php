<?php

namespace Database\Factories;

use App\Models\CmdbObject;
use App\Models\CmdbObjectType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CmdbObject> */
class CmdbObjectFactory extends Factory
{
    protected $model = CmdbObject::class;

    public function definition(): array
    {
        return ['name' => $this->faker->unique()->words(3, true), 'type_id' => CmdbObjectType::factory()];
    }
}