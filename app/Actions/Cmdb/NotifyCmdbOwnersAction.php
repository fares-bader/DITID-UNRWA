<?php

namespace App\Actions\Cmdb;

use App\Models\CmdbObject;
use App\Models\User;
use App\Notifications\CmdbAlert;
use App\Policies\CmdbPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class NotifyCmdbOwnersAction
{
    public static function run(CmdbObject $item, string $event, ?string $due = null, ?int $subjectId = null): void
    {
        if ($event !== 'outage') {
            self::deliver($item, $event, $due, $subjectId);

            return;
        }
        self::deliver($item, $item->criticality === 'critical' ? 'critical_down' : 'outage');
        // Trace active dependencies across sites, but only disclose each service to its own recipients.
        $links = DB::table('cmdb_object_relations as r')
            ->join('cmdb_relationship_types as t', 't.id', '=', 'r.relationship_type_id')
            ->join('cmdb_objects as a', 'a.id', '=', 'r.parent_id')->whereNull('a.deleted_at')
            ->join('cmdb_objects as b', 'b.id', '=', 'r.child_id')->whereNull('b.deleted_at')
            ->where('t.impact', '!=', 'ignore')->get(['r.parent_id as from', 'r.child_id as to', 't.impact', 't.name as label'])
            ->map(fn (object $link): array => (array) $link);
        $affected = TraceImpactAction::run($links, $item->id)['depth'];
        unset($affected[$item->id]);
        $services = CmdbObject::withoutGlobalScope('cmdb_locations')->whereKey(array_keys($affected))
            ->whereHas('type', fn (Builder $query) => $query->where('is_service', true))->with('responsible')->get();
        foreach ($services as $service) {
            self::deliver($service, 'service_affected', null, $item->id);
        }
    }

    private static function deliver(CmdbObject $item, string $event, ?string $due = null, ?int $subjectId = null): void
    {
        $owner = $item->responsible;
        $eligible = $owner && $owner->activated && $owner->can('cmdb.view')
            && app(CmdbPolicy::class)->location($owner, $item->sublocation_id ?: $item->location_id);
        $recipients = $eligible ? collect([$owner]) : User::where(fn (Builder $query) => $query->onlyAdminsAndSuperAdmins())
            ->where('activated', 1)->get()->filter(fn (User $user): bool => $user->hasAccess('admin'));
        foreach ($recipients as $recipient) {
            if ($due && ! DB::table('cmdb_reminders')->insertOrIgnore([
                'object_id' => $item->id, 'user_id' => $recipient->id, 'event' => $event, 'subject_id' => $subjectId, 'due' => $due,
            ])) {
                continue;
            }
            $recipient->notify(new CmdbAlert($item->id, $event, $due, $subjectId));
        }
    }
}
