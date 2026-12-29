<?php

namespace Tests\Feature\Inventory;

use App\Models\Accessory;
use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\CmdbObject;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\License;
use App\Models\Location;
use App\Models\User;
use Tests\TestCase;

class InventoryDashboardWarehouseAccessTest extends TestCase
{
    public function test_manager_sees_only_own_warehouse_in_cards_groups_details_and_filters(): void
    {
        $manager = User::factory()->create(['permissions' => json_encode(['inventory_dashboard.view' => 1])]);
        $warehouse = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $shelf = Location::factory()->create(['parent_id' => $warehouse->id]);
        $otherWarehouse = Location::factory()->create(['is_warehouse' => true, 'name' => 'Private other warehouse']);
        $ownModel = AssetModel::factory()->create(['name' => 'Visible inventory model']);
        $hiddenModel = AssetModel::factory()->create(['name' => 'Private inventory model']);
        $asset = Asset::factory()->create(['model_id' => $ownModel->id, 'location_id' => $shelf->id]);
        $hiddenAsset = Asset::factory()->create(['model_id' => $hiddenModel->id, 'location_id' => $otherWarehouse->id]);
        Accessory::factory()->create(['location_id' => $warehouse->id, 'qty' => 3]);
        Accessory::factory()->create(['location_id' => $otherWarehouse->id, 'qty' => 20]);
        Consumable::factory()->create(['location_id' => $shelf->id, 'qty' => 4]);
        Component::factory()->create(['location_id' => $warehouse->id, 'qty' => 5]);

        $this->actingAs($manager)->get(route('inventory.dashboard', ['type' => 'assets', 'group' => $ownModel->id]))
            ->assertOk()->assertViewHas('selectedWarehouse', $warehouse->id)
            ->assertSee('aria-label="'.trans('general.inventory_clear_filters').'"', false)
            ->assertDontSee('href="'.route('hardware.create').'"', false)
            ->assertViewHas('summary', fn ($summary) => $summary['assets']['total'] === 1 && $summary['accessories']['total'] === 3 && $summary['consumables']['total'] === 4 && $summary['components']['total'] === 5)
            ->assertViewHas('groups', fn ($groups) => $groups->total() === 1 && (int) $groups->first()->total_count === 1)
            ->assertViewHas('items', fn ($items) => $items->total() === 1 && $items->first()['name'] === $asset->asset_tag && $items->first()['url'] === null)
            ->assertViewHas('filterOptions', fn ($options) => $options['models']->pluck('id')->all() === [$ownModel->id])
            ->assertDontSee($otherWarehouse->name)->assertDontSee($hiddenModel->name)->assertDontSee($hiddenAsset->asset_tag);

        $this->get(route('inventory.dashboard', ['warehouse' => $otherWarehouse->id]))->assertForbidden();
        $this->get(route('inventory.dashboard', ['type' => 'assets', 'group' => $hiddenModel->id]))
            ->assertOk()->assertViewHas('items', fn ($items) => $items->total() === 0);
    }

    public function test_admin_can_switch_between_system_inventory_and_a_warehouse(): void
    {
        $admin = User::factory()->superuser()->create();
        $warehouse = Location::factory()->create(['is_warehouse' => true]);
        Asset::factory()->create(['location_id' => $warehouse->id]);
        Asset::factory()->create(['location_id' => Location::factory()->create()->id]);

        $this->actingAs($admin)->get(route('inventory.dashboard'))
            ->assertOk()->assertViewHas('summary', fn ($summary) => $summary['assets']['total'] === 2)
            ->assertSee(trans('general.inventory_all_system'));
        $this->get(route('inventory.dashboard', ['warehouse' => $warehouse->id]))
            ->assertOk()->assertViewHas('summary', fn ($summary) => $summary['assets']['total'] === 1)
            ->assertSee('warehouse='.$warehouse->id);
        $this->get(route('inventory.dashboard', ['warehouse' => ['invalid']]))->assertUnprocessable();
    }

