<?php

namespace Tests\Feature\Account;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\License;
use App\Models\LicenseSeat;
use App\Models\User;
use Tests\TestCase;

class EmployeeInventoryTest extends TestCase
{
    public function test_inventory_requires_login(): void
    {
        $this->get(route('view-assets'))->assertRedirect();
        $this->get(route('profile.print'))->assertRedirect();
        $this->post(route('profile.print.selected'))->assertRedirect();
    }

    public function test_employee_can_view_and_print_only_current_personal_assignments(): void
    {
        [$user, $other] = User::factory()->count(2)->create();
        Asset::factory()->assignedToUser($user)->create(['asset_tag' => 'TAG-OWN', 'serial' => 'SerialOne']);
        Asset::factory()->assignedToUser($other)->create(['asset_tag' => 'TAG-OTHER']);
        Asset::factory()->assignedToUser($user)->create(['asset_tag' => 'TAG-GONE', 'deleted_at' => now()]);
        Accessory::factory()->checkedOutToUser($user)->create(['name' => 'MouseOne']);
        $user->consumables()->attach(Consumable::factory()->create(['name' => 'PaperOne']), ['created_by' => $user->id]);
        $license = License::factory()->create(['name' => 'LicenseOne', 'serial' => 'InternalKey']);
        LicenseSeat::factory()->for($license)->assignedToUser($user)->create();
        $this->actingAs($user);
        foreach (['view-assets', 'profile.print'] as $route) {
            $this->get(route($route, ['user_id' => $other->id]))->assertOk()->assertSee('TAG-OWN')->assertSee('SerialOne')
                ->assertSee('MouseOne')->assertSee('PaperOne')->assertSee('LicenseOne')->assertDontSee('InternalKey')
                ->assertDontSee('TAG-OTHER')->assertDontSee('TAG-GONE');
        }
        $this->get(route('profile.print', ['type' => 'accessories']))->assertOk()->assertSee('MouseOne')->assertDontSee('TAG-OWN')->assertDontSee('PaperOne');
    }

    public function test_selected_assignments_are_checked_again_and_partial_requests_never_print_all(): void
    {
        $user = User::factory()->create();
        $asset = Asset::factory()->assignedToUser($user)->create(['asset_tag' => 'ORIGINAL']);
        $foreign = Asset::factory()->assignedToUser()->create(['asset_tag' => 'FOREIGN']);
        $accessory = Accessory::factory()->checkedOutToUser($user)->create(['name' => 'MouseSelected']);
        Asset::factory()->assignedToUser($user)->create(['asset_tag' => 'EXCLUDED']);
        $this->actingAs($user);
        $url = route('profile.print.selected');
        $items = ['assets-'.$asset->id, 'accessories-'.$accessory->checkouts()->first()->id, 'assets-'.$foreign->id];
        $this->post($url, ['items' => array_slice($items, 0, 2), 'selection_count' => 2])->assertOk()->assertSee('ORIGINAL')
            ->assertSee('MouseSelected')->assertDontSee('EXCLUDED')->assertDontSee(trans('portal.stale'));
        $this->post($url, ['items' => $items, 'selection_count' => 3])->assertOk()->assertSee('ORIGINAL')->assertSee('MouseSelected')
            ->assertDontSee('FOREIGN')->assertDontSee('EXCLUDED')->assertSee(trans('portal.stale'));
        $this->post($url, ['items' => $items, 'selection_count' => 4])->assertSessionHasErrors('items');
        $this->post($url, [])->assertSessionHasErrors('items');
        $this->get(route('profile.print', ['type' => 'invalid']))->assertSessionHasErrors('type');
    }

    public function test_linked_items_follow_settings_and_permissions_and_are_grouped_by_device_once(): void
    {
        $user = User::factory()->viewComponents()->viewLicenses()->create();
        $asset = Asset::factory()->assignedToUser($user)->create(['asset_tag' => 'PARENT-TAG']);
        $component = Component::factory()->create(['name' => 'TestMemory']);
        $asset->components()->attach($component, ['assigned_qty' => 3, 'created_by' => $user->id, 'created_at' => now()]);
        $license = License::factory()->create(['name' => 'LinkedSoftware']);
        LicenseSeat::factory()->for($license)->assignedToAsset($asset)->assignedToUser($user)->create();
        Accessory::factory()->checkedOutToAsset($asset)->create(['name' => 'HiddenAccessory']);
        $this->settings->set(['show_assigned_assets' => 0]);
        $this->actingAs($user)->get(route('profile.print'))->assertOk()->assertDontSee('TestMemory')->assertDontSee('LinkedSoftware');
        $this->settings->set(['show_assigned_assets' => 1]);
        foreach (['view-assets', 'profile.print'] as $route) {
            $this->get(route($route))->assertOk()->assertSeeInOrder([trans('portal.linked'), 'PARENT-TAG', 'TestMemory', 'LinkedSoftware'])
                ->assertDontSee('HiddenAccessory')->assertViewHas('rows', fn ($rows) => $rows->count() === 3 && $rows->sum('quantity') === 5);
        }
        $this->get(route('profile.print', ['type' => 'components']))->assertOk()->assertSee('PARENT-TAG')->assertSee('TestMemory')
            ->assertDontSee('LinkedSoftware')->assertViewHas('rows', fn ($rows) => $rows->count() === 1);
    }

    public function test_manager_switching_to_a_report_does_not_change_personal_statement(): void
    {
        $this->settings->set(['manager_view_enabled' => 1]);
        $manager = User::factory()->create();
        $employee = User::factory()->create(['manager_id' => $manager->id]);
        Asset::factory()->assignedToUser($employee)->create(['asset_tag' => 'TEAM-TAG']);
        Asset::factory()->assignedToUser($manager)->create(['asset_tag' => 'SELF-TAG']);
        $this->actingAs($manager)->get(route('view-assets', ['user_id' => $employee->id]))->assertOk()
            ->assertSee('TEAM-TAG')->assertDontSee('SELF-TAG')->assertDontSee(trans('portal.print_all'));
        $this->get(route('profile.print', ['user_id' => $employee->id]))->assertOk()->assertSee('SELF-TAG')->assertDontSee('TEAM-TAG');
    }

    public function test_empty_statement_has_no_signature_or_print_button(): void
    {
        $this->actingAs(User::factory()->create())->get(route('profile.print'))->assertOk()->assertSee(trans('portal.inventory_empty'))
            ->assertDontSee('<footer>', false)->assertDontSee('id="print"', false);
    }
}
