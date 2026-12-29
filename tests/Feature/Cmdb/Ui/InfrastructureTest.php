<?php

namespace Tests\Feature\Cmdb\Ui;

use App\Models\Asset;
use App\Models\CmdbObject;
use App\Models\CmdbObjectType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InfrastructureTest extends TestCase
{
    public function test_pages_render_and_local_map_only_shows_direct_neighbours(): void
    {
        $this->actingAs(User::factory()->superuser()->create());
        [$a, $b, $c] = CmdbObject::factory()->count(3)->create();
        $b->type->update(['is_service' => true]);
        $asset = Asset::factory()->create();
        $a->assets()->attach($asset);
        \App\Models\Maintenance::factory()->create(['asset_id' => $asset->id, 'name' => 'Battery replacement']);
        $a->relatedObjects()->attach($b, ['relation_type' => 'Legacy link']);
        $b->relatedObjects()->attach($c);
        $this->get(route('cmdb.map'))->assertOk()->assertViewHas('graph', fn (array $graph): bool => $graph['nodes']->count() === 3 && $graph['edges']->count() === 2);
        $this->get(route('cmdb.objects.show', $a))->assertOk()->assertSee('Legacy link')->assertSee('Battery replacement')->assertViewHas('services', fn ($services): bool => $services->contains($b))->assertViewHas('graph', fn (array $graph): bool => $graph['nodes']->pluck('id')->all() === [$a->id, $b->id]);
        $this->get(route('cmdb.objects.edit', $a))->assertOk()->assertSee($a->name);
        $this->get(route('cmdb.relationships.index'))->assertOk()->assertSee('Backup For');
        $this->get(route('cmdb.objects.index'))->assertOk()->assertSee('Legacy link');
    }

    public function test_relationship_name_is_shared_by_both_locales(): void
    {
        [$source, $target] = CmdbObject::factory()->count(2)->create();
        $type = DB::table('cmdb_relationship_types')->where('name', 'Depends On')->first();
        $source->relatedObjects()->attach($target, ['relationship_type_id' => $type->id]);
        foreach (['ar-SA', 'en-US'] as $locale) {
            $this->actingAs(User::factory()->superuser()->create(['locale' => $locale]));
            $this->get(route('cmdb.relationships.index'))->assertOk()->assertDontSee('name="name_ar"', false);
            $this->get(route('cmdb.objects.show', $source))->assertOk()->assertSee($type->name)->assertDontSee($type->name_ar);
            $this->get(route('cmdb.map'))->assertViewHas('graph', fn (array $graph): bool => $graph['edges']->first()['label'] === $type->name);
        }
    }

    public function test_map_explorer_offers_scoped_navigation_and_localized_controls_to_viewers(): void
    {
        [$source, $target] = CmdbObject::factory()->count(2)->create();
        $source->relatedObjects()->attach($target, ['relation_type' => 'Hosts']);
        $permissions = ['cmdb.view' => 1, 'cmdb.map.view' => 1, 'cmdb.locations.all' => 1];
        foreach (['en-US' => 'Direct links', 'ar-SA' => 'روابط مباشرة'] as $locale => $label) {
            $this->actingAs(User::factory()->create(['locale' => $locale, 'permissions' => json_encode($permissions)]));
            $this->get(route('cmdb.map', ['focus' => $source->id]))->assertOk()
                ->assertViewHas('graph', fn (array $graph): bool => $graph['focus'] === $source->id
                    && $graph['nodes']->pluck('url')->contains(route('cmdb.objects.show', $target))
                    && $graph['edges']->first()['label'] === 'Hosts')
                ->assertSeeText($label)->assertSee('data-range="2"', false)
                ->assertSee('data-tool="labels"', false)->assertSee('class="ci-peers"', false)
                ->assertDontSee('data-tool="save"', false);
        }
        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('cmdb.map'))->assertOk()->assertSee('data-tool="save"', false);
        $this->get(route('cmdb.objects.show', $source))->assertOk()
            ->assertSee('class="ci-peers"', false)->assertDontSee('data-range="2"', false);
    }

    public function test_requires_permission(): void
    {
        $item = CmdbObject::factory()->create();
        $this->actingAs(User::factory()->create())->get(route('cmdb.map'))->assertForbidden();
        $this->actingAs(User::factory()->create(['permissions' => json_encode(['cmdb.view' => '1'])]));
        $this->get(route('cmdb.map'))->assertForbidden();
        $this->get(route('cmdb.relationships.index'))->assertForbidden();
        $this->post(route('cmdb.relationships.store'))->assertForbidden();
        $this->get(route('cmdb.objects.edit', $item))->assertForbidden();
        $this->put(route('cmdb.objects.update', $item))->assertForbidden();
        $this->delete(route('cmdb.objects.archive', $item))->assertForbidden();
        $this->get(route('cmdb.objects.index', ['archived' => 1]))->assertForbidden();
    }

    public function test_reclassifies_existing_relationship_and_protects_types_in_use(): void
    {
        $this->actingAs(User::factory()->superuser()->create());
        [$a, $b] = CmdbObject::factory()->count(2)->create();
        $a->relatedObjects()->attach($b, ['relation_type' => 'Legacy']);
        $data = ['name' => 'Supplies', 'color' => '#18aacc', 'direction' => 'forward', 'line_style' => 'dotted'];
        $this->post(route('cmdb.relationships.store'), $data)->assertSessionHasNoErrors();
        $id = DB::table('cmdb_relationship_types')->where('name', 'Supplies')->value('id');
        $link = ['parent_id' => $a->id, 'child_ids' => [$b->id], 'relationship_type_id' => $id];
        $this->post(route('cmdb.objects.link-object'), $link)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('cmdb_object_relations', 1);
        $data['name'] = 'Feeds';
        $this->put(route('cmdb.relationships.update', $id), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cmdb_object_relations', ['relationship_type_id' => $id, 'relation_type' => 'Feeds']);
        $this->delete(route('cmdb.relationships.destroy', $id))->assertSessionHas('error');
        $this->post(route('cmdb.objects.link-object'), ['child_ids' => [$a->id]] + $link)->assertSessionHasErrors();
        $this->post(route('cmdb.objects.link-object'), ['relationship_type_id' => 9999] + $link)->assertSessionHasErrors('relationship_type_id');
        $this->put(route('cmdb.relationships.update', $id), ['color' => 'bad', 'direction' => 'bad'] + $data)->assertSessionHasErrors(['color', 'direction']);
        $this->post(route('cmdb.objects.unlink-object'), ['parent_id' => $a->id, 'child_id' => $b->id]);
        $this->delete(route('cmdb.relationships.destroy', $id))->assertSessionHas('success');
        $this->assertDatabaseMissing('cmdb_relationship_types', ['id' => $id]);
    }

    public function test_item_updates_preserve_attributes_and_archive_is_reversible(): void
    {
        $this->actingAs($user = User::factory()->superuser()->create());
        $data = ['name' => 'Primary', 'type_id' => CmdbObjectType::factory()->create()->id, 'responsible_id' => $user->id, 'operational_status' => 'planned', 'criticality' => 'high'];
        $this->post(route('cmdb.objects.store'), $data + ['dynamic_fields' => ['Memory' => '64', 'Code' => '0']])->assertSessionHasNoErrors();
        $item = CmdbObject::where('name', 'Primary')->firstOrFail();
        $item->relatedObjects()->attach(CmdbObject::factory()->create());
        $this->put(route('cmdb.objects.update', $item), ['operational_status' => 'invalid', 'criticality' => 'invalid'] + $data)->assertSessionHasErrors(['operational_status', 'criticality']);
        $this->put(route('cmdb.objects.update', $item), ['operational_status' => 'down', 'dynamic_fields' => ['Memory' => '128']] + $data)->assertSessionHasNoErrors();
        $this->assertSame('down', $item->refresh()->operational_status);
        $this->assertSame(['Memory' => '128', 'Code' => '0'], $item->attributes);
        $this->delete(route('cmdb.objects.archive', $item))->assertRedirect();
        $this->get(route('cmdb.map'))->assertViewHas('graph', fn (array $graph): bool => $graph['edges']->isEmpty() && $graph['nodes']->count() === 1);
        $this->get(route('cmdb.objects.index', ['archived' => 1]))->assertOk()->assertSee('Primary');
        $this->post(route('cmdb.objects.restore', $item))->assertRedirect();
        $this->assertCount(1, $item->refresh()->relatedObjects);
    }
}
