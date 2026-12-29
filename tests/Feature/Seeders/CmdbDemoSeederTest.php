<?php

namespace Tests\Feature\Seeders;

use App\Actions\Cmdb\AnalyzeImpactAction;
use App\Actions\Cmdb\BuildInfrastructureMapAction;
use App\Models\Asset;
use App\Models\CmdbCustomList;
use App\Models\CmdbObject;
use App\Models\CmdbObjectType;
use App\Models\Component;
use App\Models\Location;
use App\Models\User;
use Database\Seeders\CmdbDemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CmdbDemoSeederTest extends TestCase
{
    private const TABLES = [
        'companies', 'locations', 'departments', 'users', 'company_user', 'categories', 'manufacturers', 'models', 'status_labels',
        'assets', 'components', 'components_assets', 'cmdb_custom_lists', 'cmdb_object_types', 'cmdb_objects', 'asset_cmdb_object',
        'cmdb_relationship_types', 'cmdb_object_relations', 'cmdb_server_rooms', 'cmdb_racks', 'cmdb_rack_mounts',
        'cmdb_incidents', 'cmdb_versions', 'action_logs', 'orders', 'order_items', 'notifications',
    ];

    public function test_seeds_a_complete_topology_without_sending_notifications_or_creating_enabled_accounts(): void
    {
        Notification::fake();
        Mail::fake();
        $this->seed(CmdbDemoSeeder::class);

        $this->assertSame(24, CmdbObject::count());
        $this->assertSame(7, CmdbObjectType::count());
        $this->assertSame(4, CmdbCustomList::count());
        $this->assertSame(9, Asset::count());
        $this->assertSame(2, Component::count());
        $this->assertSame(4, Location::count());
        $this->assertSame(2, DB::table('cmdb_server_rooms')->count());
        $this->assertSame(3, DB::table('cmdb_racks')->count());
        $this->assertSame(2, DB::table('cmdb_incidents')->count());
        $this->assertSame(1, DB::table('cmdb_versions')->count());
        $this->assertSame(1, DB::table('cmdb_incidents')->whereNull('ended_at')->count());
        $this->assertSame(3, User::count());
        $this->assertSame(0, User::where('activated', 1)->count());
        foreach (User::all() as $owner) {
            $this->assertStringStartsWith('cmdb.demo.', $owner->username);
            $this->assertSame([], json_decode($owner->permissions, true, flags: JSON_THROW_ON_ERROR));
            $this->assertSame(1, $owner->companies()->count());
        }
        $this->assertSame(0, DB::table('orders')->count());
        Notification::assertNothingSent();
        Mail::assertNothingOutgoing();
    }

    public function test_repeated_runs_preserve_all_records_ids_dates_and_demonstration_edits(): void
    {
        $this->seed(CmdbDemoSeeder::class);
        $list = CmdbCustomList::where('name', 'CMDB-DEMO | Environment')->sole();
        $list->update(['values' => [...$list->values, 'Reviewer environment']]);
        $object = CmdbObject::where('name', 'CMDB-DEMO | Inventory application')->sole();
        DB::table('cmdb_objects')->where('id', $object->id)->update(['notes' => 'Reviewer notes']);
        $parent = DB::table('cmdb_rack_mounts')->where('kind', 'asset')->first();
        DB::table('cmdb_rack_mounts')->where('id', $parent->id)->orWhere('parent_mount_id', $parent->id)->update(['start_u' => 15]);
        $before = $this->snapshot();

        $this->travel(3)->days();
        $this->seed(CmdbDemoSeeder::class);

        $this->assertSame($before, $this->snapshot());
        $this->assertSame('Reviewer notes', $object->refresh()->notes);
        $this->assertContains('Reviewer environment', $list->refresh()->values);
    }

    public function test_existing_inventory_configuration_and_permissions_are_untouched(): void
    {
        $owner = User::factory()->superuser()->create();
        $asset = Asset::factory()->assignedToUser($owner)->create();
        $object = CmdbObject::factory()->create(['name' => 'Existing production-like item']);
        $list = CmdbCustomList::factory()->create(['name' => 'Existing reusable list']);
        $before = [
            'user' => DB::table('users')->find($owner->id), 'asset' => DB::table('assets')->find($asset->id),
            'object' => DB::table('cmdb_objects')->find($object->id), 'type' => DB::table('cmdb_object_types')->find($object->type_id),
            'list' => DB::table('cmdb_custom_lists')->find($list->id),
            'settings' => DB::table('settings')->get()->all(), 'relations' => DB::table('cmdb_relationship_types')->orderBy('id')->get()->all(),
        ];
        $this->settings->enableMultipleFullCompanySupport();
        $before['settings'] = DB::table('settings')->get()->all();
        $this->seed(CmdbDemoSeeder::class);
        $this->assertEquals($before, [
            'user' => DB::table('users')->find($owner->id), 'asset' => DB::table('assets')->find($asset->id),
            'object' => DB::table('cmdb_objects')->find($object->id), 'type' => DB::table('cmdb_object_types')->find($object->type_id),
            'list' => DB::table('cmdb_custom_lists')->find($list->id),
            'settings' => DB::table('settings')->get()->all(), 'relations' => DB::table('cmdb_relationship_types')->orderBy('id')->get()->all(),
        ]);
        $this->assertSame(25, CmdbObject::withoutGlobalScopes()->count());
        $this->assertSame(10, Asset::withoutGlobalScopes()->count());
    }

    public function test_rack_installations_share_their_assets_positions_and_match_inventory_assignments(): void
    {
        $this->seed(CmdbDemoSeeder::class);
        $mounts = DB::table('cmdb_rack_mounts')->get()->keyBy('id');
        $roots = $mounts->whereNull('parent_mount_id');
        $this->assertSame(9, $roots->count());
        $this->assertSame(16, $roots->sum('height_u'));
        $this->assertSame(20, $mounts->where('kind', 'object')->count());
        $this->assertSame(12, $mounts->where('kind', 'component')->count());
        foreach ($mounts as $mount) {
            if ($mount->parent_mount_id) {
                $parent = $mounts[$mount->parent_mount_id];
                $this->assertSame('asset', $parent->kind);
                $this->assertSame($parent->rack_id, $mount->rack_id);
                $this->assertSame($parent->start_u, $mount->start_u);
                $this->assertSame($parent->height_u, $mount->height_u);
                $this->assertNull($mount->physical_asset_id);
                if ($mount->kind === 'component') {
                    $assignment = DB::table('components_assets')->find($mount->device_id);
                    $this->assertSame($parent->device_id, $assignment->asset_id);
                    $this->assertLessThanOrEqual($assignment->assigned_qty, $mounts->where('kind', 'component')->where('device_id', $assignment->id)->count());
                } else {
                    $this->assertDatabaseHas('asset_cmdb_object', ['asset_id' => $parent->device_id, 'cmdb_object_id' => $mount->device_id]);
                }
            } else {
                $asset = Asset::findOrFail($mount->device_id);
                $this->assertSame('asset', $mount->kind);
                $this->assertSame($asset->id, $mount->physical_asset_id);
                $this->assertSame(Location::class, $asset->assigned_type);
                $this->assertSame($asset->location_id, $asset->assigned_to);
                $room = DB::table('cmdb_racks')->join('cmdb_server_rooms', 'cmdb_server_rooms.id', '=', 'cmdb_racks.room_id')->where('cmdb_racks.id', $mount->rack_id)->first();
                $this->assertSame($asset->location_id, $room->location_id);
                $this->assertLessThanOrEqual($room->capacity, $mount->start_u + $mount->height_u - 1);
                foreach ($roots->where('rack_id', $mount->rack_id)->where('id', '!=', $mount->id) as $other) {
                    $this->assertTrue($mount->start_u + $mount->height_u <= $other->start_u || $other->start_u + $other->height_u <= $mount->start_u);
                }
            }
        }
        foreach (Component::all() as $stock) {
            $this->assertLessThanOrEqual($stock->qty, $stock->assets->sum('pivot.assigned_qty'));
        }
        $router = CmdbObject::where('name', 'CMDB-DEMO | FIELD-EDGE-01')->sole();
        $this->assertSame('down', $router->operational_status);
        $this->assertSame('operational', $router->pre_incident_status);
        $this->assertTrue((bool) $router->incident_controls_status);
    }

    public function test_demonstration_map_and_impact_connect_services_to_their_infrastructure(): void
    {
        $this->seed(CmdbDemoSeeder::class);
        $this->actingAs(User::factory()->superuser()->create());
        $types = DB::table('cmdb_relationship_types')->get()->keyBy('id');
        $graph = BuildInfrastructureMapAction::run($types);
        $this->assertCount(24, $graph['nodes']);
        $this->assertCount(32, $graph['edges']);
        $origin = CmdbObject::where('name', 'CMDB-DEMO | HQ-UPS-01')->sole();
        $affected = AnalyzeImpactAction::run($types, $origin)['nodes']->pluck('name');
        $this->assertContains('CMDB-DEMO | Asset management service', $affected);
        $this->assertContains('CMDB-DEMO | Employee self-service', $affected);
        $this->assertNotContains('CMDB-DEMO | Field network expansion', $affected);
        foreach (['cmdb.dashboard', 'cmdb.map', 'cmdb.objects.index', 'cmdb.types.index', 'cmdb.lists.index', 'cmdb.incidents'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('CMDB-DEMO');
        }
        foreach (DB::table('cmdb_racks')->get() as $rack) {
            $this->get(route('cmdb.racks', ['room' => $rack->room_id, 'rack' => $rack->id]))->assertOk()->assertSee('CMDB-DEMO')->assertDontSee(trans('cmdb.review_checkout'));
        }
        $this->get(route('cmdb.objects.versions', CmdbObject::where('name', 'CMDB-DEMO | Inventory application')->sole()))->assertOk()->assertSee('1.3.0')->assertSee('1.4.0');
    }

    public function test_every_demo_object_can_be_saved_with_its_required_fields_and_shared_list_values(): void
    {
        Notification::fake();
        $this->seed(CmdbDemoSeeder::class);
        $this->actingAs(User::factory()->superuser()->create());
        foreach (CmdbObject::all() as $object) {
            $values = $object->attributes;
            foreach ($object->type->schema_definition as $field) {
                if ($field['required'] ?? false) {
                    $this->assertArrayHasKey($field['name'], $values);
                    $this->assertNotNull($values[$field['name']]);
                }
                if ($field['type'] === 'checkbox' && array_key_exists($field['name'], $values)) {
                    $this->assertIsBool($values[$field['name']]);
                }
            }
            $this->put(route('cmdb.objects.update', $object), [
                'name' => $object->name, 'type_id' => $object->type_id, 'dynamic_fields' => $values,
                'location_id' => $object->location_id, 'sublocation_id' => $object->sublocation_id,
                'department_id' => $object->department_id, 'subdepartment_id' => $object->subdepartment_id,
            ])->assertSessionHasNoErrors();
        }
    }

    /** @return array<string, array<int, array<string, mixed>>> */
    private function snapshot(): array
    {
        $result = [];
        foreach (self::TABLES as $table) {
            $result[$table] = DB::table($table)->orderBy('id')->get()->map(fn (object $row): array => (array) $row)->all();
        }

        return $result;
    }
}
