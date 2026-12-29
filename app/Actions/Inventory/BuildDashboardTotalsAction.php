<?php

namespace App\Actions\Inventory;

use Illuminate\Support\Collection;

class BuildDashboardTotalsAction
{
    /**
     * Visit each visible node once. Search starts a subtotal at the first matching
     * node on each path, including all its descendants even if their names differ.
     *
     * @param  Collection<int, object>  $nodes
     * @param  list<string>  $metrics
     * @param  array<int, int>|null  $matches
     * @return Collection<int, array<string, int|string>>
     */
    public static function run(Collection $nodes, array $metrics, ?array $matches): Collection
    {
        $children = [];
        $stack = [];
        $rows = [];
        foreach ($nodes as $node) {
            if (isset($nodes[$node->parent_id])) {
                $children[$node->parent_id][] = $node->id;
            } else {
                $stack[] = [$node->id, null];
            }
        }

        while ($stack !== []) {
            [$id, $root] = array_pop($stack);
            $node = $nodes[$id];
            if ($root === null && ($matches === null || isset($matches[$id]))) {
                $root = $id;
                $rows[$root] = ['id' => (int) $id, 'name' => $node->name] + array_fill_keys($metrics, 0);
                if (isset($node->category_type)) {
                    $rows[$root]['category_type'] = $node->category_type;
                }
            }

            if ($root !== null) {
                foreach ($metrics as $metric) {
                    $rows[$root][$metric] += (int) $node->$metric;
                }
            }
            foreach ($children[$id] ?? [] as $child) {
                $stack[] = [$child, $root];
            }
        }

        return collect($rows);
    }
}
