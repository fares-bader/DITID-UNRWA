<?php

namespace Tests\Feature\Cmdb\Ui;

use App\Models\Asset;
use App\Models\CmdbObject;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RackTest extends TestCase
{
    private const RACK = ['name' => 'R1', 'grid_row' => 1, 'grid_col' => 1, 'capacity' => 12];

    public function test_room_layout_and_device_placement(): void
    {
        $site = Location::factory()->create();
        $asset = Asset::factory()->assignedToLocation($site)->create(['location_id' => $site->id, 'asset_tag' => 'SRV-100']);
        $item = CmdbObject::factory()->create(['location_id' => $site->id, 'name' => 'Switch 24']);
        $host = Asset::factory()->assignedToLocation($site)->create(['location_id' => $site->id]);
        $item->assets()->attach($host->id);
        $this->actingAs(User::factory()->superuser()->create(['locale' => 'ar-SA']))->get(route('cmdb.racks'))->assertOk();
        $this->post(route('cmdb.rooms.store'), ['name' => 'DC', 'location_id' => $site->id])->assertSessionHasNoErrors()->assertRedirect();
        $room = DB::table('cmdb_server_rooms')->value('id');
        $this->post(route('cmdb.racks.store', $room), self::RACK)->assertSessionHasNoErrors()->assertRedirect();
        $rack = DB::table('cmdb_racks')->value('id');
        $this->post(route('cmdb.racks.store', $room), ['name' => 'R2'] + self::RACK)->assertSessionHasErrors('rack');
        $this->post(route('cmdb.racks.store', $room), ['grid_col' => 2, 'name' => 'R2'] + self::RACK)->assertSessionHasNoErrors();
        $second = DB::table('cmdb_racks')->where('name', 'R2')->value('id');
        $this->get(route('cmdb.racks', compact('room', 'rack') + ['kind' => 'asset', 'search' => 'SRV']))->assertOk()->assertSee($asset->asset_tag);
        $server = ['kind' => 'asset', 'device_id' => $asset->id, 'start_u' => '1', 'height_u' => '2'];
        $switch = ['kind' => 'object', 'device_id' => $item->id, 'start_u' => '11', 'height_u' => '2'];
        $url = route('cmdb.mounts.store', $rack);
        $this->post($url, $server)->assertSessionHasNoErrors()->assertRedirect();
        $this->post($url, ['start_u' => '2'] + $switch)->assertSessionHasErrors('rack');
        $this->post($url, ['start_u' => '12'] + $switch)->assertSessionHasErrors('rack');
        $this->post($url, $switch)->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('cmdb.mounts.store', $second), $server)->assertSessionHasErrors('rack');
        $this->get(route('cmdb.racks', compact('room', 'rack')))->assertOk()->assertSee($asset->asset_tag)->assertSee($item->name)->assertViewHas('usage', fn ($usage): bool => $usage[$rack] == 4);
        $this->put(route('cmdb.racks.update', [$room, $rack]), ['capacity' => '11'] + self::RACK)->assertSessionHasErrors('rack');
        $this->delete(route('cmdb.racks.delete', [$room, $rack]))->assertSessionHasErrors('rack');
        $this->delete(route('cmdb.rooms.delete', $room))->assertSessionHasErrors('rack');
        $mount = DB::table('cmdb_rack_mounts')->where('kind', 'asset')->value('id');
        $this->put(route('cmdb.mounts.update', [$rack, $mount]), ['target_rack' => $second] + $server)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cmdb_rack_mounts', ['id' => $mount, 'rack_id' => $second]);
        $this->delete(route('cmdb.mounts.delete', [$second, $mount]))->assertSessionHasNoErrors();
        $this->delete(route('cmdb.racks.delete', [$room, $second]))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('cmdb_racks', ['id' => $second]);
    }

    public function test_rack_management_respects_location_and_asset_permissions(): void
    {
        $site = Location::factory()->create();
        $outside = Location::factory()->create();
        $room = DB::table('cmdb_server_rooms')->insertGetId(['location_id' => $site->id, 'name' => 'DC']);
        $other = DB::table('cmdb_server_rooms')->insertGetId(['location_id' => $outside->id, 'name' => 'Remote DC']);
        $rack = DB::table('cmdb_racks')->insertGetId(['room_id' => $room] + self::RACK);
        $asset = Asset::factory()->create(['location_id' => $site->id, 'asset_tag' => 'Private-100']);
        DB::table('cmdb_rack_mounts')->insert(['kind' => 'asset', 'rack_id' => $rack, 'device_id' => $asset->id, 'start_u' => 5, 'height_u' => 1]);
        $this->actingAs(User::factory()->create())->get(route('cmdb.racks'))->assertForbidden();
        $permissions = ['cmdb.view' => 1, 'cmdb.map.view' => 1];
        $viewer = User::factory()->create(['permissions' => json_encode($permissions)]);
        $viewer->cmdbLocations()->attach($site);
        $this->actingAs($viewer)->get(route('cmdb.racks'))->assertOk()->assertDontSee($asset->asset_tag)->assertDontSee('Remote DC');
        $this->post(route('cmdb.racks.store', $room), self::RACK)->assertForbidden();
        $manager = User::factory()->create(['permissions' => json_encode($permissions + ['cmdb.racks.manage' => 1])]);
        $manager->cmdbLocations()->attach($site);
        $this->actingAs($manager)->get(route('cmdb.racks', ['room' => $other]))->assertNotFound();
        $this->post(route('cmdb.racks.store', $other), self::RACK)->assertNotFound();
        $item = CmdbObject::factory()->create(['location_id' => $outside->id]);
        $this->post(route('cmdb.mounts.store', $rack), ['kind' => 'object', 'device_id' => $item->id, 'start_u' => 1, 'height_u' => 1])->assertNotFound();
    }

    public function test_checkout_quantities_documentation_and_pdf(): void
    {
        $site = Location::factory()->create();
        $host = Asset::factory()->assignedToLocation($site)->create(['location_id' => $site->id]);
        $ready = Asset::factory()->create(['location_id' => $site->id]);
        $item = CmdbObject::factory()->create(['location_id' => $site->id]);
        $item->assets()->attach($host->id);
        $room = DB::table('cmdb_server_rooms')->insertGetId(['location_id' => $site->id, 'name' => 'غرفة السيرفر']);
        $rack = DB::table('cmdb_racks')->insertGetId(['room_id' => $room] + self::RACK);
        $component = \App\Models\Component::factory()->create();
        $assignment = DB::table('components_assets')->insertGetId(['component_id' => $component->id, 'asset_id' => $host->id, 'assigned_qty' => 2]);
        $accessory = \App\Models\AccessoryCheckout::factory()->create(['assigned_to' => $site->id, 'assigned_type' => Location::class]);
        $this->actingAs(User::factory()->superuser()->create(['locale' => 'ar-SA']));
        $url = route('cmdb.mounts.store', $rack);
        $data = ['start_u' => 1, 'height_u' => 1, 'custom_name' => 'السويتش الرئيسي', 'manifest' => "Port 1 → Core\nVLAN 100", 'notes' => 'وثيقة التركيب'];
        $this->post($url, ['kind' => 'asset', 'device_id' => $ready->id] + $data)->assertSessionHasErrors('rack');
        $this->post($url, ['kind' => 'object', 'device_id' => $item->id] + $data)->assertSessionHasNoErrors();
        $this->post($url, ['kind' => 'asset', 'device_id' => $host->id, 'start_u' => 2] + $data)->assertSessionHasErrors('rack');
        foreach ([2, 3] as $u) {
            $this->get(route('cmdb.racks', ['room' => $room, 'rack' => $rack, 'kind' => 'component']))->assertOk()->assertSee($component->name);
            $this->post($url, ['kind' => 'component', 'device_id' => $assignment, 'start_u' => $u] + $data)->assertSessionHasNoErrors();
        }
        $this->post($url, ['kind' => 'component', 'device_id' => $assignment, 'start_u' => 4] + $data)->assertSessionHasErrors('rack');
        $this->get(route('cmdb.racks', ['room' => $room, 'rack' => $rack, 'kind' => 'accessory']))->assertOk()->assertSee($accessory->accessory->name);
        $this->post($url, ['kind' => 'accessory', 'device_id' => $accessory->id, 'start_u' => 4] + $data)->assertSessionHasNoErrors();
        $this->post($url, ['kind' => 'accessory', 'device_id' => $accessory->id, 'start_u' => 5] + $data)->assertSessionHasErrors('rack');
        $this->get(route('cmdb.racks', ['room' => $room, 'rack' => $rack]))->assertOk()->assertSee('وثيقة التركيب')->assertSee('Port 1');
        $this->assertDatabaseHas('cmdb_rack_mounts', ['custom_name' => 'السويتش الرئيسي', 'manifest' => $data['manifest']]);
        foreach ([[$room], [$room, $rack]] as $parameters) {
            $response = $this->get(route('cmdb.racks.document', $parameters))->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
            $this->assertGreaterThan(10000, strlen($response->getContent()));
        }
        $mount = DB::table('cmdb_rack_mounts')->where('kind', 'accessory')->value('id');
        $this->put(route('cmdb.mounts.update', [$rack, $mount]), ['kind' => 'accessory', 'device_id' => $accessory->id, 'start_u' => 4, 'custom_name' => 'Updated name', 'manifest' => 'Updated manifest', 'notes' => 'Updated note'] + $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cmdb_rack_mounts', ['id' => $mount, 'custom_name' => 'Updated name', 'manifest' => 'Updated manifest', 'notes' => 'Updated note']);
        $host->forceFill(['assigned_to' => null, 'assigned_type' => null])->save();
        $this->get(route('cmdb.racks', ['room' => $room, 'rack' => $rack]))->assertOk()->assertSee(trans('cmdb.review_checkout'));
        $this->actingAs(User::factory()->create())->get(route('cmdb.racks.document', $room))->assertForbidden();
        $viewer = User::factory()->create(['permissions' => json_encode(['cmdb.view' => 1, 'cmdb.map.view' => 1, 'cmdb.export' => 1])]);
        $this->actingAs($viewer)->get(route('cmdb.racks.document', $room))->assertNotFound();
        $viewer->cmdbLocations()->attach($site);
        $this->get(route('cmdb.racks.document', [$room, $rack]))->assertOk();
    }
}