    public function test_inventory_group_actions_use_the_selected_resource_and_keep_the_warehouse_when_clearing_filters(): void
    {
        $this->actingAs(User::factory()->superuser()->create());
        $warehouse = Location::factory()->create(['is_warehouse' => true]);
        foreach (['assets', 'cmdb', 'licenses', 'accessories', 'consumables', 'components'] as $type) {
            $scope = ['type' => $type, 'group_by' => 'category', 'warehouse' => $warehouse->id];
            $label = $type === 'assets'
                ? trans('admin/hardware/form.create')
                : trans('general.inventory_quick_access').' · '.trans('general.inventory_type_'.$type);
            $this->get(route('inventory.dashboard', $scope + ['group' => 1]))->assertOk()
                ->assertSee('aria-label="'.$label.'"', false)
                ->assertSee(route('inventory.dashboard', $scope));
        }
    }

    public function test_individual_grants_allow_several_warehouses_without_resource_permissions(): void
    {
        $user = User::factory()->create(['permissions' => json_encode(['inventory_dashboard.view' => 1])]);
        $first = Location::factory()->create(['is_warehouse' => true]);
        $second = Location::factory()->create(['is_warehouse' => true]);
        $other = Location::factory()->create(['is_warehouse' => true]);
        $user->inventoryDashboardWarehouseGrants()->sync([$first->id, $second->id]);
        foreach ([$first, $second, $other] as $warehouse) {
            Asset::factory()->create(['location_id' => $warehouse->id]);
        }

        $this->actingAs($user)->get(route('inventory.dashboard'))
            ->assertOk()->assertViewHas('summary', fn ($summary) => $summary['assets']['total'] === 2)
            ->assertViewHas('warehouses', fn ($warehouses) => $warehouses->pluck('id')->sort()->values()->all() === [$first->id, $second->id])
            ->assertSee(trans('general.inventory_all_allowed_warehouses'));
        $this->get(route('inventory.dashboard', ['warehouse' => $second->id]))
            ->assertOk()->assertViewHas('summary', fn ($summary) => $summary['assets']['total'] === 1);
        $this->get(route('inventory.dashboard', ['warehouse' => $other->id]))->assertForbidden();
        $this->assertFalse($user->can('index', Asset::class));
        $this->assertFalse($user->can('warehouse_transfers.create'));

        $user->inventoryDashboardWarehouseGrants()->sync([]);
        $this->get(route('inventory.dashboard'))->assertForbidden();
    }

    public function test_global_dashboard_permission_without_warehouse_access_does_not_expose_inventory(): void
    {
        $user = User::factory()->create(['permissions' => json_encode(['inventory_dashboard.view' => 1, 'assets.view' => 1])]);
        $this->actingAs($user)->get(route('inventory.dashboard'))->assertForbidden();
        $this->get(route('inventory.dashboard', ['warehouse' => Location::factory()->create(['is_warehouse' => true])->id]))->assertForbidden();
    }

    public function test_warehouse_grant_alone_does_not_bypass_the_dashboard_permission(): void
    {
        $user = User::factory()->create();
        $warehouse = Location::factory()->create(['is_warehouse' => true]);
        $user->inventoryDashboardWarehouseGrants()->sync([$warehouse->id]);

        $this->actingAs($user)->get(route('inventory.dashboard'))->assertForbidden();
    }

    public function test_manager_grants_extend_but_do_not_replace_managed_warehouses(): void
    {
        $manager = User::factory()->create(['permissions' => json_encode(['inventory_dashboard.view' => 1])]);
        $managed = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $granted = Location::factory()->create(['is_warehouse' => true]);
        $manager->inventoryDashboardWarehouseGrants()->sync([$granted->id]);
        $this->actingAs($manager)->get(route('inventory.dashboard'))->assertOk()
            ->assertViewHas('warehouses', fn ($warehouses) => $warehouses->pluck('id')->sort()->values()->all() === [$managed->id, $granted->id]);
    }

    public function test_nested_warehouses_require_their_own_access_grant(): void
    {
        $manager = User::factory()->create(['permissions' => json_encode(['inventory_dashboard.view' => 1])]);
        $parent = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $nested = Location::factory()->create(['parent_id' => $parent->id, 'is_warehouse' => true]);
        Asset::factory()->create(['location_id' => $parent->id]);
        Asset::factory()->create(['location_id' => $nested->id]);
        $this->actingAs($manager)->get(route('inventory.dashboard'))->assertOk()
            ->assertViewHas('summary', fn ($summary) => $summary['assets']['total'] === 1);
    }

