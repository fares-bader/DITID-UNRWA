<?php

namespace Tests\Feature\Cmdb\Ui;

use App\Models\CmdbObject;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VersionTest extends TestCase
{
    public function test_comparing_and_restoring_preserves_a_recoverable_copy(): void
    {
        $this->actingAs(User::factory()->superuser()->create(['locale' => 'ar-SA']));
        $item = CmdbObject::factory()->create(['name' => 'Original host', 'attributes' => ['RAM' => '32 GB']]);
        $url = route('cmdb.objects.versions', $item);
        $this->get($url)->assertOk()->assertSee(trans('cmdb.no_versions'));
        $this->put(route('cmdb.objects.update', $item), ['name' => 'Updated host', 'type_id' => $item->type_id, 'dynamic_fields' => ['RAM' => '64 GB', 'Newest' => 'Text']])->assertSessionHasNoErrors();
        $this->patch(route('cmdb.objects.status', $item), ['operational_status' => 'maintenance'])->assertSessionHasNoErrors();
        [$first, $second] = DB::table('cmdb_versions')->orderBy('id')->pluck('id');
        $this->get($url.'?before='.$first.'&after='.$second)->assertOk()->assertSee('Original host')->assertSee('Updated host')->assertSee('32 GB')->assertSee('64 GB');
        $this->post(route('cmdb.versions.restore', [$item, $first]))->assertSessionHasNoErrors()->assertRedirect($url);
        $this->assertSame('Original host', $item->refresh()->name);
        $this->assertSame(['RAM' => '32 GB'], $item->attributes);
        $this->assertNull($item->operational_status);
        $this->assertDatabaseCount('cmdb_versions', 3);
        $this->post(route('cmdb.versions.restore', [$item, DB::table('cmdb_versions')->max('id')]))->assertSessionHasNoErrors();
        $this->assertSame('maintenance', $item->refresh()->operational_status);
        $this->assertSame('Text', $item->attributes['Newest']);
    }

    public function test_versions_respect_both_old_and_current_locations_and_require_restore_access(): void
    {
        $site = Location::factory()->create();
        $item = CmdbObject::factory()->create(['name' => 'Outside site', 'location_id' => Location::factory()->create()->id]);
        $item->update(['name' => 'Inside site', 'location_id' => $site->id]);
        $item->update(['operational_status' => 'down']);
        [$hidden, $visible] = DB::table('cmdb_versions')->orderBy('id')->pluck('id');
        $url = route('cmdb.objects.versions', $item);
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $permissions = ['cmdb.view' => 1, 'cmdb.edit' => 1];
        $editor = User::factory()->create(['permissions' => json_encode($permissions)]);
        $editor->cmdbLocations()->attach($site);
        $this->actingAs($editor)->get($url)->assertOk()->assertDontSee('Outside site');
        $this->post(route('cmdb.versions.restore', [$item, $visible]))->assertForbidden();
        $restorer = User::factory()->create(['permissions' => json_encode($permissions + ['cmdb.versions.restore' => 1])]);
        $restorer->cmdbLocations()->attach($site);
        $this->actingAs($restorer)->get($url.'?before='.$hidden)->assertNotFound();
        $this->post(route('cmdb.versions.restore', [$item, $hidden]))->assertNotFound();
        $this->post(route('cmdb.versions.restore', [$item, $visible]))->assertForbidden();
        $this->assertSame('down', $item->fresh()->operational_status);
    }
}
