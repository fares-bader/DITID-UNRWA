<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WarehouseStocktake;
use App\Models\WarehouseStocktakeEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WarehouseStocktakeEvent>
 */
class WarehouseStocktakeEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'warehouse_stocktake_id' => WarehouseStocktake::factory(), 'actor_id' => User::factory(),
            'event_type' => 'created',
        ];
    }
}
