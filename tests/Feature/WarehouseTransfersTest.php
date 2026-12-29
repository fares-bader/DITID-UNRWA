<?php

namespace Tests\Feature;

use App\Models\Accessory;
use App\Models\AccessoryCheckout;
use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\License;
use App\Models\LicenseSeat;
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

    public function test_transfer_interface_has_arabic_and_english_translations(): void
    {
        foreach (['ar-SA', 'en-US'] as $locale) {
            $translations = require resource_path('lang/'.$locale.'/general.php');
            foreach (['create', 'index', 'show'] as $template) {
                preg_match_all("/trans\('general\.([a-z_]+)'\)/", file_get_contents(resource_path('views/warehouse-transfers/'.$template.'.blade.php')), $keys);
                foreach ($keys[1] as $key) {
                    $this->assertArrayHasKey($key, $translations, $locale.': '.$key);
                }
            }
        }
    }

    public function test_create_page_renders_a_picker_without_loading_inventory(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $destination = Location::factory()->create(['is_warehouse' => true]);
        $component = Component::factory()->create(['location_id' => $source->id, 'qty' => 10]);

        $this->actingAs($manager)
            ->get(route('warehouse-transfers.create'))
            ->assertOk()
            ->assertSee('transfer-item-modal')
            ->assertSee(trans('general.warehouse_transfer_add_item'))
            ->assertSee(trans('general.warehouse_transfer_no_category_items'))
            ->assertDontSee($component->name);

        $this->getJson(route('warehouse-transfers.inventory', ['source_location_id' => $source->id, 'type' => 'components']))
            ->assertOk()
            ->assertJsonPath('results.0.id', $component->id)
            ->assertJsonPath('results.0.available', 10);
    }

    public function test_create_page_requires_a_warehouse_manager_or_transfer_permission(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('warehouse-transfers.create'))
            ->assertForbidden();
    }

    public function test_inventory_only_lists_ready_to_deploy_unassigned_assets(): void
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
            ->getJson(route('warehouse-transfers.inventory', ['source_location_id' => $source->id, 'type' => 'assets']))
            ->assertOk()
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.id', $readyAsset->id)
            ->assertJsonPath('results.0.available', 1)
            ->assertJsonPath('results.0.asset_tag', $readyAsset->asset_tag)
            ->assertJsonPath('results.0.serial', $readyAsset->serial)
            ->assertJsonPath('results.0.model', $readyAsset->model->name);
    }

    public function test_inventory_shows_available_quantities_for_stock_categories(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $accessory = Accessory::factory()->create(['location_id' => $source->id, 'name' => 'Transfer Keyboard', 'qty' => 4]);
        $consumable = Consumable::factory()->create(['location_id' => $source->id, 'name' => 'Transfer Paper', 'qty' => 6]);
        $component = Component::factory()->create(['location_id' => $source->id, 'name' => 'Transfer RAM', 'qty' => 8]);

        foreach (['accessories' => $accessory, 'consumables' => $consumable, 'components' => $component] as $type => $item) {
            $this->actingAs($manager)
                ->getJson(route('warehouse-transfers.inventory', ['source_location_id' => $source->id, 'type' => $type]))
                ->assertOk()
                ->assertJsonCount(1, 'results')
                ->assertJsonPath('results.0.id', $item->id)
                ->assertJsonPath('results.0.available', (int) $item->qty);
        }
    }

    public function test_inventory_search_is_paginated_and_scoped_to_the_source(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        Accessory::factory()->count(51)->create(['location_id' => $source->id, 'name' => 'Paged stock', 'qty' => 4]);
        $child = Location::factory()->create(['parent_id' => $source->id]);
        $searchItem = Accessory::factory()->create(['location_id' => $child->id, 'name' => 'Searchable stock', 'qty' => 2]);
        Accessory::factory()->create(['name' => 'Searchable stock', 'location_id' => Location::factory()->create()->id, 'qty' => 9]);
        Accessory::factory()->create(['location_id' => $source->id, 'qty' => 0]);
        $params = ['source_location_id' => $source->id, 'type' => 'accessories', 'q' => 'Paged'];

        $this->actingAs($manager)->getJson(route('warehouse-transfers.inventory', $params))
            ->assertOk()->assertJsonCount(50, 'results')->assertJsonPath('pagination.more', true);
        $this->getJson(route('warehouse-transfers.inventory', $params + ['page' => 2]))
            ->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('pagination.more', false);
        $this->getJson(route('warehouse-transfers.inventory', array_merge($params, ['q' => 'Searchable'])))
            ->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('results.0.id', $searchItem->id);
    }

    public function test_inventory_requires_permission_to_the_selected_source_warehouse(): void
    {
        $manager = User::factory()->create();
        Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $otherWarehouse = Location::factory()->create(['is_warehouse' => true, 'manager_id' => User::factory()->create()->id]);
        $params = ['source_location_id' => $otherWarehouse->id, 'type' => 'assets'];

        $this->actingAs($manager)->getJson(route('warehouse-transfers.inventory', $params))->assertForbidden();
        $this->actingAs(User::factory()->create())->getJson(route('warehouse-transfers.inventory', $params))->assertForbidden();
        $this->actingAs($manager)->getJson(route('warehouse-transfers.inventory', array_merge($params, ['type' => 'users'])))
            ->assertOk()->assertStatusMessageIs('error')->assertJsonStructure(['messages' => ['type']]);
    }

    public function test_inventory_subtracts_checkouts_and_pending_reservations(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $accessory = Accessory::factory()->create(['location_id' => $source->id, 'qty' => 7]);
        AccessoryCheckout::factory()->create(['accessory_id' => $accessory->id]);
        $asset = Asset::factory()->create(['location_id' => $source->id]);
        $transfer = WarehouseTransfer::factory()->create(['source_location_id' => $source->id]);
        $transfer->items()->createMany([
            ['item_type' => Accessory::class, 'item_id' => $accessory->id, 'quantity' => 2],
            ['item_type' => Asset::class, 'item_id' => $asset->id, 'quantity' => 1],
        ]);

        $this->actingAs($manager)->getJson(route('warehouse-transfers.inventory', ['source_location_id' => $source->id, 'type' => 'accessories']))
            ->assertOk()->assertJsonPath('results.0.available', 4);
        $this->getJson(route('warehouse-transfers.inventory', ['source_location_id' => $source->id, 'type' => 'assets']))
            ->assertOk()->assertJsonCount(0, 'results');
    }

    public function test_inventory_only_counts_unassigned_unreserved_license_seats_in_the_warehouse(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $license = License::factory()->create(['location_id' => $source->id, 'seats' => 4]);
        $seats = $license->licenseseats()->orderBy('id')->get();
        $this->assertCount(4, $seats);
        foreach ($seats as $seat) {
            $seat->location_id = $source->id;
            $seat->save();
        }
        $seats[0]->update(['assigned_to' => User::factory()->create()->id]);
        $seats[1]->update(['asset_id' => Asset::factory()->create()->id]);
        $transfer = WarehouseTransfer::factory()->create(['source_location_id' => $source->id]);
        $transfer->items()->create(['item_type' => LicenseSeat::class, 'item_id' => $seats[2]->id, 'quantity' => 1]);

        $this->actingAs($manager)->getJson(route('warehouse-transfers.inventory', ['source_location_id' => $source->id, 'type' => 'licenses']))
            ->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('results.0.available', 1);
    }

    public function test_create_restores_only_selected_items_after_validation_failure(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $item = Accessory::factory()->create(['location_id' => $source->id, 'qty' => 5]);
        $unselected = Accessory::factory()->create(['location_id' => $source->id, 'qty' => 5]);

        $this->actingAs($manager)->withSession(['_old_input' => [
            'source_location_id' => $source->id, 'accessory_quantities' => [$item->id => 2],
        ]])->get(route('warehouse-transfers.create'))
            ->assertOk()->assertViewHas('selectedItems', fn ($items) => count($items) === 1 && $items[0]['id'] === $item->id && $items[0]['quantity'] === 2);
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

    public function test_store_rejects_a_quantity_above_available_stock(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $destination = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $accessory = Accessory::factory()->create(['location_id' => $source->id, 'qty' => 2]);

        $this->actingAs($manager)->from(route('warehouse-transfers.create'))->post(route('warehouse-transfers.store'), [
            'source_location_id' => $source->id,
            'destination_location_id' => $destination->id,
            'accessory_quantities' => [$accessory->id => 3],
        ])->assertRedirect(route('warehouse-transfers.create'))->assertSessionHasErrors('accessory_quantities');

        $this->assertDatabaseCount('warehouse_transfers', 0);
        $this->assertSame(2, (int) $accessory->fresh()->qty);
    }

    public function test_selected_license_seat_moves_after_auto_approval(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $destination = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $license = License::factory()->create(['location_id' => $source->id, 'seats' => 3]);

        $this->actingAs($manager)->post(route('warehouse-transfers.store'), [
            'source_location_id' => $source->id,
            'destination_location_id' => $destination->id,
            'license_quantities' => [$license->id => 2],
        ])->assertRedirect(route('warehouse-transfers.index'));

        $this->assertSame(2, $license->licenseseats()->where('location_id', $destination->id)->count());
        $this->assertSame(1, $license->licenseseats()->where('location_id', $source->id)->count());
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

        $indexResponse = $this->get(route('warehouse-transfers.index'))->assertOk();

        $this->assertMatchesRegularExpression(
            '/<span>\s*'.preg_quote(trans('general.warehouse_transfers'), '/').'/',
            $indexResponse->getContent()
        );

        $indexResponse
            ->assertSee('aria-label="'.trans('general.warehouse_transfer_details').' #'.$transfer->id.'"', false)
            ->assertSee('href="'.route('warehouse-transfers.show', $transfer).'"', false)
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

    public function test_view_permission_only_exposes_transfers_related_to_the_user(): void
    {
        $viewer = User::factory()->create([
            'permissions' => json_encode(['warehouse_transfers.view' => 1]),
        ]);
        $allowed = Location::factory()->create(['is_warehouse' => true]);
        $viewer->inventoryDashboardWarehouseGrants()->sync([$allowed->id]);
        $sourceManager = User::factory()->create();
        $destinationManager = User::factory()->create();
        $source = Location::factory()->create([
            'name' => 'Restricted source warehouse',
            'is_warehouse' => true,
            'manager_id' => $sourceManager->id,
        ]);
        $destination = Location::factory()->create([
            'name' => 'Restricted destination warehouse',
            'is_warehouse' => true,
            'manager_id' => $destinationManager->id,
        ]);
        $restricted = WarehouseTransfer::factory()->create([
            'source_location_id' => $source->id,
            'destination_location_id' => $destination->id,
            'requested_by' => $sourceManager->id,
        ]);

        $this->actingAs($viewer)
            ->get(route('warehouse-transfers.index'))
            ->assertOk()
            ->assertDontSee($source->name)
            ->assertDontSee($destination->name);

        $this->get(route('warehouse-transfers.show', $restricted))->assertForbidden();
    }

    public function test_view_all_permission_exposes_all_transfers(): void
    {
        $viewer = User::factory()->create([
            'permissions' => json_encode([
                'warehouse_transfers.view' => 1,
                'warehouse_transfers.view_all' => 1,
            ]),
        ]);
        $source = Location::factory()->create([
            'name' => 'Auditor source warehouse',
            'is_warehouse' => true,
            'manager_id' => User::factory()->create()->id,
        ]);
        $destination = Location::factory()->create([
            'name' => 'Auditor destination warehouse',
            'is_warehouse' => true,
            'manager_id' => User::factory()->create()->id,
        ]);
        WarehouseTransfer::factory()->create([
            'source_location_id' => $source->id,
            'destination_location_id' => $destination->id,
        ]);

        $this->actingAs($viewer)
            ->get(route('warehouse-transfers.index'))
            ->assertOk()
            ->assertSee($source->name)
            ->assertSee($destination->name);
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

    public function test_staff_actions_require_both_permission_and_an_individual_warehouse_grant(): void
    {
        $staff = User::factory()->create(['permissions' => json_encode([
            'warehouse_transfers.view' => 1, 'warehouse_transfers.create' => 1,
            'warehouse_transfers.approve' => 1,
        ])]);
        $source = Location::factory()->create(['is_warehouse' => true]);
        $destination = Location::factory()->create(['is_warehouse' => true]);
        $unrelated = Location::factory()->create(['is_warehouse' => true]);
        $staff->inventoryDashboardWarehouseGrants()->sync([$source->id, $destination->id]);
        $asset = Asset::factory()->create(['location_id' => $source->id]);

        $this->actingAs($staff)->getJson(route('warehouse-transfers.inventory', [
            'source_location_id' => $unrelated->id, 'type' => 'assets',
        ]))->assertForbidden();
        $this->post(route('warehouse-transfers.store'), [
            'source_location_id' => $source->id, 'destination_location_id' => $destination->id,
            'asset_ids' => [$asset->id],
        ])->assertRedirect(route('warehouse-transfers.index'));
        $transfer = WarehouseTransfer::latest('id')->firstOrFail();
        $this->assertSame(WarehouseTransfer::STATUS_PENDING, $transfer->status);
        $this->post(route('warehouse-transfers.reject', $transfer))->assertForbidden();
        $this->post(route('warehouse-transfers.approve', $transfer))->assertRedirect();
        $this->assertSame($destination->id, (int) $asset->fresh()->location_id);
        $this->post(route('warehouse-transfers.approve', $transfer))->assertUnprocessable();
        $logs = Actionlog::where('item_type', Location::class)->where('item_id', $source->id)
            ->where('log_meta', 'like', '%warehouse_transfer_id%')->get();
        $this->assertCount(2, $logs);
        $this->assertSame($staff->id, (int) $logs->last()->created_by);
        $this->assertSame('approved', json_decode($logs->last()->log_meta, true)['status']['new']);
    }

    public function test_parent_manager_cannot_view_or_transfer_inventory_of_a_nested_warehouse(): void
    {
        $manager = User::factory()->create();
        $parent = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $nested = Location::factory()->create(['is_warehouse' => true, 'parent_id' => $parent->id]);
        $shelf = Location::factory()->create(['parent_id' => $nested->id]);
        $destination = Location::factory()->create(['is_warehouse' => true]);
        $asset = Asset::factory()->create(['location_id' => $shelf->id]);

        $this->actingAs($manager)->getJson(route('warehouse-transfers.inventory', [
            'source_location_id' => $parent->id, 'type' => 'assets',
        ]))->assertOk()->assertJsonCount(0, 'results');
        $this->from(route('warehouse-transfers.create'))->post(route('warehouse-transfers.store'), [
            'source_location_id' => $parent->id, 'destination_location_id' => $destination->id,
            'asset_ids' => [$asset->id],
        ])->assertSessionHasErrors('asset_ids');
        $this->assertDatabaseCount('warehouse_transfers', 0);
    }

    public function test_source_manager_and_global_viewer_cannot_review_another_managers_transfer(): void
    {
        $manager = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $destination = Location::factory()->create(['is_warehouse' => true, 'manager_id' => User::factory()->create()->id]);
        $transfer = WarehouseTransfer::factory()->create(['source_location_id' => $source->id, 'destination_location_id' => $destination->id]);
        $viewer = User::factory()->create(['permissions' => json_encode(['warehouse_transfers.view_all' => 1])]);
        foreach ([$manager, $viewer] as $user) {
            $this->actingAs($user)->post(route('warehouse-transfers.approve', $transfer))->assertForbidden();
            $this->post(route('warehouse-transfers.reject', $transfer))->assertForbidden();
        }
        $this->assertSame(WarehouseTransfer::STATUS_PENDING, $transfer->fresh()->status);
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
