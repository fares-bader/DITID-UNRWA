<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\WarehouseStocktake;
use App\Models\WarehouseStocktakeItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WarehouseStocktakeItem>
 */
class WarehouseStocktakeItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'warehouse_stocktake_id' => WarehouseStocktake::factory(), 'item_type' => 'assets',
            'item_id' => Asset::factory(), 'item_key' => $this->faker->unique()->uuid(),
            'name' => $this->faker->words(3, true), 'asset_tag' => $this->faker->unique()->uuid(),
            'expected_quantity' => 1, 'counted_quantity' => null, 'countable' => true,
            'snapshot' => ['model' => 'Stocktake test'], 'initial_fingerprint' => hash('sha256', 'test'),
        ];
    }
}
