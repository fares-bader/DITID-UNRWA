<?php

namespace App\Http\Controllers;

use App\Actions\Cmdb\NotifyCmdbOwnersAction;
use App\Http\Requests\SaveCmdbIncidentRequest;
use App\Models\CmdbObject;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CmdbIncidentController extends Controller
{
    public function index(Request $request, ?int $id = null): View
    {
        $item = $id ? CmdbObject::findOrFail($id) : null;
        $state = $request->string('state')->toString();
        $query = DB::table('cmdb_incidents')->whereIn('object_id', CmdbObject::select('id'));
        $editing = null;
        $people = collect();
        if ($item) {
            $query->where('object_id', $item->id);
            if ($request->user()->can('cmdb.incidents') && $request->user()->can('cmdb.manage_service', $item)) {
                $people = User::orderBy('first_name')->orderBy('last_name')->get(['id', 'username', 'first_name', 'last_name', 'display_name']);
                if ($request->filled('edit')) {
                    $editing = (clone $query)->whereNull('ended_at')->find($request->integer('edit')) ?? abort(404);
                }
            }
        }
        $open = (clone $query)->whereNull('ended_at')->count();
        if ($state === 'active') {
            $query->whereNull('ended_at');
        } elseif ($state === 'resolved') {
            $query->whereNotNull('ended_at');
        }
        $incidents = $query->orderByDesc('started_at')->orderByDesc('id')->paginate(20)->withQueryString();
        $items = CmdbObject::whereKey($incidents->pluck('object_id')->all())->with('type')->get()->keyBy('id');
        $handlers = User::withTrashed()->whereKey($incidents->pluck('assigned_to')->filter()->all())->get()->keyBy('id');
        foreach ($incidents as $incident) {
            $incident->minutes = (int) Carbon::parse($incident->started_at)->diffInMinutes($incident->ended_at ?: now());
        }

        return view('cmdb.incidents', compact('item', 'people', 'items', 'handlers', 'incidents', 'open', 'state', 'editing'));
    }

    public function save(SaveCmdbIncidentRequest $request, int $id, ?int $incident = null): RedirectResponse
    {
        $reference = DB::transaction(function () use ($request, $id, $incident): int {
            $item = CmdbObject::lockForUpdate()->findOrFail($id);
            $this->authorize('cmdb.manage_service', $item);
            $data = $request->validated();
            if (isset($data['assigned_to'])) {
                User::findOrFail($data['assigned_to']);
            }
            $data['updated_at'] = now();
            $data['started_at'] = Carbon::parse($data['started_at']);
            $data['ended_at'] = isset($data['ended_at']) ? Carbon::parse($data['ended_at']) : null;
            $data['closed_by'] = $data['ended_at'] ? $request->user()->id : null;
            $rows = DB::table('cmdb_incidents')->where('object_id', $id);
            $active = (clone $rows)->whereNull('ended_at');
            if ($incident !== null) {
                $existing = (clone $rows)->lockForUpdate()->find($incident) ?? abort(404);
                if ($existing->ended_at) {
                    throw ValidationException::withMessages(['ended_at' => trans('cmdb.already_closed')]);
                }
                $rows->where('id', $incident)->update($data);
                if ($data['ended_at'] && ! $active->exists()) {
                    $item->endOutage();
                }
            } else {
                $first = ! $active->exists();
                $incident = DB::table('cmdb_incidents')->insertGetId($data + [
                    'object_id' => $id, 'created_at' => now(), 'created_by' => $request->user()->id,
                ]);
                if (! $data['ended_at'] && $first) {
                    if ($item->operational_status === 'down') {
                        NotifyCmdbOwnersAction::run($item, 'outage');
                    }
                    $item->beginOutage();
                }
            }
            $item->actionLogs()->create(['created_by' => $request->user()->id, 'action_type' => 'update',
                'note' => 'INC-'.str_pad((string) $incident, 6, '0', STR_PAD_LEFT).' · '.trans($data['ended_at'] ? 'cmdb.resolved' : 'cmdb.active')]);

            return $incident;
        });

        return redirect()->route('cmdb.objects.incidents', $id)->with('success', trans('cmdb.saved').' · INC-'.str_pad((string) $reference, 6, '0', STR_PAD_LEFT));
    }
}
