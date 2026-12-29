<?php

namespace App\Actions\Cmdb;

use Illuminate\Support\Collection;

class TraceImpactAction
{
    /** @return array{depth: array<int, int>, edges: Collection} */
    public static function run(Collection $links, int $start): array
    {
        $adjacent = [];
        foreach ($links as $edge) {
            if (in_array($edge['impact'], ['forward', 'both'], true)) {
                $adjacent[$edge['from']][$edge['to']] = $edge['label'];
            }
            if (in_array($edge['impact'], ['reverse', 'both'], true)) {
                $adjacent[$edge['to']][$edge['from']] = $edge['label'];
            }
        }

        $queue = [$start];
        $depth = [$start => 0];
        $edges = collect();
        for ($i = 0; $i < count($queue); $i++) {
            $id = $queue[$i];
            foreach ($adjacent[$id] ?? [] as $next => $label) {
                $level = $depth[$id] + 1;
                if (! isset($depth[$next])) {
                    $depth[$next] = $level;
                    $queue[] = $next;
                }
                if ($depth[$next] === $level) {
                    $edges->push([
                        'from' => $id, 'to' => $next, 'label' => $label,
                        'color' => $level === 1 ? '#cd4c34' : '#ae700c',
                        'style' => $level === 1 ? 'solid' : 'dashed', 'direction' => 'forward',
                    ]);
                }
            }
        }

        return compact('depth', 'edges');
    }
}