    public function test_deleted_or_unmarked_granted_warehouse_no_longer_allows_access(): void
    {
        $user = User::factory()->create(['permissions' => json_encode(['inventory_dashboard.view' => 1])]);
        $warehouse = Location::factory()->create(['is_warehouse' => true]);
        $user->inventoryDashboardWarehouseGrants()->sync([$warehouse->id]);
        $warehouse->update(['is_warehouse' => false]);
        $this->actingAs($user)->get(route('inventory.dashboard'))->assertForbidden();
        $warehouse->update(['is_warehouse' => true]);
        $warehouse->delete();
        $this->get(route('inventory.dashboard'))->assertForbidden();
    }

    public function test_license_cards_and_details_count_only_seats_inside_authorized_warehouses(): void
    {
        $manager = User::factory()->create(['permissions' => json_encode(['inventory_dashboard.view' => 1])]);
        $source = Location::factory()->create(['is_warehouse' => true]);
        $destination = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $license = License::factory()->create(['location_id' => $source->id, 'seats' => 5]);
        $license->licenseseats()->orderBy('id')->limit(2)->update(['location_id' => $destination->id]);

        $this->actingAs($manager)->get(route('inventory.dashboard', ['type' => 'licenses', 'group' => $license->id]))
            ->assertOk()->assertViewHas('summary', fn ($summary) => $summary['licenses']['total'] === 2 && $summary['licenses']['remaining'] === 2)
            ->assertViewHas('groups', fn ($groups) => (int) $groups->first()->total_count === 2)
            ->assertViewHas('items', fn ($items) => $items->total() === 1 && $items->first()['total'] === 2);
    }

    public function test_cmdb_inventory_is_scoped_to_its_location(): void
    {
        $manager = User::factory()->create(['permissions' => json_encode(['inventory_dashboard.view' => 1, 'cmdb.view' => 1, 'cmdb.locations.all' => 1])]);
        $warehouse = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $visible = CmdbObject::factory()->create(['location_id' => $warehouse->id]);
        $hidden = CmdbObject::factory()->create(['location_id' => Location::factory()->create()->id]);
        $this->actingAs($manager)->get(route('inventory.dashboard', ['type' => 'cmdb', 'group' => $visible->type_id]))
            ->assertOk()->assertViewHas('summary', fn ($summary) => $summary['cmdb']['total'] === 1)
            ->assertSee($visible->name)->assertDontSee($hidden->name);
    }

    public function test_admin_can_grant_update_preserve_and_revoke_individual_access_from_user_form(): void
    {
        $admin = User::factory()->superuser()->create();
        $target = User::factory()->create();
        $first = Location::factory()->create(['is_warehouse' => true]);
        $second = Location::factory()->create(['is_warehouse' => true]);
        $payload = ['first_name' => $target->first_name, 'username' => $target->username, 'inventory_warehouse_access_present' => 1, 'inventory_warehouse_ids' => [$first->id, $second->id]];
        $this->actingAs($admin)->put(route('users.update', $target), $payload)->assertSessionHasNoErrors();
        $this->assertSame([$first->id, $second->id], $target->inventoryDashboardWarehouseGrants()->pluck('locations.id')->sort()->values()->all());
        $this->get(route('users.edit', $target))->assertOk()->assertSee('inventory_warehouse_ids[]', false);
        $this->put(route('users.update', $target), ['first_name' => $target->first_name, 'username' => $target->username])->assertSessionHasNoErrors();
        $this->assertSame(2, $target->inventoryDashboardWarehouseGrants()->count());
        $this->put(route('users.update', $target), array_merge($payload, ['inventory_warehouse_ids' => [$second->id]]))->assertSessionHasNoErrors();
        $this->assertSame([$second->id], $target->inventoryDashboardWarehouseGrants()->pluck('locations.id')->all());
        unset($payload['inventory_warehouse_ids']);
        $this->put(route('users.update', $target), $payload)->assertSessionHasNoErrors();
        $this->assertSame(0, $target->inventoryDashboardWarehouseGrants()->count());
    }

