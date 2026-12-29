<?php

namespace Tests\Feature;

use App\Models\Accessory;
use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\License;
use App\Models\LicenseSeat;
use App\Models\Location;
use App\Models\User;
use App\Models\WarehouseTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WarehouseTransferReservationsTest extends TestCase
{
    /** @return array{manager: User, recipient: User, source: Location, destination: Location, asset: Asset, accessory: Accessory, consumable: Consumable, component: Component, license: License, transfer: WarehouseTransfer} */
    private function pendingTransfer(): array
    {
        $manager = User::factory()->create();
        $recipient = User::factory()->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $destination = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $recipient->id]);
        $asset = Asset::factory()->create(['location_id' => $source->id]);
        $accessory = Accessory::factory()->create(['location_id' => $source->id, 'qty' => 10]);
        $consumable = Consumable::factory()->create(['location_id' => $source->id, 'qty' => 10]);
        $component = Component::factory()->create(['location_id' => $source->id, 'qty' => 10]);
        $license = License::factory()->create(['location_id' => $source->id, 'seats' => 2]);

        $this->actingAs($manager)->post(route('warehouse-transfers.store'), [
            'source_location_id' => $source->id, 'destination_location_id' => $destination->id,
            'asset_ids' => [$asset->id], 'accessory_quantities' => [$accessory->id => 3],
            'consumable_quantities' => [$consumable->id => 3], 'component_quantities' => [$component->id => 3],
            'license_quantities' => [$license->id => 1],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $transfer = WarehouseTransfer::latest('id')->firstOrFail();

        return compact('manager', 'recipient', 'source', 'destination', 'asset', 'accessory', 'consumable', 'component', 'license', 'transfer');
    }

    public function test_pending_reservations_reduce_available_stock_once_for_all_five_types(): void
    {
        $data = $this->pendingTransfer();
        $this->view('components.inventory-summary', ['item' => $data['accessory'], 'kind' => 'accessories'])
            ->assertSeeInOrder(['<strong>10</strong>', '<strong>0</strong>', '<strong>7</strong>', '<strong>3</strong>'], false);
        $this->assertFalse($data['asset']->fresh()->availableForCheckout());
        $this->assertSame(1, $data['license']->fresh()->numRemaining());
        foreach (['accessories' => 'accessory', 'consumables' => 'consumable', 'components' => 'component'] as $type => $key) {
            $this->assertSame(7, (int) $data[$key]->fresh()->numRemaining());
            $this->getJson(route('warehouse-transfers.inventory', ['source_location_id' => $data['source']->id, 'type' => $type]))
                ->assertOk()->assertJsonPath('results.0.available', 7);
        }
        $this->getJson(route('warehouse-transfers.inventory', ['source_location_id' => $data['source']->id, 'type' => 'assets']))
            ->assertOk()->assertJsonCount(0, 'results');
        $this->getJson(route('warehouse-transfers.inventory', ['source_location_id' => $data['source']->id, 'type' => 'licenses']))
            ->assertOk()->assertJsonPath('results.0.available', 1);
    }

    public function test_another_transfer_cannot_claim_reserved_asset_or_exceed_remaining_quantity(): void
    {
        $data = $this->pendingTransfer();
        $base = ['source_location_id' => $data['source']->id, 'destination_location_id' => $data['destination']->id];
        foreach (['asset_ids' => [$data['asset']->id], 'accessory_quantities' => [$data['accessory']->id => 8],
            'consumable_quantities' => [$data['consumable']->id => 8], 'component_quantities' => [$data['component']->id => 8],
            'license_quantities' => [$data['license']->id => 2]] as $field => $values) {
            $this->post(route('warehouse-transfers.store'), $base + [$field => $values])->assertSessionHasErrors($field);
        }
        $this->assertDatabaseCount('warehouse_transfers', 1);
        $this->post(route('warehouse-transfers.store'), $base + ['accessory_quantities' => [$data['accessory']->id => 7]])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(0, (int) $data['accessory']->fresh()->numRemaining());
        $this->post(route('warehouse-transfers.store'), $base + ['accessory_quantities' => [$data['accessory']->id => 1]])->assertSessionHasErrors('accessory_quantities');
        $this->assertDatabaseCount('warehouse_transfers', 2);
    }

    public function test_api_checkouts_cannot_consume_pending_transfer_reservations(): void
    {
        $data = $this->pendingTransfer();
        $admin = User::factory()->superuser()->create();
        $target = User::factory()->create();
        $assetTarget = Asset::factory()->create();
        $seat = $data['transfer']->items()->where('item_type', LicenseSeat::class)->firstOrFail();
        $this->actingAsForApi($admin);
        foreach ([
            ['api.asset.checkout', $data['asset']->id, ['checkout_to_type' => 'user', 'assigned_user' => $target->id]],
            ['api.accessories.checkout', $data['accessory']->id, ['checkout_to_type' => 'user', 'assigned_user' => $target->id, 'checkout_qty' => 8]],
            ['api.consumables.checkout', $data['consumable']->id, ['assigned_to' => $target->id, 'checkout_qty' => 8]],
            ['api.components.checkout', $data['component']->id, ['assigned_to' => $assetTarget->id, 'assigned_qty' => 8]],
            ['api.licenses.checkout', $data['license']->id, ['target_type' => 'user', 'assigned_to' => $target->id, 'seat_id' => $seat->item_id]],
        ] as [$route, $id, $payload]) {
            $this->postJson(route($route, $id), $payload)->assertOk()->assertStatusMessageIs('error');
        }
        $this->assertNull($data['asset']->fresh()->assigned_to);
        $this->assertNull(LicenseSeat::findOrFail($seat->item_id)->assigned_to);
        $this->assertFalse($data['asset']->fresh()->checkOut($target, $admin));
        foreach (['accessory', 'consumable', 'component'] as $key) {
            $this->assertSame(7, (int) $data[$key]->fresh()->numRemaining());
        }
    }

    public function test_license_automatic_checkout_chooses_an_unreserved_seat(): void
    {
        $data = $this->pendingTransfer();
        $reservedId = $data['transfer']->items()->where('item_type', LicenseSeat::class)->firstOrFail()->item_id;
        $this->assertNotSame($reservedId, $data['license']->freeSeat()->id);
        $this->actingAsForApi(User::factory()->superuser()->create())
            ->postJson(route('api.licenses.checkout', $data['license']), ['target_type' => 'user', 'assigned_to' => User::factory()->create()->id])
            ->assertOk()->assertStatusMessageIs('success');
        $this->assertNull(LicenseSeat::findOrFail($reservedId)->assigned_to);
        $this->assertSame(0, $data['license']->fresh()->numRemaining());
    }

    public function test_ui_checkouts_cannot_consume_reserved_stock(): void
    {
        $data = $this->pendingTransfer();
        $admin = User::factory()->superuser()->create();
        $target = User::factory()->create();
        $assetTarget = Asset::factory()->create();
        $this->actingAs($admin);
        $this->post(route('hardware.checkout.store', $data['asset']), ['checkout_to_type' => 'user', 'assigned_user' => $target->id, 'destination_location' => $data['source']->id])
            ->assertRedirect()->assertSessionHas('error');
        $this->post(route('accessories.checkout.store', $data['accessory']), ['checkout_to_type' => 'user', 'assigned_user' => $target->id, 'checkout_qty' => 8])
            ->assertRedirect()->assertSessionHasErrors('checkout_qty');
        $this->post(route('consumables.checkout.store', $data['consumable']), ['assigned_to' => $target->id, 'checkout_qty' => 8])
            ->assertRedirect()->assertSessionHas('error');
        $this->post(route('components.checkout.store', $data['component']), ['asset_id' => $assetTarget->id, 'assigned_qty' => 8])
            ->assertRedirect()->assertSessionHas('error');
        $seat = $data['transfer']->items()->where('item_type', LicenseSeat::class)->firstOrFail();
        $this->post(route('licenses.checkout', [$data['license'], $seat->item_id]), ['checkout_to_type' => 'user', 'assigned_to' => $target->id])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertNull($data['asset']->fresh()->assigned_to);
        $this->assertNull(LicenseSeat::findOrFail($seat->item_id)->assigned_to);
        foreach (['accessory', 'consumable', 'component'] as $key) {
            $this->assertSame(0, (int) $data[$key]->fresh()->numCheckedOut());
        }
    }

    public function test_seat_update_api_and_direct_model_assignment_cannot_bypass_reservations(): void
    {
        $data = $this->pendingTransfer();
        $seatId = $data['transfer']->items()->where('item_type', LicenseSeat::class)->firstOrFail()->item_id;
        $target = User::factory()->create();
        $this->actingAsForApi(User::factory()->superuser()->create())
            ->patchJson(route('api.licenses.seats.update', [$data['license']->id, $seatId]), ['assigned_to' => $target->id])
            ->assertOk()->assertStatusMessageIs('error');
        $seat = LicenseSeat::findOrFail($seatId);
        $seat->assigned_to = $target->id;
        try {
            $seat->save();
            $this->fail('Reserved seat was assigned outside the checkout controller.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('seat_id', $exception->errors());
        }
        $this->assertNull($seat->fresh()->assigned_to);
    }

    public function test_quantity_adjustment_cannot_remove_reserved_stock_and_uses_current_stock(): void
    {
        $data = $this->pendingTransfer();
        foreach (['accessory', 'consumable', 'component'] as $key) {
            $item = $data[$key]->fresh();
            try {
                $item->adjustQuantity(-8, 'Would remove reserved units');
                $this->fail('Reserved stock was removed.');
            } catch (\DomainException $exception) {
                $this->assertStringContainsString('reserved', $exception->getMessage());
            }
            $this->assertSame(10, (int) $item->fresh()->qty);
            $stale = $item->fresh();
            $item->adjustQuantity(-7, 'Remove free units');
            try {
                $stale->adjustQuantity(-1, 'Concurrent stale adjustment');
                $this->fail('A stale adjustment removed a reserved unit.');
            } catch (\DomainException $exception) {
                $this->assertSame(3, (int) $item->fresh()->qty);
            }
            $this->assertSame(0, (int) $item->fresh()->numRemaining());
        }
    }

    public function test_staff_requester_can_cancel_but_loses_access_when_warehouse_grant_is_revoked(): void
    {
        $data = $this->pendingTransfer();
        $staff = User::factory()->create(['permissions' => json_encode(['warehouse_transfers.create' => 1])]);
        $staff->inventoryDashboardWarehouseGrants()->sync([$data['source']->id]);
        $data['transfer']->update(['requested_by' => $staff->id]);
        $staff->inventoryDashboardWarehouseGrants()->sync([]);
        $this->actingAs($staff)->post(route('warehouse-transfers.cancel', $data['transfer']), ['cancellation_note' => 'No grant'])->assertForbidden();
        $staff->inventoryDashboardWarehouseGrants()->sync([$data['source']->id]);
        $this->post(route('warehouse-transfers.cancel', $data['transfer']), ['cancellation_note' => 'Authorized requester'])->assertRedirect();
        $this->assertSame($staff->id, $data['transfer']->fresh()->cancelled_by);
    }

    public function test_license_seat_is_rechecked_if_reserved_after_the_candidate_query(): void
    {
        $data = $this->pendingTransfer();
        $other = WarehouseTransfer::factory()->create(['source_location_id' => $data['source']->id, 'destination_location_id' => $data['destination']->id]);
        $claimed = false;
        Event::listen('eloquent.retrieved: '.LicenseSeat::class, function (LicenseSeat $seat) use ($other, &$claimed): void {
            if (! $claimed) {
                $claimed = true;
                $other->items()->create(['item_type' => LicenseSeat::class, 'item_id' => $seat->id, 'quantity' => 1]);
            }
        });
        $this->post(route('warehouse-transfers.store'), ['source_location_id' => $data['source']->id,
            'destination_location_id' => $data['destination']->id, 'license_quantities' => [$data['license']->id => 1]])
            ->assertSessionHasErrors('license_quantities');
        $this->assertTrue($claimed);
        $this->assertDatabaseCount('warehouse_transfers', 2);
    }

    public function test_locked_quantity_is_rechecked_when_another_reservation_appears_mid_request(): void
    {
        $data = $this->pendingTransfer();
        $other = WarehouseTransfer::factory()->create(['source_location_id' => $data['source']->id, 'destination_location_id' => $data['destination']->id]);
        $claimed = false;
        $accessoryId = $data['accessory']->id;
        Event::listen('eloquent.retrieved: '.Accessory::class, function (Accessory $item) use ($other, $accessoryId, &$claimed): void {
            if (! $claimed && $item->id === $accessoryId) {
                $claimed = true;
                $other->items()->create(['item_type' => Accessory::class, 'item_id' => $accessoryId, 'quantity' => 7]);
            }
        });
        $this->post(route('warehouse-transfers.store'), ['source_location_id' => $data['source']->id,
            'destination_location_id' => $data['destination']->id, 'accessory_quantities' => [$accessoryId => 1]])
            ->assertSessionHasErrors('accessory_quantities');
        $this->assertTrue($claimed);
        $this->assertDatabaseCount('warehouse_transfers', 2);
    }

    public function test_cancelling_requires_a_reason_releases_all_reservations_and_records_actor(): void
    {
        $data = $this->pendingTransfer();
        $transfer = $data['transfer'];
        $this->post(route('warehouse-transfers.cancel', $transfer))->assertSessionHasErrors('cancellation_note');
        $this->assertSame(WarehouseTransfer::STATUS_PENDING, $transfer->fresh()->status);
        $this->post(route('warehouse-transfers.cancel', $transfer), ['cancellation_note' => 'Duplicate request'])
            ->assertSessionHasNoErrors()->assertRedirect(route('warehouse-transfers.show', $transfer));
        $this->assertSame(WarehouseTransfer::STATUS_CANCELLED, $transfer->fresh()->status);
        $this->assertSame($data['manager']->id, $transfer->fresh()->cancelled_by);
        $this->assertNotNull($transfer->fresh()->cancelled_at);
        $this->assertTrue($data['asset']->fresh()->availableForCheckout());
        $this->assertSame($data['source']->id, (int) $data['asset']->fresh()->location_id);
        foreach (['accessory', 'consumable', 'component'] as $key) {
            $this->assertSame(10, (int) $data[$key]->fresh()->numRemaining());
        }
        $this->assertSame(2, $data['license']->fresh()->numRemaining());
        $this->get(route('warehouse-transfers.show', $transfer))->assertOk()->assertSee('Duplicate request')->assertSee(trans('general.warehouse_transfer_cancelled_by'));
        $log = Actionlog::where('item_type', Location::class)->where('item_id', $data['source']->id)->latest('id')->firstOrFail();
        $this->assertSame($data['manager']->id, (int) $log->created_by);
        $this->assertSame('cancelled', json_decode($log->log_meta, true)['status']['new']);
        $this->post(route('warehouse-transfers.cancel', $transfer), ['cancellation_note' => 'Again'])->assertUnprocessable();
        $this->actingAs($data['recipient'])->post(route('warehouse-transfers.approve', $transfer))->assertUnprocessable();
        $this->post(route('warehouse-transfers.reject', $transfer))->assertUnprocessable();
    }

    public function test_rejection_releases_reservations_without_moving_stock(): void
    {
        $data = $this->pendingTransfer();
        $this->actingAs($data['recipient'])->post(route('warehouse-transfers.reject', $data['transfer']))->assertRedirect();
        $this->assertTrue($data['asset']->fresh()->availableForCheckout());
        $this->assertSame($data['source']->id, (int) $data['asset']->fresh()->location_id);
        $this->assertSame(2, $data['license']->fresh()->numRemaining());
        foreach (['accessory', 'consumable', 'component'] as $key) {
            $this->assertSame(10, (int) $data[$key]->fresh()->numRemaining());
        }
    }

    public function test_approval_preserves_other_transfers_reservations_and_cannot_be_cancelled(): void
    {
        $data = $this->pendingTransfer();
        $this->post(route('warehouse-transfers.store'), ['source_location_id' => $data['source']->id,
            'destination_location_id' => $data['destination']->id, 'accessory_quantities' => [$data['accessory']->id => 7]])->assertRedirect();
        $this->actingAs($data['recipient'])->post(route('warehouse-transfers.approve', $data['transfer']))->assertRedirect();
        $this->assertSame(0, (int) $data['accessory']->fresh()->numRemaining());
        $this->assertSame(7, (int) $data['accessory']->fresh()->qty);
        foreach ([Accessory::class, Consumable::class, Component::class] as $type) {
            $this->assertSame(10, (int) $type::sum('qty'));
            $this->assertSame(3, (int) $type::where('location_id', $data['destination']->id)->sum('qty'));
        }
        $this->assertSame($data['destination']->id, (int) $data['asset']->fresh()->location_id);
        $this->actingAs($data['manager'])->post(route('warehouse-transfers.cancel', $data['transfer']), ['cancellation_note' => 'Too late'])->assertUnprocessable();
        $this->assertSame(WarehouseTransfer::STATUS_APPROVED, $data['transfer']->fresh()->status);
    }

    public function test_approval_rolls_back_every_item_if_any_stock_has_changed(): void
    {
        $data = $this->pendingTransfer();
        $seatId = $data['transfer']->items()->where('item_type', LicenseSeat::class)->firstOrFail()->item_id;
        DB::table('license_seats')->where('id', $seatId)->update(['assigned_to' => User::factory()->create()->id]);
        $this->actingAs($data['recipient'])->post(route('warehouse-transfers.approve', $data['transfer']))->assertUnprocessable();
        $this->assertSame(WarehouseTransfer::STATUS_PENDING, $data['transfer']->fresh()->status);
        $this->assertNull($data['transfer']->fresh()->approved_by);
        $this->assertSame($data['source']->id, (int) $data['asset']->fresh()->location_id);
        foreach ([Accessory::class, Consumable::class, Component::class] as $type) {
            $this->assertSame(0, $type::where('location_id', $data['destination']->id)->count());
            $this->assertSame(10, (int) $type::sum('qty'));
        }
    }

    public function test_only_the_source_manager_or_authorized_requester_can_cancel(): void
    {
        $data = $this->pendingTransfer();
        $staff = User::factory()->create(['permissions' => json_encode(['warehouse_transfers.create' => 1, 'warehouse_transfers.view' => 1])]);
        $staff->inventoryDashboardWarehouseGrants()->sync([$data['source']->id]);
        foreach ([$data['recipient'], $staff, User::factory()->create()] as $user) {
            $this->actingAs($user)->post(route('warehouse-transfers.cancel', $data['transfer']), ['cancellation_note' => 'Unauthorized'])->assertForbidden();
        }
        $this->actingAs($staff)->get(route('warehouse-transfers.show', $data['transfer']))->assertOk()->assertDontSee('id="cancellation_note"', false);
        $this->actingAs(User::factory()->superuser()->create())
            ->post(route('warehouse-transfers.cancel', $data['transfer']), ['cancellation_note' => 'Administrator cancellation'])->assertRedirect();
    }
}
