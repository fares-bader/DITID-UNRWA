<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\User;
use App\Models\WarehouseStocktake;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WarehouseStocktake>
 */
class WarehouseStocktakeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location_id' => Location::factory()->state(['is_warehouse' => true]),
            'warehouse_name' => $this->faker->city(), 'title' => $this->faker->sentence(3),
            'status' => WarehouseStocktake::OPEN, 'created_by' => User::factory(),
        ];
    }
}
