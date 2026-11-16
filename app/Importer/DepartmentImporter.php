<?php

namespace App\Importer;

use App\Models\Company;
use App\Models\Department;
use App\Models\Location;
use App\Models\User;

class DepartmentImporter extends ParentChildImporter
{
    protected string $parentNameColumn = 'parent_department';

    protected function handle($row): void
    {
        $this->item = [];
        if ($this->hasDuplicateImportKey($row)) {
            $this->setItemFromCsvIfPresent($row, 'name');
            $this->failRow(new Department, 'import_key', trans('general.importer.duplicate_import_key'));

            return;
        }
        foreach (['name', 'phone', 'fax', 'notes', 'tag_color'] as $field) {
            $this->setItemFromCsvIfPresent($row, $field);
        }

        foreach ([
            ['company_id', 'company', Company::class],
            ['location_id', 'location', Location::class],
        ] as [$itemKey, $csvKey, $modelClass]) {
            if ($this->csvRowHas($row, $csvKey)) {
                $name = trim((string) $this->findCsvMatch($row, $csvKey, ''));
                if ($name === '') {
                    $this->item[$itemKey] = null;
                } else {
                    $related = $modelClass::where('name', $name)->first();
                    if (! $related) {
                        $this->failRow(new Department, $csvKey, trans('general.importer.related_record_not_found', ['field' => $csvKey, 'value' => $name]));

                        return;
                    }
                    $this->item[$itemKey] = $related->id;
                }
            }
        }

        if ($this->csvRowHas($row, 'manager') || $this->csvRowHas($row, 'manager_username')) {
            $username = trim((string) $this->findCsvMatch($row, 'manager_username', ''));
            $managerName = trim((string) $this->findCsvMatch($row, 'manager', ''));
            $managerQuery = User::query();
            if ($username !== '') {
                $managerQuery->where('username', $username);
            } elseif ($managerName !== '') {
                $parts = preg_split('/\s+/', $managerName, 2);
                $managerQuery->where('first_name', $parts[0] ?? '')->where('last_name', $parts[1] ?? '');
            }
            $manager = ($username !== '' || $managerName !== '') ? $managerQuery->first() : null;
            if (($username !== '' || $managerName !== '') && ! $manager) {
                $this->failRow(new Department, 'manager_id', trans('general.importer.related_record_not_found', ['field' => 'manager', 'value' => $username ?: $managerName]));

                return;
            }
            $this->item['manager_id'] = $manager?->id;
        }

        if ($this->csvRowHas($row, 'parent_department') || $this->csvRowHas($row, 'parent_import_key')) {
            $parentImportKey = trim((string) $this->findCsvMatch($row, 'parent_import_key', ''));
            $parentName = $this->parentNameForRow($row, 'parent_department');
            if ($parentImportKey !== '' && empty($parentName)) {
                $this->failRow(new Department, 'parent_id', trans('general.importer.parent_key_not_found', ['key' => $parentImportKey]));

                return;
            }

            if ($parentName !== null) {
                $parentId = $this->parentIdFromImportKey($row, 'department');
                $parent = $parentId ? Department::find($parentId) : null;
                $parentQuery = Department::where('name', $parentName);
                if (array_key_exists('company_id', $this->item)) {
                    $this->item['company_id']
                        ? $parentQuery->where('company_id', $this->item['company_id'])
                        : $parentQuery->whereNull('company_id');
                }
                $parent ??= $parentQuery->first();
                if (! $parent) {
                    $this->failRow(new Department, 'parent_id', trans('general.importer.parent_not_found', ['parent' => $parentName]));

                    return;
                }
                $currentId = trim((string) $this->findCsvMatch($row, 'id', ''));
                $currentDepartment = $this->updating
                    ? ($currentId !== '' ? Department::find($currentId) : Department::where('name', $this->item['name'] ?? '')->first())
                    : null;
                $ancestor = $parent;
                while ($currentDepartment && $ancestor) {
                    if ($ancestor->id === $currentDepartment->id) {
                        $this->failRow(new Department, 'parent_id', trans('general.importer.parent_cycle'));

                        return;
                    }
                    $ancestor = $ancestor->parent;
                }
                $this->item['parent_id'] = $parent->id;
            } else {
                $this->item['parent_id'] = null;
            }
        }

        $this->saveDepartment($row);
    }

    private function saveDepartment(array $row): void
    {
        $name = trim((string) ($this->item['name'] ?? ''));
        $department = null;
        $id = trim((string) $this->findCsvMatch($row, 'id', ''));
        if ($id !== '') {
            $department = Department::find($id);
        }
        if (! $department) {
            $query = Department::where('name', $name);
            if (array_key_exists('company_id', $this->item)) {
                $this->item['company_id']
                    ? $query->where('company_id', $this->item['company_id'])
                    : $query->whereNull('company_id');
            }
            if (array_key_exists('location_id', $this->item)) {
                $this->item['location_id']
                    ? $query->where('location_id', $this->item['location_id'])
                    : $query->whereNull('location_id');
            }
            $department = $query->first();
        }

        if ($department && ! $this->updating) {
            $this->recordSkipped();
            $this->log('A matching Department '.$name.' already exists. Skipping.');

            return;
        }

        $isUpdate = (bool) $department;
        $department ??= new Department;
        if (! $isUpdate) {
            $this->item['created_by'] = $this->created_by;
        }

        $department->fill(collect($this->item)->only($department->getFillable())->toArray());
        if ($department->save()) {
            $isUpdate ? $this->recordUpdated() : $this->recordCreated();
            $key = trim((string) $this->findCsvMatch($row, 'import_key', ''));
            if ($key !== '') {
                $this->importRowsByKey[$key]['_department_id'] = (string) $department->id;
            }
            $this->log('Department '.$name.' '.($isUpdate ? 'updated' : 'created').' from CSV import.');

            return;
        }

        $this->recordErrored();
        $this->logError($department, 'Department "'.$name.'"');
    }

    private function failRow(Department $department, string $field, string $message): void
    {
        $department->name = $this->item['name'] ?? '';
        $department->getErrors()->add($field, $message);
        $this->recordErrored();
        $this->addErrorToBag($department, $field, $message);
        $this->log($message);
    }
}
