<?php

namespace Tests\Feature\Cmdb\Ui;

use App\Models\Asset;
use App\Models\CmdbObject;
use App\Models\CmdbObjectType;
use App\Models\Location;
use App\Models\User;
use Tests\TestCase;

class CmdbAccessTest extends TestCase
{
    private function viewer(string ...$permissions): User
    {
        return User::factory()->create(['permissions' => json_encode(array_fill_keys(['cmdb.view', ...$permissions], 1))]);
    }

    public function test_icon_actions_follow_cmdb_permissions_and_still_target_the_correct_record(): void
    {
        $item = CmdbObject::factory()->create();
        $type = $item->type;
        $this->actingAs($this->viewer('cmdb.locations.all', 'cmdb.reports'));
        $this->get(route('cmdb.objects.index'))->assertOk()
            ->assertSee('aria-label="'.trans('cmdb.clear').'"', false)
            ->assertSee('href="'.route('cmdb.objects.show', $item).'#history"', false)
            ->assertDontSee('href="'.route('cmdb.objects.edit', $item).'"', false)
            ->assertDontSee('data-target="#linkModal'.$item->id.'"', false);
        $this->get(route('cmdb.reports'))->assertOk()->assertDontSee(route('cmdb.reports.export'));

        $this->actingAs(User::factory()->superuser()->create(['locale' => 'ar-SA']));
        $this->get(route('cmdb.objects.index'))->assertOk()
            ->assertSee('aria-label="'.trans('cmdb.edit').' #'.$item->id.'"', false)
            ->assertSee('data-target="#linkModal'.$item->id.'"', false);
        $this->get(route('cmdb.types.index'))->assertOk()
            ->assertSee('aria-label="'.trans('cmdb.type_create').'"', false);
        $this->get(route('cmdb.types.show', $type))->assertOk()
            ->assertSee('aria-label="'.trans('cmdb.type_edit').'"', false)
            ->assertSee('href="'.route('cmdb.types.edit', $type).'"', false);
        $this->get(route('cmdb.reports', ['type_id' => $type->id]))->assertOk()
            ->assertSee('aria-label="'.trans('general.cmdb_report_download').'"', false)
            ->assertSee(route('cmdb.reports.export', ['type_id' => $type->id]));
    }

