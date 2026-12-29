<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCmdbRelationshipRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class CmdbRelationshipController extends Controller
{
    public function index(): View
    {
        $types = DB::table('cmdb_relationship_types')->orderBy('id')->get();
        $counts = DB::table('cmdb_object_relations')->groupBy('relationship_type_id')
            ->selectRaw('relationship_type_id, COUNT(*) AS total')->pluck('total', 'relationship_type_id');

        return view('cmdb.relationships', compact('types', 'counts'));
    }

    public function store(SaveCmdbRelationshipRequest $request): RedirectResponse
    {
        DB::table('cmdb_relationship_types')->insert($request->validated());

        return back()->with('success', trans('cmdb.saved'));
    }

    public function update(SaveCmdbRelationshipRequest $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id): void {
            $type = DB::table('cmdb_relationship_types')->where('id', $id);
            $type->lockForUpdate()->first() ?? abort(404);
            $type->update($request->validated());
            DB::table('cmdb_object_relations')->where('relationship_type_id', $id)
                ->update(['relation_type' => $request->validated('name')]);
        });

        return back()->with('success', trans('cmdb.saved'));
    }

    public function destroy(int $id): RedirectResponse
    {
        return DB::transaction(function () use ($id): RedirectResponse {
            $type = DB::table('cmdb_relationship_types')->where('id', $id);
            $type->lockForUpdate()->first() ?? abort(404);
            if (DB::table('cmdb_object_relations')->where('relationship_type_id', $id)->exists()) {
                return back()->with('error', trans('cmdb.in_use'));
            }
            $type->delete();

            return back()->with('success', trans('cmdb.removed'));
        });
    }
}
