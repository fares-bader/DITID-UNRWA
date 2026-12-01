<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Accessory;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Location;
use App\Models\Statuslabel;
use App\Models\User;
use App\Models\WarehouseTransfer;
use Tests\TestCase;

class WarehouseTransfersTest extends TestCase
{
    public function test_transfer_templates_compile_to_valid_php(): void
    {
        foreach (['create', 'index', 'show'] as $template) {
            $compiled = app('blade.compiler')->compileString(
                file_get_contents(resource_path('views/warehouse-transfers/'.$template.'.blade.php'))
            );

            $this->assertIsArray(token_get_all($compiled, TOKEN_PARSE));
        }
    }

    public function test_create_page_loads_components_available_for_transfer(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $destination = Location::factory()->create(['is_warehouse' => true]);
        $component = Component::factory()->create(['location_id' => $source->id, 'qty' => 10]);

        $this->actingAs($manager)
            ->get(route('warehouse-transfers.create'))
            ->assertOk()
            ->assertSee($component->name);
    }

    public function test_create_page_requires_a_warehouse_manager_or_transfer_permission(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('warehouse-transfers.create'))
            ->assertForbidden();
    }

    public function test_create_page_only_lists_ready_to_deploy_unassigned_assets(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        Location::factory()->create(['is_warehouse' => true]);
        $readyAsset = Asset::factory()->create(['location_id' => $source->id]);
        $pendingAsset = Asset::factory()->create([
            'location_id' => $source->id,
            'status_id' => Statuslabel::factory()->pending()->create()->id,
        ]);
        $checkedOutAsset = Asset::factory()->create([
            'location_id' => $source->id,
            'assigned_to' => User::factory()->create()->id,
        ]);

        $this->actingAs($manager)
            ->get(route('warehouse-transfers.create'))
            ->assertOk()
            ->assertSee($readyAsset->asset_tag)
            ->assertDontSee($pendingAsset->asset_tag)
            ->assertDontSee($checkedOutAsset->asset_tag);
    }

    public function test_create_page_shows_available_quantities_for_stock_categories(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        Accessory::factory()->create(['location_id' => $source->id, 'name' => 'Transfer Keyboard', 'qty' => 4]);
        Consumable::factory()->create(['location_id' => $source->id, 'name' => 'Transfer Paper', 'qty' => 6]);
        Component::factory()->create(['location_id' => $source->id, 'name' => 'Transfer RAM', 'qty' => 8]);

        $this->actingAs($manager)
            ->get(route('warehouse-transfers.create'))
            ->assertOk()
            ->assertSee('Transfer Keyboard')
            ->assertSee('Transfer Paper')
            ->assertSee('Transfer RAM')
            ->assertSee(trans('general.warehouse_transfer_available_quantity'));
    }

    public function test_partial_stock_transfer_splits_the_stock_between_locations(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $destination = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $accessory = Accessory::factory()->create(['location_id' => $source->id, 'qty' => 5]);

        $this->actingAs($manager)
            ->post(route('warehouse-transfers.store'), [
                'source_location_id' => $source->id,
                'destination_location_id' => $destination->id,
                'accessory_quantities' => [$accessory->id => 2],
            ])
            ->assertRedirect(route('warehouse-transfers.index'));

        $this->assertSame(3, (int) $accessory->fresh()->qty);
        $this->assertDatabaseHas('accessories', [
            'location_id' => $destination->id,
            'name' => $accessory->name,
            'qty' => 2,
        ]);
    }

    public function test_store_rejects_assets_that_are_not_ready_to_deploy(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $destination = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $pendingAsset = Asset::factory()->create([
            'location_id' => $source->id,
            'status_id' => Statuslabel::factory()->pending()->create()->id,
        ]);

        $this->actingAs($manager)
            ->from(route('warehouse-transfers.create'))
            ->post(route('warehouse-transfers.store'), [
                'source_location_id' => $source->id,
                'destination_location_id' => $destination->id,
                'asset_ids' => [$pendingAsset->id],
            ])
            ->assertRedirect(route('warehouse-transfers.create'))
            ->assertSessionHasErrors('asset_ids');

        $this->assertSame($source->id, (int) $pendingAsset->fresh()->location_id);
        $this->assertDatabaseCount('warehouse_transfers', 0);
    }

    public function test_transfer_details_show_items_and_sender_and_approver(): void
    {
        $sender = User::factory()->create(['first_name' => 'Warehouse', 'last_name' => 'Sender']);
        $approver = User::factory()->create(['first_name' => 'Warehouse', 'last_name' => 'Approver']);
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $sender->id]);
        $destination = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $approver->id]);
        $asset = Asset::factory()->create(['location_id' => $source->id]);
        $transfer = WarehouseTransfer::factory()->create([
            'source_location_id' => $source->id,
            'destination_location_id' => $destination->id,
            'requested_by' => $sender->id,
            'approved_by' => $approver->id,
            'status' => WarehouseTransfer::STATUS_APPROVED,
        ]);
        $transfer->items()->create([
            'item_type' => Asset::class,
            'item_id' => $asset->id,
            'quantity' => 1,
        ]);

        $this->actingAs($sender)
            ->get(route('warehouse-transfers.show', $transfer))
            ->assertOk()
            ->assertSee($asset->asset_tag)
            ->assertSee('Warehouse Sender')
            ->assertSee('Warehouse Approver');

        $this->get(route('warehouse-transfers.index'))
            ->assertOk()
            ->assertSee(trans('general.warehouse_transfer_sent_by'))
            ->assertSee(trans('general.warehouse_transfer_approved_by'))
            ->assertSee('Warehouse Sender')
            ->assertSee('Warehouse Approver');
    }

    public function test_transfer_details_require_a_related_warehouse_user(): void
    {
        $sourceManager = User::factory()->create();
        $destinationManager = User::factory()->create();
        $unrelatedUser = User::factory()->create();
        $transfer = WarehouseTransfer::factory()->create([
            'source_location_id' => Location::factory()->create(['is_warehouse' => true, 'manager_id' => $sourceManager->id])->id,
            'destination_location_id' => Location::factory()->create(['is_warehouse' => true, 'manager_id' => $destinationManager->id])->id,
            'requested_by' => $sourceManager->id,
        ]);

        $this->actingAs($unrelatedUser)
            ->get(route('warehouse-transfers.show', $transfer))
            ->assertForbidden();
    }

    public function test_same_warehouse_manager_transfer_is_approved_automatically(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $destination = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $asset = Asset::factory()->create(['location_id' => $source->id]);

        $this->actingAs($manager)
            ->post(route('warehouse-transfers.store'), [
                'source_location_id' => $source->id,
                'destination_location_id' => $destination->id,
                'asset_ids' => [$asset->id],
            ])
            ->assertRedirect(route('warehouse-transfers.index'));

        $this->assertSame($destination->id, (int) $asset->fresh()->location_id);
        $this->assertDatabaseHas('warehouse_transfers', [
            'source_location_id' => $source->id,
            'destination_location_id' => $destination->id,
            'status' => WarehouseTransfer::STATUS_APPROVED,
        ]);
    }

    public function test_different_destination_manager_must_approve_before_inventory_moves(): void
    {
        $sourceManager = User::factory()->create();
        $destinationManager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $sourceManager->id]);
        $destination = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $destinationManager->id]);
        $asset = Asset::factory()->create(['location_id' => $source->id]);

        $this->actingAs($sourceManager)
            ->post(route('warehouse-transfers.store'), [
                'source_location_id' => $source->id,
                'destination_location_id' => $destination->id,
                'asset_ids' => [$asset->id],
            ])
            ->assertRedirect(route('warehouse-transfers.index'));

        $transfer = WarehouseTransfer::latest('id')->firstOrFail();
        $this->assertSame(WarehouseTransfer::STATUS_PENDING, $transfer->status);
        $this->assertSame($source->id, (int) $asset->fresh()->location_id);

        $this->actingAs($destinationManager)
            ->post(route('warehouse-transfers.approve', $transfer))
            ->assertRedirect(route('warehouse-transfers.index'));

        $this->assertSame($destination->id, (int) $asset->fresh()->location_id);
        $this->assertSame(WarehouseTransfer::STATUS_APPROVED, $transfer->fresh()->status);
    }

    public function test_non_manager_cannot_submit_a_transfer_from_another_warehouse(): void
    {
        $manager = User::factory()->create();
        $otherUser = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $destination = Location::factory()->create(['is_warehouse' => true, 'manager_id' => User::factory()->create()->id]);
        $asset = Asset::factory()->create(['location_id' => $source->id]);

        $this->actingAs($otherUser)
            ->post(route('warehouse-transfers.store'), [
                'source_location_id' => $source->id,
                'destination_location_id' => $destination->id,
                'asset_ids' => [$asset->id],
            ])
            ->assertForbidden();

        $this->assertSame($source->id, (int) $asset->fresh()->location_id);
    }
}
