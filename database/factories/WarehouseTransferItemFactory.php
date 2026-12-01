<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\WarehouseTransfer;
use App\Models\WarehouseTransferItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WarehouseTransferItem>
 */
class WarehouseTransferItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'warehouse_transfer_id' => WarehouseTransfer::factory(),
            'item_type' => Asset::class,
            'item_id' => Asset::factory(),
            'quantity' => 1,
        ];
    }
}
