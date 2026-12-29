<?php

namespace App\Http\Controllers;

use App\Models\CmdbObject;
use App\Models\CmdbObjectType;
use App\Models\Department;
use App\Models\Location;
use App\Models\User;
use App\Policies\CmdbPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CmdbVersionController extends Controller
{
    private function versions(CmdbObject $item): Builder
    {
        $query = DB::table('cmdb_versions')->where('object_id', $item->id);
        $sites = app(CmdbPolicy::class)->locationIds(auth()->user());
        if ($sites !== null) {
            $query->whereIn('site_id', $sites);
        }

        return $query;
    }

    /** @return array<string, mixed> */
    private function snapshot(CmdbObject $item, int $id): array
    {
        if ($id === 0) {
            return $item->configuration();
        }
        $entry = $this->versions($item)->find($id) ?? abort(404);

        return json_decode($entry->snapshot, true, flags: JSON_THROW_ON_ERROR);
    }

    public function index(Request $request, int $id): View
    {
        $item = CmdbObject::findOrFail($id);
        $versions = $this->versions($item)->orderByDesc('id')->get(['id', 'created_at', 'changed_by']);
        $authors = User::withTrashed()->whereKey($versions->pluck('changed_by')->filter()->unique()->all())->get()->keyBy('id');
        $before = $request->integer('before', $versions->first()?->id ?? 0);
        $after = $request->integer('after');
        $a = $this->snapshot($item, $before);
        $b = $this->snapshot($item, $after);
        $changes = [];
        foreach ($a as $field => $value) {
            if ($field === 'attributes' || $value === $b[$field]) {
                continue;
            }
            $label = match ($field) {
                'name', 'notes' => trans('general.'.$field),
                'type_id' => trans('cmdb.type'),
                'responsible_id' => trans('cmdb.owner'),
                default => trans('cmdb.'.$field),
            };
            $changes[] = [$label, $this->formatValue($field, $value), $this->formatValue($field, $b[$field])];
        }
        foreach (array_keys(($a['attributes'] ?? []) + ($b['attributes'] ?? [])) as $field) {
            $left = $a['attributes'][$field] ?? null;
            $right = $b['attributes'][$field] ?? null;
            if ($left !== $right) {
                $changes[] = [$field, $this->formatValue('attributes', $left), $this->formatValue('attributes', $right)];
            }
        }

        return view('cmdb.versions', compact('item', 'versions', 'authors', 'before', 'after', 'changes'));
    }

    private function formatValue(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        $label = match ($field) {
            'responsible_id' => User::find($value)?->display_name,
            'location_id', 'sublocation_id' => Location::find($value)?->name,
            'department_id', 'subdepartment_id' => Department::find($value)?->name,
            'type_id' => CmdbObjectType::find($value)?->name,
            'operational_status', 'criticality' => trans('cmdb.'.$value),
            default => is_scalar($value) && ! is_bool($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE),
        };

        return str_ends_with($field, '_id') ? trim($label.' #'.$value) : $label;
    }

    public function restore(int $id, int $version): RedirectResponse
    {
        abort_if($version < 1, 404);
        DB::transaction(function () use ($id, $version): void {
            $item = CmdbObject::lockForUpdate()->findOrFail($id);
            $this->authorize('cmdb.manage_service', $item);
            $data = $this->snapshot($item, $version);
            $type = CmdbObjectType::find($data['type_id']);
            if (! $type || ($data['responsible_id'] && ! User::find($data['responsible_id']))) {
                throw ValidationException::withMessages(['version' => trans('cmdb.invalid_version')]);
            }
            if ($type->is_service) {
                $this->authorize('cmdb.services');
            }
            if ($data['operational_status'] !== $item->operational_status) {
                $this->authorize('cmdb.status');
            }
            foreach (['location' => Location::class, 'department' => Department::class] as $key => $model) {
                $parent = $data[$key.'_id'];
                $child = $data['sub'.$key.'_id'];
                if (($parent && ! $model::find($parent)) || ($child && (! $parent || ! $model::where('parent_id', $parent)->find($child)))) {
                    throw ValidationException::withMessages(['version' => trans('cmdb.invalid_version')]);
                }
            }
            $item->fill($data)->save();
            $item->actionLogs()->create(['created_by' => auth()->id(), 'action_type' => 'update', 'note' => trans('cmdb.restore').' #'.$version]);
        });

        return redirect()->route('cmdb.objects.versions', $id)->with('success', trans('cmdb.restore'));
    }
}
