<?php

namespace App\Http\Controllers;

use App\Actions\Cmdb\AnalyzeImpactAction;
use App\Actions\Cmdb\BuildInfrastructureMapAction;
use App\Http\Requests\LinkCmdbObjectsRequest;
use App\Http\Requests\SaveCmdbObjectRequest;
use App\Http\Requests\UpdateCmdbStatusRequest;
use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\CmdbObject;
use App\Models\CmdbObjectType;
use App\Models\Department;
use App\Models\User;
use App\Policies\CmdbPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CmdbController extends Controller
{
    public function indexTypes()
    {
        $user = Auth::user();

        $types = CmdbObjectType::withCount('objects')->orderBy('created_at', 'desc')->get();

        return view('cmdb.types.index', compact('types'));
    }

    public function showType($id)
    {
        $type = CmdbObjectType::withCount('objects')->with([
            'defaultLocation',
            'defaultSublocation',
            'defaultDepartment',
            'defaultSubdepartment',
        ])->findOrFail($id);
        if (! app(CmdbPolicy::class)->location(Auth::user(), $type->default_sublocation_id ?: $type->default_location_id)) {
            $type->setRelation('defaultLocation', null)->setRelation('defaultSublocation', null);
        }
        $typeObjects = $type->objects()->with('type')->orderBy('name')->paginate(10);

        return view('cmdb.types.show', compact('type', 'typeObjects'));
    }

    public function createType()
    {
        $user = Auth::user();

        return view('cmdb.types.create', $this->hierarchyOptions());
    }

    public function storeType(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|string|max:255|unique:cmdb_object_types',
            'icon' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'default_location_id' => 'nullable|integer|exists:locations,id',
            'default_sublocation_id' => 'nullable|integer|exists:locations,id',
            'default_department_id' => 'nullable|integer|exists:departments,id',
            'default_subdepartment_id' => 'nullable|integer|exists:departments,id',
            'field_name' => 'required|array',
            'field_type' => 'required|array',
        ]);

        $this->validateTypeDefaults($request);

        $schema = [];
        foreach ($request->field_name as $index => $fieldName) {
            if (! empty($fieldName)) {
                $schema[] = [
                    'name' => $fieldName,
                    'type' => $request->field_type[$index] ?? 'text',
                ];
            }
        }

        CmdbObjectType::create([
            'name' => $request->name,
            'icon' => $request->icon ?: 'fas fa-server',
            'description' => $request->description,
            'schema_definition' => $schema,
            'is_service' => $request->boolean('is_service'),
            'default_location_id' => $request->input('default_location_id') ?: null,
            'default_sublocation_id' => $request->input('default_sublocation_id') ?: null,
            'default_department_id' => $request->input('default_department_id') ?: null,
            'default_subdepartment_id' => $request->input('default_subdepartment_id') ?: null,
        ]);

        return redirect()->route('cmdb.types.index')->with('success', trans('general.cmdb_type_added'));
    }

    public function editType($id)
    {
        $user = Auth::user();
        $type = CmdbObjectType::findOrFail($id);
        $this->authorizeTypeChange($type);

        return view('cmdb.types.create', array_merge($this->hierarchyOptions(), compact('type')));
    }

    public function updateType(Request $request, $id)
    {
        $user = Auth::user();
        $type = CmdbObjectType::findOrFail($id);
        $this->authorizeTypeChange($type);

        $request->validate([
            'name' => 'required|string|max:255|unique:cmdb_object_types,name,'.$type->id,
            'icon' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'default_location_id' => 'nullable|integer|exists:locations,id',
            'default_sublocation_id' => 'nullable|integer|exists:locations,id',
            'default_department_id' => 'nullable|integer|exists:departments,id',
            'default_subdepartment_id' => 'nullable|integer|exists:departments,id',
            'field_name' => 'nullable|array',
            'field_type' => 'nullable|array',
        ]);

        $this->validateTypeDefaults($request);

        $schema = [];
        if ($request->has('field_name')) {
            foreach ($request->field_name as $index => $fieldName) {
                if (! empty($fieldName)) {
                    $schema[] = [
                        'name' => $fieldName,
                        'type' => $request->field_type[$index] ?? 'text',
                    ];
                }
            }
        }

        $type->update([
            'name' => $request->name,
            'icon' => $request->icon ?: 'fas fa-server',
            'description' => $request->description,
            'schema_definition' => $schema,
            'is_service' => $request->boolean('is_service'),
            'default_location_id' => $request->input('default_location_id') ?: null,
            'default_sublocation_id' => $request->input('default_sublocation_id') ?: null,
            'default_department_id' => $request->input('default_department_id') ?: null,
            'default_subdepartment_id' => $request->input('default_subdepartment_id') ?: null,
        ]);

        return redirect()->route('cmdb.types.index')->with('success', trans('general.cmdb_type_edited'));
    }

    public function destroyType($id)
    {
        $user = Auth::user();
        $type = CmdbObjectType::withCount(['objects' => fn (Builder $items) => $items->withoutGlobalScope('cmdb_locations')->withTrashed()])->findOrFail($id);

        $this->authorizeTypeChange($type);
        if ($type->objects_count > 0) {
            return redirect()->back()->with('error', trans('general.cmdb_type_in_use', ['count' => $type->objects_count]));
        }

        $type->delete();

        return redirect()->route('cmdb.types.index')->with('success', trans('general.cmdb_type_removed'));
    }

    private function validateTypeDefaults(Request $request): void
    {
        if ($request->boolean('is_service')) {
            $this->authorize('cmdb.services');
        }
        $defaultSite = $request->integer('default_sublocation_id') ?: $request->integer('default_location_id');
        if ($defaultSite && ! app(CmdbPolicy::class)->location($request->user(), $defaultSite)) {
            throw ValidationException::withMessages(['default_location_id' => trans('cmdb.outside')]);
        }
        $this->validateHierarchy($request, 'default_location_id', 'default_sublocation_id', 'locations');
        $this->validateHierarchy($request, 'default_department_id', 'default_subdepartment_id', 'departments');
    }

    private function authorizeTypeChange(CmdbObjectType $type): void
    {
        if ($type->is_service) {
            $this->authorize('cmdb.services');
        }
        $site = $type->default_sublocation_id ?: $type->default_location_id;
        if ($site) {
            abort_unless(app(CmdbPolicy::class)->location(Auth::user(), $site), 403);
        }
    }

    private function filteredItems(string $filter): Builder
    {
        $items = CmdbObject::query();
        if (isset(CmdbObject::STATUS_COLORS[$filter])) {
            return $items->where('operational_status', $filter);
        }

        return match ($filter) {
            'critical_services' => $items->where('criticality', 'critical')->whereHas('type', fn (Builder $types) => $types->where('is_service', true)),
            'unowned' => $items->doesntHave('responsible'),
            'isolated' => $items->whereNotIn('id', DB::table('cmdb_object_relations')->select('parent_id')->whereIn('child_id', CmdbObject::select('id')))
                ->whereNotIn('id', DB::table('cmdb_object_relations')->select('child_id')->whereIn('parent_id', CmdbObject::select('id'))),
            'unknown' => $items->whereNull('operational_status'),
            default => $items,
        };
    }

    public function dashboard(): View
    {
        $states = CmdbObject::query()->selectRaw('operational_status, COUNT(*) AS total')->groupBy('operational_status')->pluck('total', 'operational_status');
        $counts = ['total' => $states->sum()];
        foreach (array_keys(CmdbObject::STATUS_COLORS) as $status) {
            $counts[$status] = (int) $states->get($status, 0);
        }
        $counts['unknown'] = (int) $states->get('', 0);
        foreach (['critical_services', 'isolated', 'unowned'] as $filter) {
            $counts[$filter] = $this->filteredItems($filter)->count();
        }
        $groups = [
            'type' => CmdbObject::selectRaw('type_id, COUNT(*) AS total')->groupBy('type_id')->with('type:id,name')
                ->orderByDesc('total')->get()->map(fn (CmdbObject $row): array => ['id' => $row->type_id, 'name' => $row->type?->name, 'total' => $row->total]),
            'site' => CmdbObject::selectRaw('COALESCE(sublocation_id, location_id) AS location_id, COUNT(*) AS total')
                ->groupByRaw('COALESCE(sublocation_id, location_id)')->with('location:id,name')->orderByDesc('total')->get()
                ->map(fn (CmdbObject $row): array => ['id' => $row->location_id ?? 0, 'name' => $row->location?->name, 'total' => $row->total]),
        ];
        $issues = CmdbObject::whereIn('operational_status', ['down', 'degraded', 'maintenance'])
            ->with('responsible')->latest('updated_at')->limit(8)->get();
        $changes = Actionlog::where('item_type', CmdbObject::class)->whereIn('item_id', CmdbObject::select('id'))
            ->with(['item', 'adminuser'])->latest()->orderByDesc('id')->limit(8)->get();

        return view('cmdb.dashboard', compact('counts', 'groups', 'issues', 'changes'));
    }

    public function impact(int $id): View
    {
        $origin = CmdbObject::findOrFail($id);
        $graph = AnalyzeImpactAction::run($this->relationshipTypes(), $origin);
        $affected = $graph['nodes']->skip(1);

        $affectedAssets = CmdbObject::whereKey($affected->where('assets', '>', 0)->pluck('id')->all())
            ->with('assets:id,asset_tag,name')->get(['id'])->pluck('assets', 'id');

        return view('cmdb.impact', compact('origin', 'graph', 'affected', 'affectedAssets'));
    }

    public function indexObjects(Request $request): View
    {
        $search = $request->string('q')->trim()->limit(191, '')->toString();
        $archived = $request->boolean('archived');
        if ($archived) {
            $this->authorize('cmdb.delete');
        }
        $relationshipTypes = $this->relationshipTypes();
        $filter = $request->string('filter')->toString();
        $objects = $this->filteredItems($filter)
            ->when($request->filled('type'), fn (Builder $query) => $query->where('type_id', $request->integer('type')))
            ->when($request->filled('site'), fn (Builder $query) => $query->whereRaw('COALESCE(sublocation_id, location_id, 0) = ?', [$request->integer('site')]))
            ->when($archived, fn (Builder $query) => $query->onlyTrashed())->with(['type', 'responsible', 'assets.model', 'relatedObjects', 'incomingRelations', 'files.uploader', 'location', 'sublocation', 'department', 'subdepartment'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function (Builder $match) use ($like): void {
                    $match->where('name', 'like', $like)->orWhere('attributes', 'like', $like)->orWhere('id', 'like', $like);
                    foreach (['type', 'location', 'sublocation', 'department', 'subdepartment'] as $relation) {
                        $match->orWhereHas($relation, fn (Builder $related) => $related->where('name', 'like', $like));
                    }
                    $match->orWhereHas('assets', fn (Builder $assets) => $assets->where('asset_tag', 'like', $like));
                });
            })->latest()->orderByDesc('id')->paginate(25)->withQueryString();

        return view('cmdb.objects.index', compact('objects', 'search', 'archived', 'relationshipTypes', 'filter'));
    }

    public function showObject(int $id): View
    {
        $object = CmdbObject::with([
            'type',
            'creator',
            'responsible',
            'location',
            'sublocation',
            'department',
            'subdepartment',
            'assets.model.manufacturer',
            'assets.model.category',
            'assets.status',
            'assets.location',
            'assets.defaultLoc',
            'assets.assignedTo',
            'relatedObjects.type',
            'incomingRelations.type',
            'files.uploader',
        ])->findOrFail($id);
        $object->loadCount('actionLogs');
        $activityLogs = $object->actionLogs()->with('adminuser')->paginate(10);

        $relationshipTypes = $this->relationshipTypes();
        $graph = Auth::user()->can('cmdb.map.view') ? BuildInfrastructureMapAction::run($relationshipTypes, $object) : null;
        $services = $object->relatedObjects->merge($object->incomingRelations)->filter(fn (CmdbObject $item): bool => (bool) $item->type?->is_service);
        $assets = $object->assets->filter(fn (\App\Models\Asset $asset): bool => Auth::user()->can('update', $asset));
        $assets->load('maintenances');
        $maintenances = $assets->flatMap->maintenances->sortByDesc('start_date');

        return view('cmdb.objects.show', compact('object', 'activityLogs', 'relationshipTypes', 'graph', 'services', 'maintenances'));
    }

    private function relationshipTypes(): Collection
    {
        return DB::table('cmdb_relationship_types')->orderBy('id')->get()->keyBy('id');
    }

    public function map(Request $request): View
    {
        $graph = BuildInfrastructureMapAction::run($this->relationshipTypes());
        $graph['focus'] = $request->integer('focus') ?: null;

        return view('cmdb.map', compact('graph'));
    }

    public function createObject(Request $request): View
    {
        $object = new CmdbObject;
        $source = null;
        if ($request->filled('asset_id')) {
            $this->authorize('cmdb.relationships');
            $source = Asset::forCmdb()->with(['location', 'defaultLoc', 'assignedTo', 'model.manufacturer', 'model.category', 'status'])->findOrFail($request->integer('asset_id'));
            $this->authorize('cmdb.use_asset', $source);
            $object->name = $source->name ?: ($source->asset_tag ?: $source->model?->name);
            $site = $source->location ?: $source->defaultLoc;
            $object->location_id = $site?->parent_id ?: $site?->id;
            $object->sublocation_id = $site?->parent_id ? $site->id : null;
        }

        return $this->objectForm($object, $source);
    }

    public function editObject(int $id): View
    {
        return $this->objectForm(CmdbObject::findOrFail($id));
    }

    private function objectForm(CmdbObject $object, ?Asset $source = null): View
    {
        $this->authorize('cmdb.manage_service', $object);
        $types = CmdbObjectType::when(! Auth::user()->can('cmdb.services'), fn (Builder $query) => $query->where('is_service', false))->orderBy('name')->get();
        foreach ($types as $type) {
            if (! app(CmdbPolicy::class)->location(Auth::user(), $type->default_sublocation_id ?: $type->default_location_id)) {
                $type->default_location_id = $type->default_sublocation_id = null;
            }
        }
        $people = User::orderBy('first_name')->orderBy('last_name')->get(['id', 'username', 'first_name', 'last_name', 'display_name']);

        return view('cmdb.objects.create', compact('object', 'types', 'people', 'source') + $this->hierarchyOptions());
    }

    public function storeObject(SaveCmdbObjectRequest $request): RedirectResponse
    {
        $object = new CmdbObject(['created_by' => Auth::id()]);
        DB::transaction(function () use ($request, $object): void {
            if ($request->filled('asset_id')) {
                $this->authorize('cmdb.relationships');
                $source = Asset::forCmdb()->lockForUpdate()->findOrFail($request->integer('asset_id'));
                $this->authorize('cmdb.use_asset', $source);
            }
            $this->saveObject($request, $object);
            if (isset($source)) {
                $object->assets()->attach($source->id);
                $this->logCmdbAction($object, 'update', trans('general.cmdb_assets_added'));
            }
        });
        if ($request->filled('asset_id')) {
            return redirect()->route('cmdb.objects.show', $object)->with('success', trans('general.cmdb_item_added'));
        }

        return redirect()->route('cmdb.objects.index')->with('success', trans('general.cmdb_item_added'));
    }

    public function updateObject(SaveCmdbObjectRequest $request, int $id): RedirectResponse
    {
        $object = DB::transaction(function () use ($id, $request): CmdbObject {
            $object = CmdbObject::lockForUpdate()->findOrFail($id);
            $this->saveObject($request, $object);

            return $object;
        });

        return redirect()->route('cmdb.objects.show', $object)->with('success', trans('cmdb.saved'));
    }

    public function updateStatus(UpdateCmdbStatusRequest $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($id, $request): void {
            $object = CmdbObject::lockForUpdate()->findOrFail($id);
            $this->authorize('cmdb.manage_service', $object);
            $object->update($request->validated());
            $this->logCmdbAction($object, 'update', trans('cmdb.status_change').' · '.trans('cmdb.'.($object->operational_status ?: 'unknown')));
        });

        return back()->with('success', trans('cmdb.saved'));
    }

    private function saveObject(SaveCmdbObjectRequest $request, CmdbObject $object): void
    {
        $this->validateHierarchy($request, 'location_id', 'sublocation_id', 'locations');
        $this->validateHierarchy($request, 'department_id', 'subdepartment_id', 'departments');
        $creating = ! $object->exists;
        $data = $request->safe()->except(['dynamic_fields', 'asset_id']);
        $this->authorize('cmdb.manage_service', $object);
        if (CmdbObjectType::findOrFail($data['type_id'])->is_service) {
            $this->authorize('cmdb.services');
        }
        if (! $request->user()->can('cmdb.status')) {
            unset($data['operational_status']);
        }
        $site = $data['sublocation_id'] ?? $data['location_id'] ?? null;
        if (! app(CmdbPolicy::class)->location($request->user(), $site)) {
            throw ValidationException::withMessages(['location_id' => trans('cmdb.outside')]);
        }
        $data['attributes'] = array_replace($object->attributes ?? [], $request->validated('dynamic_fields') ?? []);
        foreach (['sublocation_id', 'subdepartment_id'] as $field) {
            $data[$field] ??= null;
        }
        if (isset($data['responsible_id'])) {
            User::findOrFail($data['responsible_id']);
        }
        $object->fill($data)->save();
        $this->logCmdbAction($object, $creating ? 'create' : 'update', trans($creating ? 'general.cmdb_item_added' : 'cmdb.saved'));
    }

    public function archiveObject(int $id): RedirectResponse
    {
        $object = CmdbObject::findOrFail($id);
        $this->authorize('cmdb.manage_service', $object);
        $object->delete();
        $this->logCmdbAction($object, 'delete', trans('cmdb.archived'));

        return redirect()->route('cmdb.objects.index')->with('success', trans('cmdb.archived'));
    }

    public function restoreObject(int $id): RedirectResponse
    {
        $object = CmdbObject::onlyTrashed()->findOrFail($id);
        $this->authorize('cmdb.manage_service', $object);
        $object->restore();
        $this->logCmdbAction($object, 'restore', trans('general.restore'));

        return redirect()->route('cmdb.objects.show', $object)->with('success', trans('cmdb.saved'));
    }

    /**
     * @return array{locations: \Illuminate\Support\Collection, departments: \Illuminate\Support\Collection}
     */
    private function hierarchyOptions(): array
    {
        return [
            'locations' => app(CmdbPolicy::class)->locationsForForm(Auth::user()),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name', 'parent_id']),
        ];
    }

    private function validateHierarchy(Request $request, string $parentField, string $childField, string $table): void
    {
        if (! $request->filled($childField)) {
            return;
        }

        $isChildOfSelectedParent = $request->filled($parentField)
            && DB::table($table)
                ->where('id', $request->input($childField))
                ->where('parent_id', $request->input($parentField))
                ->exists();

        if (! $isChildOfSelectedParent) {
            throw ValidationException::withMessages([
                $childField => trans('general.cmdb_subitem_parent_mismatch'),
            ]);
        }
    }

    public function linkAsset(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'object_id' => 'required|integer|exists:cmdb_objects,id,deleted_at,NULL',
            'asset_ids' => 'required|array',
            'asset_ids.*' => 'required|integer|distinct|exists:assets,id,deleted_at,NULL',
        ]);

        $object = \App\Models\CmdbObject::findOrFail($request->object_id);

        $assets = Asset::forCmdb()->whereKey($request->asset_ids)->get();
        abort_unless($assets->count() === count($request->asset_ids), 403);
        foreach ($assets as $asset) {
            $this->authorize('cmdb.use_asset', $asset);
        }
        $object->assets()->syncWithoutDetaching($assets->modelKeys());

        // توثيق ربط الأجهزة
        $this->logCmdbAction($object, 'update', 'Linked '.count($request->asset_ids).' physical asset(s)');

        return redirect()->back()->with('success', trans('general.cmdb_assets_added'));
    }

    public function unlinkAsset(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'object_id' => 'required|integer|exists:cmdb_objects,id,deleted_at,NULL',
            'asset_id' => 'required|integer|exists:assets,id',
        ]);

        $object = \App\Models\CmdbObject::findOrFail($request->object_id);

        $asset = $object->assets()->whereKey($request->asset_id)->firstOrFail();
        $this->authorize('cmdb.use_asset', $asset);
        $object->assets()->detach($request->asset_id);

        // توثيق فك ارتباط الجهاز
        $this->logCmdbAction($object, 'update', 'Unlinked physical asset (ID: '.$request->asset_id.')');

        return redirect()->back()->with('success', trans('general.cmdb_asset_removed'));
    }

    public function linkObject(LinkCmdbObjectsRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $type = DB::table('cmdb_relationship_types')->where('id', $request->integer('relationship_type_id'))->lockForUpdate()->first() ?? abort(404);
            $parent = CmdbObject::lockForUpdate()->findOrFail($request->integer('parent_id'));
            $links = [];
            foreach ($request->validated('child_ids') as $childId) {
                if ((int) $childId === (int) $parent->id) {
                    throw ValidationException::withMessages(['child_ids' => trans('cmdb.self')]);
                }
                $links[$childId] = ['relationship_type_id' => $type->id, 'relation_type' => $type->name];
            }
            abort_unless(CmdbObject::whereKey(array_keys($links))->count() === count($links), 403);
            $parent->relatedObjects()->syncWithoutDetaching($links);
            $this->logCmdbAction($parent, 'update', $type->name.' · '.implode(', ', array_keys($links)));
        });

        return back()->with('success', trans('general.cmdb_relation_added'));
    }

    public function unlinkObject(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'parent_id' => 'required|integer|exists:cmdb_objects,id,deleted_at,NULL',
            'child_id' => 'required|integer|exists:cmdb_objects,id,deleted_at,NULL',
        ]);

        $parent = \App\Models\CmdbObject::findOrFail($request->parent_id);
        $parent->relatedObjects()->whereKey($request->child_id)->firstOrFail();
        $parent->relatedObjects()->detach($request->child_id);

        // توثيق فك ارتباط الإعدادات
        $this->logCmdbAction($parent, 'update', 'Removed configuration dependency (ID: '.$request->child_id.')');

        return redirect()->back()->with('success', trans('general.cmdb_relation_removed'));
    }

    public function uploadFile(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'object_id' => 'required|integer|exists:cmdb_objects,id,deleted_at,NULL',
            'file' => 'required|file|max:10240',
            'notes' => 'nullable|string',
        ]);

        $object = CmdbObject::findOrFail($request->object_id);
        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();

        $filename = 'cmdb_'.time().'_'.uniqid().'.'.$extension;
        $file->storeAs('private_uploads/cmdb', $filename);

        \App\Models\CmdbFile::create([
            'cmdb_object_id' => $request->object_id,
            'filename' => $filename,
            'original_name' => $originalName,
            'extension' => $extension,
            'notes' => $request->notes,
            'created_by' => $user->id,
        ]);

        // توثيق رفع الملف
        $this->logCmdbAction($object, 'uploaded', 'Uploaded file: '.$originalName);

        return redirect()->back()->with('success', trans('general.cmdb_file_added'));
    }

    public function downloadFile($id)
    {
        $user = Auth::user();

        $cmdbFile = \App\Models\CmdbFile::whereHas('object')->findOrFail($id);
        $path = storage_path('app/private_uploads/cmdb/'.$cmdbFile->filename);

        if (! file_exists($path)) {
            return redirect()->back()->with('error', trans('general.cmdb_file_missing'));
        }

        // توثيق تنزيل الملف (اختياري ولكنه ممتاز أمنياً)
        $this->logCmdbAction($cmdbFile->object, 'update', 'Downloaded file: '.$cmdbFile->original_name);

        return response()->download($path, $cmdbFile->original_name);
    }

    public function deleteFile(Request $request)
    {
        $user = Auth::user();

        $cmdbFile = \App\Models\CmdbFile::whereHas('object')->findOrFail($request->file_id);
        $path = storage_path('app/private_uploads/cmdb/'.$cmdbFile->filename);

        if (file_exists($path)) {
            unlink($path);
        }

        // نحفظ بيانات العنصر قبل حذف الملف لكي نتمكن من توثيق العملية
        $object = $cmdbFile->object;
        $fileName = $cmdbFile->original_name;

        $cmdbFile->delete();

        // توثيق حذف الملف
        $this->logCmdbAction($object, 'deleted', 'Deleted file: '.$fileName);

        return redirect()->back()->with('success', trans('general.cmdb_file_removed'));
    }

    // =========================================================================
    // الدالة السرية الخاصة بتسجيل حركات المراقبة (Audit Log Engine)
    // =========================================================================
    private function logCmdbAction($cmdbObj, $actionType, $note = null)
    {
        if (! $cmdbObj) {
            return;
        }

        $log = new \App\Models\Actionlog;
        $log->item_type = \App\Models\CmdbObject::class;
        $log->item_id = $cmdbObj->id;
        $log->created_by = Auth::id();
        $log->action_type = $actionType; // 'create', 'update', 'uploaded', 'deleted'
        $log->note = $note;
        $log->save();
    }
}