    public function test_no_grant_hides_items_until_admin_grants_a_location(): void
    {
        $site = Location::factory()->create();
        $item = CmdbObject::factory()->create(['location_id' => $site->id]);
        $viewer = $this->viewer();
        $this->actingAs($viewer)->get(route('cmdb.objects.index'))->assertOk()->assertDontSee($item->name);
        $this->get(route('cmdb.objects.show', $item))->assertNotFound();
        $payload = ['username' => $viewer->username, 'first_name' => $viewer->first_name, 'cmdb_location_access_present' => 1];
        $this->actingAs(User::factory()->editUsers()->create())->put(route('users.update', $viewer), $payload + ['cmdb_location_ids' => [$site->id]])->assertForbidden();
        $this->actingAs($admin = User::factory()->superuser()->create())->get(route('users.edit', $viewer))->assertOk()
            ->assertSee('cmdb_location_ids[]', false)->assertSee('All CMDB locations')->assertSee('View infrastructure map');
        $this->put(route('users.update', $viewer), $payload + ['cmdb_location_ids' => [$site->id]])->assertSessionHasNoErrors();
        $this->actingAs($viewer)->get(route('cmdb.objects.show', $item))->assertOk()->assertDontSee('id="local-map"', false);
        $this->actingAs($admin)->put(route('users.update', $viewer), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('cmdb_location_user', ['user_id' => $viewer->id]);
    }

    public function test_branch_grant_covers_descendants_but_not_parent_or_siblings_across_views(): void
    {
        $root = Location::factory()->create();
        [$branch, $sibling] = Location::factory()->count(2)->create(['parent_id' => $root->id]);
        $room = Location::factory()->create(['parent_id' => $branch->id]);
        $parent = CmdbObject::factory()->create(['location_id' => $root->id, 'name' => 'CMDB-North']);
        $visible = CmdbObject::factory()->create(['location_id' => $root->id, 'sublocation_id' => $branch->id, 'name' => 'CMDB-Branch']);
        $child = CmdbObject::factory()->create(['location_id' => $branch->id, 'sublocation_id' => $room->id, 'name' => 'CMDB-Room']);
        $other = CmdbObject::factory()->create(['location_id' => $root->id, 'sublocation_id' => $sibling->id, 'name' => 'CMDB-Sibling']);
        $visible->relatedObjects()->attach($other);
        $viewer = $this->viewer('cmdb.map.view', 'cmdb.reports', 'cmdb.relationships', 'cmdb.status');
        $viewer->cmdbLocations()->attach($branch);
        $this->actingAs($viewer);
        foreach ([route('cmdb.objects.index'), route('cmdb.reports'), route('global.search', ['q' => 'CMDB-'])] as $url) {
            $this->get($url)->assertOk()->assertSee($visible->name)->assertSee($child->name)->assertDontSee($parent->name)->assertDontSee($other->name);
        }
        $this->get(route('cmdb.map'))->assertOk()->assertViewHas('graph', fn (array $graph): bool => $graph['nodes']->count() === 2 && $graph['edges']->isEmpty());
        $this->get(route('cmdb.reports.export'))->assertForbidden();
        $this->get(route('cmdb.objects.edit', $visible))->assertForbidden();
        $this->patch(route('cmdb.objects.status', $other), ['operational_status' => 'down'])->assertNotFound();
        $this->patch(route('cmdb.objects.status', $visible), ['operational_status' => 'down'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cmdb_objects', ['id' => $visible->id, 'operational_status' => 'down']);
        $this->actingAsForApi($viewer)->getJson(route('api.cmdb.selectlist', 'objects'))->assertOk()->assertJsonCount(2, 'results');
    }

    public function test_all_locations_and_service_management_are_independent(): void
    {
        $service = CmdbObject::factory()->create();
        $service->type->update(['is_service' => true]);
        $viewer = $this->viewer('cmdb.locations.all', 'cmdb.status', 'cmdb.edit');
        $this->actingAs($viewer)->get(route('cmdb.objects.show', $service))->assertOk()->assertDontSee('name="operational_status"', false);
        $this->patch(route('cmdb.objects.status', $service), ['operational_status' => 'down'])->assertForbidden();
        $this->get(route('cmdb.objects.edit', $service))->assertForbidden();
        $this->actingAs($this->viewer('cmdb.locations.all', 'cmdb.status', 'cmdb.services'))
            ->patch(route('cmdb.objects.status', $service), ['operational_status' => 'maintenance'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cmdb_objects', ['id' => $service->id, 'operational_status' => 'maintenance']);
    }

    public function test_creation_from_asset_preserves_live_details_and_filters_links_by_location(): void
    {
        $site = Location::factory()->create();
        $asset = Asset::factory()->create(['location_id' => $site->id, 'serial' => 'REMOTE-002']);
        $outside = Asset::factory()->create(['location_id' => Location::factory()->create()->id]);
        $viewer = $this->viewer('cmdb.create', 'cmdb.relationships', 'assets.view');
        $viewer->cmdbLocations()->attach($site);
        $create = route('cmdb.objects.create', ['asset_id' => $asset->id]);
        $this->actingAs($viewer)->get(route('hardware.show', $asset))->assertOk()->assertSee($create);
        $this->get($create)->assertOk()->assertSee('name="asset_id"', false)->assertSee('REMOTE-002')->assertDontSee('name="operational_status"', false);
        $data = ['asset_id' => $asset->id, 'name' => 'Test server', 'type_id' => CmdbObjectType::factory()->create()->id, 'location_id' => $site->id];
        $this->post(route('cmdb.objects.store'), ['location_id' => $outside->location_id] + $data)->assertSessionHasErrors('location_id');
        $this->post(route('cmdb.objects.store'), ['asset_id' => $outside->id] + $data)->assertNotFound();
        $this->post(route('cmdb.objects.store'), $data)->assertSessionHasNoErrors();
        $item = CmdbObject::sole();
        $this->assertDatabaseHas('asset_cmdb_object', ['asset_id' => $asset->id, 'cmdb_object_id' => $item->id]);
        $this->post(route('cmdb.objects.link'), ['object_id' => $item->id, 'asset_ids' => [$outside->id]])->assertForbidden();
        $asset->update(['serial' => 'REVISED-310']);
        $this->get(route('cmdb.objects.show', $item))->assertOk()->assertSee('REVISED-310');
        $this->actingAs($this->viewer('cmdb.locations.all'))->get(route('cmdb.objects.show', $item))->assertOk()->assertDontSee('REVISED-310');
        $this->actingAsForApi($viewer)->getJson(route('api.cmdb.selectlist', 'assets'))->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('results.0.id', $asset->id);
    }
}
