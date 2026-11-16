<?php

namespace Tests\Feature\Inventory;

use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\Accessory;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Location;
use App\Models\Statuslabel;
use App\Models\User;
use Tests\TestCase;

class InventoryDashboardTest extends TestCase
{
    public function test_asset_inventory_separates_ready_issued_and_physical_warehouse_counts()
    {
        $warehouse = Location::factory()->create(['name' => 'Main Warehouse', 'is_warehouse' => true]);
        $warehouseShelf = Location::factory()->create(['name' => 'Shelf A', 'parent_id' => $warehouse->id]);
        $office = Location::factory()->create(['name' => 'Office']);
        $assetModel = AssetModel::factory()->create();
        $user = User::factory()->create();

        Asset::factory()->create(['model_id' => $assetModel->id, 'location_id' => $warehouseShelf->id]);
        Asset::factory()->create(['model_id' => $assetModel->id, 'location_id' => $office->id]);
        Asset::factory()->create([
            'model_id' => $assetModel->id,
            'location_id' => $warehouse->id,
            'assigned_to' => $user->id,
            'assigned_type' => User::class,
        ]);
        Asset::factory()->create([
            'model_id' => $assetModel->id,
            'location_id' => $warehouseShelf->id,
            'status_id' => Statuslabel::factory()->outForRepair()->create()->id,
        ]);

        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('inventory.dashboard', ['type' => 'assets']))
            ->assertOk()
            ->assertViewHas('summary', function (array $summary): bool {
                $this->assertSame(4, $summary['assets']['total']);
                $this->assertSame(1, $summary['assets']['issued']);
                $this->assertSame(2, $summary['assets']['remaining']);
                $this->assertSame(1, $summary['assets']['unavailable']);
                $this->assertSame(3, $summary['assets']['warehouse']);

                return true;
            });

        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('inventory.dashboard', [
                'type' => 'assets',
                'group_by' => 'model',
                'group' => $assetModel->id,
                'warehouse' => $warehouse->id,
            ]))
            ->assertOk()
            ->assertViewHas('groups', function ($groups): bool {
                $this->assertSame(3, (int) $groups->getCollection()->sum('total_count'));
                $this->assertSame(1, (int) $groups->getCollection()->sum('remaining_count'));
                $this->assertSame(1, (int) $groups->getCollection()->sum('unavailable_count'));
                $this->assertSame(3, (int) $groups->getCollection()->sum('warehouse_count'));

                return true;
            })
            ->assertViewHas('items', function ($items): bool {
                $this->assertSame(3, (int) $items->getCollection()->sum('warehouse'));
                $this->assertSame(1, (int) $items->getCollection()->sum('remaining'));
                $this->assertSame(1, (int) $items->getCollection()->sum('unavailable'));

                return true;
            });
    }

    public function test_location_can_be_marked_as_a_warehouse_and_cleared()
    {
        $user = User::factory()->superuser()->create();

        $this->actingAs($user)
            ->post(route('locations.store'), ['name' => 'Warehouse Location', 'is_warehouse' => '1'])
            ->assertRedirect(route('locations.index'));

        $location = Location::where('name', 'Warehouse Location')->firstOrFail();
        $this->assertTrue($location->is_warehouse);

        $this->actingAs($user)
            ->put(route('locations.update', $location), ['name' => 'Warehouse Location'])
            ->assertRedirect(route('locations.index'));

        $this->assertFalse($location->fresh()->is_warehouse);
    }

    public function test_available_stock_at_warehouse_locations_is_reported_separately()
    {
        $warehouse = Location::factory()->create(['is_warehouse' => true]);
        Accessory::factory()->create(['location_id' => $warehouse->id, 'qty' => 8]);
        Consumable::factory()->create(['location_id' => $warehouse->id, 'qty' => 12]);
        Component::factory()->create(['location_id' => $warehouse->id, 'qty' => 5]);

        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('inventory.dashboard', ['type' => 'accessories']))
            ->assertOk()
            ->assertViewHas('summary', function (array $summary): bool {
                $this->assertSame(8, $summary['accessories']['total']);
                $this->assertSame(8, $summary['accessories']['remaining']);
                $this->assertSame(8, $summary['accessories']['warehouse']);
                $this->assertSame(12, $summary['consumables']['warehouse']);
                $this->assertSame(5, $summary['components']['warehouse']);
                $this->assertNull($summary['licenses']['warehouse']);
                $this->assertNull($summary['cmdb']['warehouse']);

                return true;
            });
    }
}