    public function test_user_editor_cannot_grant_or_revoke_inventory_access(): void
    {
        $editor = User::factory()->editUsers()->create();
        $target = User::factory()->create();
        $warehouse = Location::factory()->create(['is_warehouse' => true]);
        $target->inventoryDashboardWarehouseGrants()->sync([$warehouse->id]);
        $this->actingAs($editor)->get(route('users.edit', $target))->assertOk()->assertDontSee('inventory_warehouse_ids[]', false);
        $this->put(route('users.update', $target), ['first_name' => $target->first_name, 'username' => $target->username, 'inventory_warehouse_access_present' => 1])
            ->assertForbidden();
        $this->assertSame([$warehouse->id], $target->inventoryDashboardWarehouseGrants()->pluck('locations.id')->all());
        $this->put(route('users.update', $editor), ['first_name' => $editor->first_name, 'username' => $editor->username, 'inventory_warehouse_ids' => [$warehouse->id]])
            ->assertForbidden();
        $this->assertSame(0, $editor->inventoryDashboardWarehouseGrants()->count());
    }

    public function test_individual_access_rejects_nonwarehouse_and_deleted_location_ids(): void
    {
        $target = User::factory()->create();
        $office = Location::factory()->create(['is_warehouse' => false]);
        $deleted = Location::factory()->create(['is_warehouse' => true]);
        $deleted->delete();
        foreach ([$office->id, $deleted->id] as $id) {
            $this->actingAs(User::factory()->superuser()->create())->put(route('users.update', $target), [
                'first_name' => $target->first_name, 'username' => $target->username, 'inventory_warehouse_access_present' => 1, 'inventory_warehouse_ids' => [$id],
            ])->assertSessionHasErrors('inventory_warehouse_ids.0');
        }
        $this->assertSame(0, $target->inventoryDashboardWarehouseGrants()->count());
    }

    public function test_admin_cannot_change_a_superusers_warehouse_grants(): void
    {
        $admin = User::factory()->admin()->create();
        $superuser = User::factory()->superuser()->create();
        $warehouse = Location::factory()->create(['is_warehouse' => true]);

        $this->actingAs($admin)->put(route('users.update', $superuser), [
            'first_name' => $superuser->first_name, 'username' => $superuser->username,
            'inventory_warehouse_ids' => [$warehouse->id],
        ])->assertForbidden();
        $this->assertSame(0, $superuser->inventoryDashboardWarehouseGrants()->count());
    }

    public function test_admin_can_assign_individual_warehouse_access_when_creating_a_user(): void
    {
        $warehouse = Location::factory()->create(['is_warehouse' => true]);
        $this->actingAs(User::factory()->superuser()->create())->post(route('users.store'), [
            'first_name' => 'Warehouse viewer', 'username' => 'warehouse-viewer', 'activated' => 0,
            'inventory_warehouse_access_present' => 1, 'inventory_warehouse_ids' => [$warehouse->id],
        ])->assertSessionHasNoErrors();
        $created = User::where('username', 'warehouse-viewer')->firstOrFail();
        $this->assertSame([$warehouse->id], $created->inventoryDashboardWarehouseGrants()->pluck('locations.id')->all());
    }

    public function test_changed_templates_compile_to_valid_php(): void
    {
        foreach (['inventory/dashboard', 'users/edit'] as $view) {
            $compiled = app('blade.compiler')->compileString(file_get_contents(resource_path('views/'.$view.'.blade.php')));
            $this->assertIsArray(token_get_all($compiled, TOKEN_PARSE));
        }
    }

    public function test_warehouse_grants_are_logged_with_actor_and_old_and_new_ids(): void
    {
        $admin = User::factory()->superuser()->create();
        $target = User::factory()->create();
        $warehouse = Location::factory()->create(['is_warehouse' => true]);
        $this->actingAs($admin);
        $target->syncInventoryWarehousesWithLogging([$warehouse->id]);
        $target->syncInventoryWarehousesWithLogging([]);
        $logs = Actionlog::where('item_type', User::class)->where('item_id', $target->id)
            ->where('log_meta', 'like', '%inventory_warehouse_ids%')->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertSame($admin->id, (int) $logs->last()->created_by);
        $this->assertSame(['old' => [$warehouse->id], 'new' => []], json_decode($logs->last()->log_meta, true)['inventory_warehouse_ids']);
    }
}
