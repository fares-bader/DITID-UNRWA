<?php

namespace Tests\Feature\Importing\Api;

use App\Importer\DepartmentImporter;
use App\Models\Department;
use App\Models\Import;
use App\Models\User;
use Tests\Support\Importing\CleansUpImportFiles;
use Tests\Support\Importing\DepartmentsImportFileBuilder;
use Tests\TestCase;

class ImportDepartmentsTest extends TestCase
{
    use CleansUpImportFiles;

    public function test_parent_departments_are_imported_before_children_even_when_the_csv_rows_are_reversed(): void
    {
        $user = User::factory()->create();
        $file = new DepartmentsImportFileBuilder([
            [
                'name' => 'Child Department',
                'parent_department' => '',
                'import_key' => 'child',
                'parent_import_key' => 'root',
            ],
            [
                'name' => 'Root Department',
                'parent_department' => '',
                'import_key' => 'root',
                'parent_import_key' => '',
            ],
        ]);
        $filename = $file->saveToImportsDirectory();
        Import::factory()->create(['file_path' => $filename, 'created_by' => $user->id]);

        $importer = new DepartmentImporter(config('app.private_uploads').'/imports/'.$filename);
        $importer->setCreatedBy($user->id)
            ->setFieldMappings([])
            ->setCallbacks(fn () => null, fn () => null, fn () => null);
        $importer->import();

        $parent = Department::where('name', 'Root Department')->sole();
        $child = Department::where('name', 'Child Department')->sole();

        $this->assertSame($parent->id, $child->parent_id);
        $this->assertSame(['created' => 2, 'updated' => 0, 'skipped' => 0, 'errored' => 0], $importer->getTally());
    }
}
