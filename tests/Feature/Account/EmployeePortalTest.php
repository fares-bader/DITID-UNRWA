<?php

namespace Tests\Feature\Account;

use App\Models\Asset;
use App\Models\Category;
use App\Models\CheckoutAcceptance;
use App\Models\Location;
use App\Models\UnrwaAssetRequest;
use App\Models\User;
use App\Models\WarehouseStocktake;
use App\Models\WarehouseTransfer;
use App\Notifications\AccountUpdate;
use App\Notifications\WarehouseTransferRequested;
use Tests\TestCase;

class EmployeePortalTest extends TestCase
{
    public function test_both_pages_require_login(): void
    {
        foreach (['account.portal', 'account.notifications', 'account.accept'] as $route) {
            $this->get(route($route))->assertRedirect();
        }
    }

    public function test_employee_pages_only_show_own_items_and_active_tasks(): void
    {
        [$user, $other] = User::factory()->count(2)->create();
        $acceptance = CheckoutAcceptance::factory()->pending()->create(['assigned_to_id' => $user->id]);
        $foreign = CheckoutAcceptance::factory()->pending()->create(['assigned_to_id' => $other->id]);
        Asset::factory()->assignedToUser($user)->create(['asset_tag' => 'MINE-562', 'expected_checkin' => now()->subDay()]);
        Asset::factory()->assignedToUser($other)->create(['asset_tag' => 'OTHER-562', 'expected_checkin' => now()->subDay()]);
        $this->actingAs($user);
        foreach (['account.portal', 'account.notifications'] as $route) {
            $this->get(route($route, ['user_id' => $other->id]))->assertOk()->assertSee('MINE-562')->assertDontSee('OTHER-562')
                ->assertSee(route('account.accept.item', $acceptance))->assertDontSee(route('account.accept.item', $foreign))
                ->assertDontSee(route('unrwa.requests.create'));
        }
        $this->get(route('account.accept'))->assertOk()->assertSee(route('account.accept.item', $acceptance))->assertDontSee(route('account.accept.item', $foreign));
        $this->get(route('account.portal'))->assertSee(route('profile.print'))->assertSee(route('view-assets', ['type' => 'assets']));
        $acceptance->accepted_at = now();
        $acceptance->save();
        $this->get(route('account.notifications'))->assertDontSee(route('account.accept.item', $acceptance));
        $this->get(route('account.accept'))->assertOk()->assertSee(trans('portal.no_acceptance'));
    }

    public function test_reading_notifications_is_personal_and_does_not_resolve_pending_tasks(): void
    {
        [$manager, $other] = User::factory()->count(2)->create();
        $source = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $other->id]);
        $destination = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $transfer = WarehouseTransfer::create(['source_location_id' => $source->id, 'destination_location_id' => $destination->id,
            'requested_by' => $other->id, 'status' => 'pending']);
        $stocktake = WarehouseStocktake::factory()->create(['location_id' => $destination->id, 'status' => 'submitted']);
        $manager->notify(new WarehouseTransferRequested($transfer));
        $other->notify(new AccountUpdate('equipment', 89, 'fulfilled'));
        $notice = $manager->unreadNotifications()->firstOrFail();
        $this->actingAs($manager)->get(route('warehouse-transfers.index'))->assertOk();
        $this->assertTrue($notice->refresh()->unread());
        $this->get(route('account.notifications'))->assertOk()->assertSee(route('account.notifications.read', $notice))
            ->assertSee(route('warehouse-stocktakes.show', $stocktake))->assertSee(route('warehouse-transfers.show', $transfer));
        $this->post(route('account.notifications.read', $other->unreadNotifications()->first()))->assertNotFound();
        $this->post(route('account.notifications.read', $notice))->assertRedirect();
        $this->get(route('account.notifications'))->assertSee(trans('portal.caught_up'))->assertSee(route('warehouse-transfers.show', $transfer));
        $this->post(route('warehouse-transfers.reject', $transfer))->assertRedirect();
        $this->get(route('account.notifications'))->assertDontSee(route('warehouse-transfers.show', $transfer));
        $this->get(route('account.notifications', ['filter' => 'all']))->assertSee(route('warehouse-transfers.show', $transfer));
        $destination->manager_id = $other->id;
        $destination->save();
        $this->get(route('account.notifications', ['filter' => 'all']))->assertSee(trans('portal.unavailable'))
            ->assertDontSee(route('warehouse-transfers.show', $transfer))->assertDontSee(route('warehouse-stocktakes.show', $stocktake));
        $destination->manager_id = $manager->id;
        $destination->save();
        $this->assertSame(2, $other->unreadNotifications()->count());
        $this->actingAs($other)->get(route('account.notifications'))->assertDontSee(route('warehouse-stocktakes.show', $stocktake));
        $manager->notify(new AccountUpdate('equipment', 99, 'canceled'));
        $this->post(route('account.notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $other->unreadNotifications()->count());
        $this->assertSame(1, $manager->unreadNotifications()->count());
    }

    public function test_personal_request_progress_and_status_updates_are_visible_only_to_the_requester(): void
    {
        $user = User::factory()->create(['permissions' => '{"unrwa_requests.submit":"1"}']);
        $category = Category::factory()->create(['name' => 'Personal order category']);
        $order = UnrwaAssetRequest::create(['user_id' => $user->id, 'category_id' => $category->id, 'quantity' => 3, 'request_tier' => 'User', 'status' => 'Pending']);
        $order->fulfilledAssets()->attach(Asset::factory()->create()->id);
        $this->actingAs($user)->get(route('account.portal'))->assertOk()->assertSee($category->name)->assertSee(route('unrwa.requests.create'))
            ->assertSee(trans('portal.progress', ['delivered' => 1, 'total' => 3]));
        $this->actingAs(User::factory()->create())->get(route('account.portal', ['order' => $order->id]))->assertDontSee($category->name);
        $this->actingAs(User::factory()->superuser()->create())->get(route('account.notifications'))->assertOk()->assertSee(route('unrwa.requests.show', $order));
        $this->post(route('unrwa.requests.cancel', $order))->assertRedirect();
        $this->get(route('account.notifications'))->assertDontSee(route('unrwa.requests.show', $order));
        $this->actingAs($user)->get(route('account.notifications'))->assertOk()->assertSee(trans('general.unrwa_request_status_canceled'))
            ->assertSee(route('account.portal', ['order' => $order->id]));
    }
}
