<?php

namespace Tests\Feature\Cmdb\Ui;

use App\Models\Asset;
use App\Models\CmdbObject;
use App\Models\License;
use App\Models\LicenseSeat;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IncidentTest extends TestCase
{
    private const DATA = ['description' => 'Power interruption', 'priority' => 'high', 'started_at' => '2025-04-10T06:30'];

    private const CLOSED = self::DATA + ['ended_at' => '2025-04-10T08:45', 'solution' => 'Restored supply', 'root_cause' => 'Fuse'];

    public function test_overlapping_incidents_restore_the_original_status_once_and_respect_manual_overrides(): void
    {
        $this->actingAs($admin = User::factory()->superuser()->create());
        $item = CmdbObject::factory()->create(['operational_status' => 'degraded']);
        $url = route('cmdb.incidents.store', $item);
        $this->get(route('cmdb.objects.incidents', $item))->assertOk()->assertSee('name="started_at"', false);
        $this->post($url, self::DATA + ['assigned_to' => $admin->id])->assertSessionHasNoErrors();
        $this->post($url, self::DATA)->assertSessionHasNoErrors();
        $this->assertSame('down', $item->fresh()->operational_status);
        [$a, $b] = DB::table('cmdb_incidents')->orderBy('id')->pluck('id');
        $this->get(route('cmdb.objects.incidents', [$item, 'edit' => $a]))->assertOk()->assertSee('Power interruption');
        $this->put(route('cmdb.incidents.update', [$item, $a]), self::CLOSED)->assertSessionHasNoErrors();
        $this->assertSame('down', $item->fresh()->operational_status);
        $this->put(route('cmdb.incidents.update', [$item, $b]), self::CLOSED)->assertSessionHasNoErrors();
        $this->assertSame('degraded', $item->fresh()->operational_status);
        $this->get(route('cmdb.incidents', ['state' => 'resolved']))->assertOk()->assertSee('INC-'.sprintf('%06d', $a))->assertSee('Restored supply')->assertViewHas('incidents', fn ($rows): bool => $rows->first()->minutes === 135);
        $this->put(route('cmdb.incidents.update', [$item, $b]), self::CLOSED)->assertSessionHasErrors('ended_at');
        $this->post($url, self::DATA)->assertSessionHasNoErrors();
        $this->patch(route('cmdb.objects.status', $item), ['operational_status' => 'maintenance'])->assertSessionHasNoErrors();
        $this->put(route('cmdb.incidents.update', [$item, DB::table('cmdb_incidents')->max('id')]), self::CLOSED)->assertSessionHasNoErrors();
        $this->assertSame('maintenance', $item->fresh()->operational_status);
    }

    public function test_incident_access_and_dates(): void
    {
        $item = CmdbObject::factory()->create();
        $this->actingAs(User::factory()->create())->get(route('cmdb.incidents'))->assertForbidden();
        $this->get(route('cmdb.objects.incidents', $item))->assertForbidden();
        $this->actingAs(User::factory()->create(['permissions' => json_encode(['cmdb.view' => 1])]))->post(route('cmdb.incidents.store', $item), self::DATA)->assertForbidden();
        $this->get(route('cmdb.objects.incidents', $item))->assertNotFound();
        $this->actingAs(User::factory()->superuser()->create());
        $this->post(route('cmdb.incidents.store', $item), ['ended_at' => '2025-04-10T06:00'] + self::DATA)->assertSessionHasErrors(['ended_at', 'solution']);
        $this->post(route('cmdb.incidents.store', $item), self::CLOSED)->assertSessionHasNoErrors();
        $this->assertNull($item->fresh()->operational_status);
    }

    public function test_critical_outage_notifies_owners_and_hides_the_source_outside_their_sites(): void
    {
        $admin = User::factory()->superuser()->create();
        $site = Location::factory()->create();
        $owner = User::factory()->create(['permissions' => json_encode(['cmdb.view' => 1])]);
        $owner->cmdbLocations()->attach($site);
        $source = CmdbObject::factory()->create(['name' => 'Hidden host', 'criticality' => 'critical']);
        $service = CmdbObject::factory()->create(['responsible_id' => $owner->id, 'location_id' => $site->id]);
        $service->type->update(['is_service' => true]);
        $service->relatedObjects()->attach($source, ['relationship_type_id' => DB::table('cmdb_relationship_types')->where('name', 'Runs On')->value('id')]);
        $this->actingAs($admin)->post(route('cmdb.incidents.store', $source), self::DATA)->assertSessionHasNoErrors();
        $this->assertSame('critical_down', $admin->notifications()->firstOrFail()->data['event']);
        $this->assertSame('service_affected', $owner->notifications()->firstOrFail()->data['event']);
        $service->update(['notes' => 'Reviewed']);
        $this->actingAs($owner)->get(route('account.notifications'))->assertOk()->assertSee($service->name)->assertSee(trans('cmdb.alert_edited'))->assertDontSee('Hidden host');
    }

    public function test_daily_reminders_cover_linked_assets_and_are_not_duplicated(): void
    {
        $owner = User::factory()->superuser()->create();
        $item = CmdbObject::factory()->create(['responsible_id' => $owner->id, 'maintenance_on' => today()->subDays(28)->toDateString(), 'maintenance_every' => 30]);
        $asset = Asset::factory()->create(['purchase_date' => today()->subDays(15)->toDateString(), 'warranty_months' => 1]);
        $item->assets()->attach($asset);
        $license = License::factory()->create(['expiration_date' => today()->addDays(20)->toDateString()]);
        LicenseSeat::factory()->assignedToAsset($asset)->create(['license_id' => $license->id]);
        $this->artisan('cmdb:reminders')->assertSuccessful();
        $this->artisan('cmdb:reminders')->assertSuccessful();
        $this->assertEqualsCanonicalizing(['warranty_due', 'license_due', 'maintenance_due'], $owner->notifications()->get()->pluck('data.event')->all());
        $this->actingAs($owner)->get(route('account.notifications'))->assertOk()->assertSee($asset->asset_tag)->assertSee($license->name)->assertSee(today()->addDays(2)->toDateString());
    }
}
