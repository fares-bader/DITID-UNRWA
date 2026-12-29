<?php

namespace Tests\Feature\Cmdb\Ui;

use App\Models\CmdbObject;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PerformanceReportTest extends TestCase
{
    private const PERIOD = ['from' => '2025-01-10', 'to' => '2025-01-10'];

    public function test_overlapping_outages_are_clipped_and_open_tickets_excluded_from_mttr(): void
    {
        $user = User::factory()->superuser()->create();
        $site = Location::factory()->create();
        $service = CmdbObject::factory()->create(['created_at' => '2025-01-01', 'location_id' => $site->id]);
        $service->type->update(['is_service' => true]);
        foreach ([['2025-01-09 23:00', '2025-01-10 01:00'], ['2025-01-10 00:30', '2025-01-10 02:00'], ['2025-01-10 20:00', null]] as [$from, $to]) {
            DB::table('cmdb_incidents')->insert(['object_id' => $service->id, 'started_at' => $from, 'ended_at' => $to, 'description' => 'Failure', 'priority' => 'high', 'created_by' => $user->id]);
        }
        $this->actingAs($user)->get(route('cmdb.performance', self::PERIOD + ['site' => $site->id, 'scope' => 'services']))->assertOk()->assertSee($service->name)
            ->assertViewHas('current', fn (array $data): bool => $data['service_availability'] === 75.0 && $data['seconds'] === 21600 && $data['mttr'] === 105.0 && $data['count'] === 3)
            ->assertViewHas('previous', fn (array $data): bool => $data['seconds'] === 3600 && $data['mttr'] === null);
        $this->get(route('cmdb.performance', ['from' => '2025-01-11'] + self::PERIOD))->assertSessionHasErrors('to');
    }

    public function test_export_files_and_locale(): void
    {
        $item = CmdbObject::factory()->create(['name' => 'خادم الشبكة', 'created_at' => '2025-01-01']);
        $this->actingAs(User::factory()->superuser()->create(['locale' => 'ar-SA']));
        $pdf = $this->get(route('cmdb.performance.export', ['format' => 'pdf'] + self::PERIOD))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $file = $this->get(route('cmdb.performance.export', ['format' => 'xlsx'] + self::PERIOD))->assertOk()->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($file));
        $this->assertStringContainsString($item->name, $zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();
        unlink($file);
    }

    public function test_branch_report_only_includes_granted_location_and_items(): void
    {
        $parent = Location::factory()->create();
        $branch = Location::factory()->create(['parent_id' => $parent->id]);
        $allowed = CmdbObject::factory()->create(['location_id' => $parent->id, 'sublocation_id' => $branch->id, 'created_at' => '2025-01-01']);
        $other = CmdbObject::factory()->create(['location_id' => $parent->id, 'created_at' => '2025-01-01']);
        $viewer = User::factory()->create(['permissions' => json_encode(['cmdb.view' => 1, 'cmdb.reports' => 1])]);
        $viewer->cmdbLocations()->attach($branch);
        $this->actingAs($viewer)->get(route('cmdb.performance', self::PERIOD))->assertOk()
            ->assertViewHas('locations', fn ($locations): bool => $locations->pluck('id')->all() === [$branch->id])
            ->assertSee($allowed->name)->assertDontSee($other->name);
        $this->get(route('cmdb.performance', self::PERIOD + ['site' => $parent->id]))->assertOk()
            ->assertViewHas('rows', fn ($rows): bool => $rows->isEmpty());
    }

    public function test_requires_permission_and_limits_locations(): void
    {
        $this->actingAs(User::factory()->create())->get(route('cmdb.performance'))->assertForbidden();
        $item = CmdbObject::factory()->create(['created_at' => '2025-01-01']);
        $viewer = User::factory()->create(['permissions' => json_encode(['cmdb.view' => 1, 'cmdb.reports' => 1])]);
        $this->actingAs($viewer)->get(route('cmdb.performance', self::PERIOD))->assertOk()->assertDontSee($item->name);
        foreach (['pdf', 'xlsx'] as $format) {
            $this->get(route('cmdb.performance.export', $format))->assertForbidden();
        }
    }
}
