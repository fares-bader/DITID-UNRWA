<?php

namespace Tests\Feature\Checkouts\Ui;

use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\Location;
use App\Models\User;
use Tests\TestCase;

class AssetCheckoutAgencyRepresentativeTest extends TestCase
{
    public function test_checkout_stores_a_manually_entered_agency_representative_on_the_load_note(): void
    {
        $representative = User::factory()->create();
        $asset = Asset::factory()->create();

        $this->actingAs(User::factory()->checkoutAssets()->create())
            ->post(route('hardware.checkout.store', $asset), [
                'checkout_to_type' => 'user',
                'assigned_user' => User::factory()->create()->id,
                'destination_location' => Location::factory()->create()->id,
                'agency_representative_user_id' => $representative->id,
                'agency_representative_name' => '',
                'redirect_option' => 'index',
            ])
            ->assertSessionMissing('error');

        $log = Actionlog::where('item_id', $asset->id)->where('item_type', Asset::class)->where('action_type', 'checkout')->latest('id')->firstOrFail();
        $this->assertSame((int) $representative->id, (int) $log->agency_representative_user_id);
        $this->assertSame($representative->display_name, $log->agency_representative_name);
    }

    public function test_checkout_accepts_a_manually_typed_agency_representative_name(): void
    {
        $asset = Asset::factory()->create();

        $this->actingAs(User::factory()->checkoutAssets()->create())
            ->post(route('hardware.checkout.store', $asset), [
                'checkout_to_type' => 'user',
                'assigned_user' => User::factory()->create()->id,
                'destination_location' => Location::factory()->create()->id,
                'agency_representative_name' => 'Manual Dispatch Officer',
                'redirect_option' => 'index',
            ])
            ->assertSessionMissing('error');

        $this->assertDatabaseHas('action_logs', [
            'item_id' => $asset->id,
            'item_type' => Asset::class,
            'action_type' => 'checkout',
            'agency_representative_name' => 'Manual Dispatch Officer',
        ]);
    }
}
