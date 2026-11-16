<?php

namespace Tests\Feature\Cmdb\Ui;

use App\Models\CmdbObject;
use App\Models\CmdbObjectType;
use App\Models\Department;
use App\Models\Location;
use App\Models\User;
use Tests\TestCase;

class CmdbReportTest extends TestCase
{
    public function test_page_renders()
    {
        [$type, $object] = $this->createCmdbReportFixture();

        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('cmdb.reports', ['type_id' => $type->id]))
            ->assertOk()
            ->assertSee($object->name)
            ->assertSee('IP Address')
            ->assertSee('192.0.2.15')
            ->assertSee('Main Office')
            ->assertSee('Networking');
    }

    public function test_requires_permission()
    {
        $this->actingAs(User::factory()->create())
            ->get(route('cmdb.reports'))
            ->assertForbidden();
    }

    public function test_download_requires_report_export_permission()
    {
        $user = User::factory()->create([
            'permissions' => json_encode(['cmdb.view' => '1', 'reports.view' => '1']),
        ]);

        $this->actingAs($user)
            ->get(route('cmdb.reports.export'))
            ->assertForbidden();
    }

    public function test_report_download_returns_a_valid_xlsx_workbook()
    {
        [$type, $object] = $this->createCmdbReportFixture();

        $response = $this->actingAs(User::factory()->superuser()->create())
            ->get(route('cmdb.reports.export', ['type_id' => $type->id]));

        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('content-type')
        );

        $xlsxPath = $response->baseResponse->getFile()->getPathname();
        $workbook = new \ZipArchive();
        $this->assertSame(true, $workbook->open($xlsxPath));
        $sheetXml = $workbook->getFromName('xl/worksheets/sheet1.xml');
        $workbook->close();

        $this->assertStringContainsString($object->name, $sheetXml);
        $this->assertStringContainsString('192.0.2.15', $sheetXml);
        @unlink($xlsxPath);
    }

    /** @return array{CmdbObjectType, CmdbObject} */
    private function createCmdbReportFixture(): array
    {
        $location = Location::factory()->create(['name' => 'Main Office']);
        $sublocation = Location::factory()->create(['name' => 'Network Room', 'parent_id' => $location->id]);
        $department = Department::factory()->create(['name' => 'IT Services', 'location_id' => $location->id]);
        $subdepartment = Department::factory()->create(['name' => 'Networking', 'parent_id' => $department->id, 'location_id' => $location->id]);
        $creator = User::factory()->superuser()->create();
        $type = CmdbObjectType::create([
            'name' => 'Network Router',
            'icon' => 'fas fa-network-wired',
            'schema_definition' => [['name' => 'IP Address', 'type' => 'text']],
        ]);
        $object = CmdbObject::create([
            'name' => 'HQ Router 01',
            'type_id' => $type->id,
            'attributes' => ['IP Address' => '192.0.2.15'],
            'location_id' => $location->id,
            'sublocation_id' => $sublocation->id,
            'department_id' => $department->id,
            'subdepartment_id' => $subdepartment->id,
            'created_by' => $creator->id,
        ]);

        return [$type, $object];
    }
}
