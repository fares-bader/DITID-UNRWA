<?php

namespace Tests\Feature\Cmdb\Ui;

use App\Models\Asset;
use App\Models\CmdbObject;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    private function link(CmdbObject $source, CmdbObject $target, string $name): void
    {
        $source->relatedObjects()->attach($target, ['relationship_type_id' => DB::table('cmdb_relationship_types')->where('name', $name)->value('id')]);
    }

    public function test_impact_follows_shortest_paths_handles_cycles_and_omits_invisible_branches(): void
    {
        $site = Location::factory()->create();
        $user = User::factory()->create(['permissions' => json_encode(['cmdb.view' => 1, 'cmdb.map.view' => 1, 'assets.view' => 1])]);
        $user->cmdbLocations()->attach($site);
        [$rack, $host, $service, $peer, $other] = CmdbObject::factory()->count(5)->create(['location_id' => $site->id]);
        $service->type->update(['is_service' => true]);
        $hidden = CmdbObject::factory()->create(['name' => 'OutsideScope']);
        $asset = Asset::factory()->create(['asset_tag' => 'IMP-001', 'location_id' => $site->id]);
        $outside = Asset::factory()->create(['asset_tag' => 'IMP-002', 'location_id' => Location::factory()->create()->id]);
        $host->assets()->attach([$asset->id, $outside->id]);
        $this->link($rack, $host, 'Contains');
        $this->link($service, $host, 'Runs On');
        $this->link($rack, $service, 'Depends On');
        $this->link($peer, $rack, 'Connected To');
        $this->link($hidden, $host, 'Powered By');
        $this->link($other, $hidden, 'Hosted On');
        $this->actingAs($user)->get(route('cmdb.objects.impact', $rack))->assertOk()->assertSee($service->name)
            ->assertSee($asset->asset_tag)->assertDontSee($outside->asset_tag)
            ->assertDontSee($hidden->name)->assertDontSee($other->name)->assertDontSee($peer->name)
            ->assertViewHas('graph', fn (array $graph): bool => $graph['edges']->count() === 2 && $graph['nodes']->pluck('depth', 'id')->all() === [$rack->id => 0, $host->id => 1, $service->id => 2])
            ->assertViewHas('affected', fn ($items): bool => $items->where('service', true)->count() === 1);
        $this->get(route('cmdb.objects.impact', $hidden))->assertNotFound();
        $this->get(route('cmdb.objects.impact', $peer))->assertOk()->assertSee(trans('cmdb.no_impact'));
        $this->assertNull($service->fresh()->operational_status);
    }

    public function test_dashboard_filters_and_activity_use_the_same_scope_as_the_item_list(): void
    {
        $site = Location::factory()->create();
        $user = User::factory()->create(['permissions' => json_encode(['cmdb.view' => 1, 'cmdb.status' => 1])]);
        $user->cmdbLocations()->attach($site);
        $item = CmdbObject::factory()->create(['location_id' => $site->id, 'criticality' => 'critical']);
        $item->type->update(['is_service' => true]);
        $other = CmdbObject::factory()->create(['operational_status' => 'down', 'name' => 'OutsideScope']);
        $this->link($item, $other, 'Depends On');
        $this->actingAs(User::factory()->superuser()->create())->patch(route('cmdb.objects.status', $item), ['operational_status' => 'down'])->assertSessionHasNoErrors();
        $this->patch(route('cmdb.objects.status', $other), ['operational_status' => 'down']);
        $this->actingAs($user)->get(route('cmdb.dashboard'))->assertOk()->assertSee($item->name)->assertDontSee($other->name)
            ->assertViewHas('changes', fn ($changes): bool => $changes->count() === 1)
            ->assertViewHas('counts', fn ($counts): bool => $counts['total'] === 1 && $counts['down'] === 1 && $counts['critical_services'] === 1 && $counts['isolated'] === 1 && $counts['unowned'] === 1);
        foreach ([['filter' => 'isolated'], ['filter' => 'critical_services'], ['site' => $site->id], ['type' => $item->type_id]] as $filter) {
            $this->get(route('cmdb.objects.index', $filter))->assertOk()->assertSee($item->name)->assertDontSee($other->name);
        }
        $this->get(route('cmdb.objects.index', ['filter' => 'maintenance']))->assertOk()->assertDontSee($item->name);
        $this->get(route('cmdb.objects.impact', $item))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('cmdb.dashboard'))->assertForbidden();
        $this->actingAs(User::factory()->create(['permissions' => json_encode(['cmdb.view' => 1])]))->get(route('cmdb.dashboard'))->assertOk()->assertSee(trans('cmdb.no_locations'))->assertDontSee($item->name);
    }

    public function test_type_views_and_impact_configuration_render_and_validate(): void
    {
        $item = CmdbObject::factory()->create();
        $this->actingAs(User::factory()->superuser()->create(['locale' => 'ar-SA']));
        $this->get(route('cmdb.types.index'))->assertOk()->assertSee($item->type->name);
        $this->get(route('cmdb.types.show', $item->type))->assertOk()->assertSee($item->name);
        $this->get(route('cmdb.types.edit', $item->type))->assertOk()->assertSee('field_name[]', false);
        $this->get(route('cmdb.relationships.index'))->assertOk()->assertSee('name="impact"', false);
        $type = (array) DB::table('cmdb_relationship_types')->where('name', 'Connected To')->first();
        $route = route('cmdb.relationships.update', $type['id']);
        $this->put($route, ['impact' => 'bad'] + $type)->assertSessionHasErrors('impact');
        $this->put($route, ['impact' => 'both'] + $type)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cmdb_relationship_types', ['id' => $type['id'], 'impact' => 'both']);
    }
}
