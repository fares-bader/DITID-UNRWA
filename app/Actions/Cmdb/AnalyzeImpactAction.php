<?php

namespace App\Actions\Cmdb;

use App\Models\CmdbObject;
use Illuminate\Support\Collection;

class AnalyzeImpactAction
{
    /** @return array{nodes: Collection, edges: Collection, focus: int} */
    public static function run(Collection $types, CmdbObject $origin): array
    {
        $graph = BuildInfrastructureMapAction::run($types);
        $items = $graph['nodes']->keyBy('id');
        abort_unless($items->has($origin->id), 404);
        ['depth' => $depth, 'edges' => $edges] = TraceImpactAction::run($graph['edges'], $origin->id);
        $nodes = collect($depth)->map(fn (int $level, int $id): array => $items->get($id) + ['depth' => $level])->values();

        return ['nodes' => $nodes, 'edges' => $edges, 'focus' => $origin->id];
    }
}
