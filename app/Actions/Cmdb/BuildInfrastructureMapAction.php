<?php

namespace App\Actions\Cmdb;

use App\Models\CmdbObject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BuildInfrastructureMapAction
{
    /** @return array{nodes: Collection, edges: Collection, focus: int|null} */
    public static function run(Collection $types, ?CmdbObject $center = null): array
    {
        $items = CmdbObject::query()->select(['id', 'name', 'type_id', 'operational_status', 'criticality', 'responsible_id',
            'location_id', 'sublocation_id', 'department_id', 'subdepartment_id'])
            ->with(['type:id,name,icon,is_service', 'location:id,name', 'sublocation:id,name', 'department:id,name',
                'subdepartment:id,name', 'responsible:id,first_name,last_name,display_name,username'])
            ->withCount('assets')->orderBy('id');
        $links = DB::table('cmdb_object_relations');
        if ($center) {
            $ids = $center->relatedObjects->pluck('id')->concat($center->incomingRelations->pluck('id'))->push($center->id);
            $items->whereKey($ids->unique()->all());
            $links->where('parent_id', $center->id)->orWhere('child_id', $center->id);
        }
        $objects = $items->get()->keyBy('id');
        $nodes = $objects->values()->map(static fn (CmdbObject $item): array => [
            'id' => $item->id, 'name' => $item->name, 'url' => route('cmdb.objects.show', $item),
            'service' => (bool) $item->type?->is_service, 'critical' => $item->criticality === 'critical',
            'impactUrl' => route('cmdb.objects.impact', $item),
            'icon' => $item->type?->icon ?: 'fas fa-server', 'type' => $item->type?->name,
            'location' => $item->location?->name, 'sublocation' => $item->sublocation?->name,
            'department' => $item->department?->name, 'subdepartment' => $item->subdepartment?->name,
            'owner' => $item->responsible?->display_name, 'assets' => $item->assets_count,
            'status' => trans('cmdb.'.($item->operational_status ?: 'unknown')),
            'color' => CmdbObject::STATUS_COLORS[$item->operational_status] ?? '#8794a6',
            'criticality' => trans('cmdb.'.($item->criticality ?: 'unknown')),
        ]);
        $edges = $links->get()->filter(fn (object $link): bool => isset($objects[$link->parent_id], $objects[$link->child_id]))
            ->values()->map(static function (object $link) use ($types): array {
                $type = $types->get($link->relationship_type_id);

                return [
                    'from' => (int) $link->parent_id, 'to' => (int) $link->child_id,
                    'impact' => $type?->impact ?? 'ignore',
                    'label' => $type?->name ?? ($link->relation_type ?: trans('general.cmdb_related')),
                    'color' => $type?->color ?? '#64788e', 'direction' => $type?->direction ?? 'forward',
                    'style' => $type?->line_style ?? 'solid',
                ];
            });

        return ['nodes' => $nodes, 'edges' => $edges, 'focus' => $center?->id];
    }
}
