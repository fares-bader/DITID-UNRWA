<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\User;
use App\Models\WarehouseTransfer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WarehouseTransfer>
 */
class WarehouseTransferFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source_location_id' => Location::factory(),
            'destination_location_id' => Location::factory(),
            'requested_by' => User::factory(),
            'status' => WarehouseTransfer::STATUS_PENDING,
            'note' => null,
        ];
    }
}
