<?php

namespace App\Http\Controllers\Api;

use App\Actions\Inventory\BuildDashboardTotalsAction;
use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use App\Http\Requests\FilterRequest;
use App\Http\Transformers\DatatablesTransformer;
use App\Models\Asset;
use App\Models\Category;
use App\Models\License;
use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;

class DashboardSummaryController extends Controller
{
    public function locations(FilterRequest $request): array
    {
        $this->authorize('admin');
        $this->authorize('view', Location::class);

        $locations = Location::query()->select(['id', 'parent_id', 'name'])
            ->addSelect([
                'assets_count' => Asset::AssetsForShow()->selectRaw('COUNT(*)')
                    ->whereColumn('assets.location_id', 'locations.id'),
                'assigned_assets_count' => Asset::AssetsForShow()->selectRaw('COUNT(*)')
                    ->where('assets.assigned_type', Location::class)
                    ->whereColumn('assets.assigned_to', 'locations.id'),
            ])
            ->withCount('users');

        return $this->summary($request, $locations, ['assets_count', 'assigned_assets_count', 'users_count']);
    }

    public function categories(FilterRequest $request): array
    {
        $this->authorize('admin');
        $this->authorize('view', Category::class);

        $categories = Category::query()->select(['id', 'parent_id', 'name', 'category_type'])
            ->withCount('showableAssets as assets_count')
            ->withSum('accessories as accessories_qty', 'qty')
            ->withSum('consumables as consumables_qty', 'qty')
            ->withSum('components as components_qty', 'qty')
            ->addSelect([
                'license_seats' => License::query()->selectRaw('COUNT(*)')
                    ->join('license_seats', 'license_seats.license_id', '=', 'licenses.id')
                    ->whereNull('license_seats.deleted_at')
                    ->whereColumn('licenses.category_id', 'categories.id'),
            ]);

        return $this->summary($request, $categories, ['assets_count', 'accessories_qty', 'consumables_qty', 'components_qty', 'license_seats']);
    }

    /** @param list<string> $metrics */
    private function summary(FilterRequest $request, Builder $query, array $metrics): array
    {
        $matches = $request->filled('search')
            ? $query->getModel()->newQuery()->TextSearch($request->input('search'))->pluck('id')->flip()->all()
            : null;
        $nodes = $query->toBase()->get()->keyBy('id');
        $rows = BuildDashboardTotalsAction::run($nodes, $metrics, $matches);

        $fields = ['name', ...$metrics];
        if ($query->getModel() instanceof Category) {
            $fields[] = 'category_type';
            $rows = $rows->map(function (array $row): array {
                $row['category_type'] = Helper::categoryTypeList($row['category_type']);

                return $row;
            });
        }

        $filters = array_intersect_key((array) json_decode($request->input('filter') ?: '{}', true), array_flip($fields));
        if ($filters !== []) {
            $matchAny = $request->input('filter_operator') === 'or';
            $rows = $rows->filter(function (array $row) use ($filters, $matchAny): bool {
                foreach ($filters as $field => $value) {
                    $matches = is_scalar($value) && (is_int($row[$field])
                        ? (string) $row[$field] === (string) $value
                        : mb_stripos($row[$field], (string) $value) !== false);
                    if ($matches === $matchAny) {
                        return $matchAny;
                    }
                }

                return ! $matchAny;
            });
        }

        $sort = in_array($request->input('sort'), $fields, true) ? $request->input('sort') : 'assets_count';
        $order = $request->input('order') === 'asc' ? 'asc' : 'desc';
        $page = $rows->sortBy([[$sort, $order], ['name', 'asc'], ['id', 'asc']])
            ->skip(max(0, app('api_offset_value')))->take(app('api_limit_value'))->values()
            ->map(function (array $row): array {
                $row['name'] = e($row['name']);

                return $row;
            });

        return (new DatatablesTransformer)->transformDatatables($page->all(), $rows->count());
    }
}
