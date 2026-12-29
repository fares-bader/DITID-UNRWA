<?php

namespace App\Http\Controllers;

use App\Actions\Cmdb\BuildPerformanceReportAction;
use App\Actions\Cmdb\ExportPerformanceReportAction;
use App\Helpers\CmdbXlsxWriter;
use App\Http\Requests\CmdbPerformanceRequest;
use App\Models\CmdbObject;
use App\Models\CmdbObjectType;
use App\Models\Department;
use App\Models\Location;
use App\Policies\CmdbPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CmdbReportsController extends Controller
{
    public function performance(CmdbPerformanceRequest $request, ?string $format = null): View|\Symfony\Component\HttpFoundation\Response
    {
        $filters = $request->validated() + ['from' => today()->subDays(29)->toDateString(), 'to' => today()->toDateString()];
        $report = BuildPerformanceReportAction::run($filters);
        if ($format !== null) {
            return ExportPerformanceReportAction::run($report, $format);
        }
        $allowed = app(CmdbPolicy::class)->locationIds($request->user());
        $locations = Location::when($allowed !== null, fn (Builder $query) => $query->whereKey($allowed))
            ->orderBy('name')->get(['id', 'name']);
        $types = CmdbObjectType::orderBy('name')->get(['id', 'name']);

        return view('cmdb.reports.performance', $report + compact('locations', 'types'));
    }

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $fieldNames = $this->fieldNames($filters['type_id'] === null ? null : (int) $filters['type_id']);
        $objects = $this->reportQuery($filters)
            ->with($this->reportRelations())
            ->orderBy('cmdb_objects.name')
            ->paginate(25)
            ->withQueryString();

        return view('cmdb.reports.index', [
            'filters' => $filters,
            'types' => CmdbObjectType::query()->orderBy('name')->get(['id', 'name']),
            'locations' => app(\App\Policies\CmdbPolicy::class)->locationsForForm($request->user()),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name', 'parent_id']),
            'fieldNames' => $fieldNames,
            'objects' => $objects,
        ]);
    }

    public function export(Request $request, CmdbXlsxWriter $writer): BinaryFileResponse
    {
        $filters = $this->filters($request);
        $fieldNames = $this->fieldNames($filters['type_id'] === null ? null : (int) $filters['type_id']);
        $headers = $this->reportHeaders($fieldNames);
        $query = $this->reportQuery($filters)
            ->with($this->reportRelations())
            ->orderBy('cmdb_objects.id');

        return $writer->download(
            trans('general.cmdb_report_export_filename'),
            $headers,
            function (callable $appendRow) use ($query, $fieldNames): void {
                $query->chunkById(500, function ($objects) use ($appendRow, $fieldNames): void {
                    foreach ($objects as $object) {
                        $appendRow($this->reportRow($object, $fieldNames));
                    }
                }, 'cmdb_objects.id', 'id');
            }
        );
    }

    /** @return array{type_id: mixed, location_id: mixed, sublocation_id: mixed, department_id: mixed, subdepartment_id: mixed} */
    private function filters(Request $request): array
    {
        return array_merge([
            'type_id' => null,
            'location_id' => null,
            'sublocation_id' => null,
            'department_id' => null,
            'subdepartment_id' => null,
        ], $request->validate([
            'type_id' => 'nullable|integer|exists:cmdb_object_types,id',
            'location_id' => 'nullable|integer|exists:locations,id',
            'sublocation_id' => 'nullable|integer|exists:locations,id',
            'department_id' => 'nullable|integer|exists:departments,id',
            'subdepartment_id' => 'nullable|integer|exists:departments,id',
        ]));
    }

    /** @param array{type_id: mixed, location_id: mixed, sublocation_id: mixed, department_id: mixed, subdepartment_id: mixed} $filters */
    private function reportQuery(array $filters): Builder
    {
        $query = CmdbObject::query();

        foreach (['type_id', 'location_id', 'sublocation_id', 'department_id', 'subdepartment_id'] as $filter) {
            if ($filters[$filter] !== null && $filters[$filter] !== '') {
                $query->where('cmdb_objects.'.$filter, $filters[$filter]);
            }
        }

        return $query;
    }

    /** @return list<string> */
    private function fieldNames(?int $typeId): array
    {
        $types = $typeId === null
            ? CmdbObjectType::query()->orderBy('name')->get(['id', 'schema_definition'])
            : CmdbObjectType::query()->whereKey($typeId)->get(['id', 'schema_definition']);
        $fieldNames = [];

        foreach ($types as $type) {
            foreach ($type->schema_definition ?? [] as $field) {
                $name = is_array($field) ? trim((string) ($field['name'] ?? '')) : trim((string) $field);
                if ($name !== '') {
                    $fieldNames[$name] = $name;
                }
            }
        }

        $fieldNames = array_values($fieldNames);
        sort($fieldNames, SORT_NATURAL | SORT_FLAG_CASE);

        return $fieldNames;
    }

    /** @return list<string> */
    private function reportRelations(): array
    {
        return [
            'type:id,name',
            'responsible:id,first_name,last_name,display_name,username',
            'location:id,name',
            'sublocation:id,name,parent_id',
            'department:id,name',
            'subdepartment:id,name,parent_id',
            'creator:id,first_name,last_name,display_name,username',
            'assets:id,asset_tag,name',
        ];
    }

    /** @param list<string> $fieldNames
     * @return list<string>
     */
    private function reportHeaders(array $fieldNames): array
    {
        return array_merge([
            trans('general.cmdb_report_item_id'),
            trans('general.cmdb_report_item_name'),
            trans('general.cmdb_report_type'),
            trans('cmdb.operational_status'), trans('cmdb.criticality'), trans('cmdb.owner'),
            trans('general.cmdb_location'),
            trans('general.cmdb_sublocation'),
            trans('general.cmdb_department'),
            trans('general.cmdb_subdepartment'),
            trans('general.cmdb_report_linked_assets'),
            trans('general.cmdb_report_notes'),
            trans('general.cmdb_report_created_by'),
            trans('general.cmdb_report_created_at'),
        ], $fieldNames);
    }

    /** @param list<string> $fieldNames
     * @return list<int|string>
     */
    private function reportRow(CmdbObject $object, array $fieldNames): array
    {
        $creator = $object->creator;
        $creatorName = $creator?->display_name ?: trim(($creator?->first_name ?? '').' '.($creator?->last_name ?? ''));
        $assetTags = $object->assets->map(fn ($asset): string => (string) ($asset->asset_tag ?: $asset->name))->filter()->implode(', ');
        $row = [
            (int) $object->id,
            (string) $object->name,
            (string) ($object->type?->name ?? ''),
            trans('cmdb.'.($object->operational_status ?: 'unknown')), trans('cmdb.'.($object->criticality ?: 'unknown')),
            (string) $object->responsible?->display_name,
            (string) ($object->location?->name ?? ''),
            (string) ($object->sublocation?->name ?? ''),
            (string) ($object->department?->name ?? ''),
            (string) ($object->subdepartment?->name ?? ''),
            $assetTags,
            (string) ($object->notes ?? ''),
            (string) ($creatorName !== '' ? $creatorName : ($creator?->username ?? '')),
            $object->created_at?->format('Y-m-d H:i:s') ?? '',
        ];

        foreach ($fieldNames as $fieldName) {
            $row[] = $this->fieldValue($object->attributes[$fieldName] ?? '');
        }

        return $row;
    }

    private function fieldValue(mixed $value): string|int|float
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }
        if (is_bool($value)) {
            return $value ? trans('general.yes') : trans('general.no');
        }
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        }

        return (string) ($value ?? '');
    }
}
