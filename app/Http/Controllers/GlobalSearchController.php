<?php

namespace App\Http\Controllers;

use App\Http\Requests\GlobalSearchRequest;
use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\CmdbObject;
use App\Models\Company;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\CustomField;
use App\Models\License;
use App\Models\Location;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class GlobalSearchController extends Controller
{
    private const SOURCES = [
        'assets' => [Asset::class, 'hardware.show', ['asset_tag', 'serial', 'name']],
        'users' => [User::class, 'users.show', ['username', 'employee_num', 'first_name', 'last_name', 'display_name', 'email']],
        'accessories' => [Accessory::class, 'accessories.show', ['name', 'model_number']],
        'components' => [Component::class, 'components.show', ['name', 'model_number', 'serial']],
        'consumables' => [Consumable::class, 'consumables.show', ['name', 'model_number', 'item_no']],
        'licenses' => [License::class, 'licenses.show', ['name']],
        'locations' => [Location::class, 'locations.show', ['name', 'city']],
        'asset_models' => [AssetModel::class, 'models.show', ['name', 'model_number']],
        'cmdb_items' => [CmdbObject::class, 'cmdb.objects.show', ['name']],
    ];

    public static function availableSources(): array
    {
        return array_filter(self::SOURCES, static fn (array $source): bool => $source[0] === CmdbObject::class
            ? Gate::allows('cmdb.view') : Gate::allows('index', $source[0]));
    }

    public function __invoke(GlobalSearchRequest $request): View|RedirectResponse
    {
        $sources = self::availableSources();
        $term = trim($request->validated('q'));
        $type = $request->validated('type');
        $preview = $request->boolean('preview');
        abort_unless($sources && ($type === null || isset($sources[$type])), 403);

        if (! $preview && ! $type && $request->boolean('quick') && isset($sources['assets'])) {
            $exact = Asset::where('asset_tag', $term)->limit(2)->get();
            if ($exact->count() === 1 && Gate::allows('view', $exact->first())) {
                return redirect()->route('hardware.show', $exact->first())->with('topsearch', true);
            }
        }

        $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $groups = [];
        foreach ($sources as $key => [$model, $route, $fields]) {
            if ($type && $key !== $type) {
                continue;
            }
            $query = $model === User::class ? Company::scopeCompanyables(User::query()) : $model::query();
            $columns = ['id', ...$fields];
            if ($model === Asset::class) {
                $columns[] = 'model_id';
                $query->with('model:id,name');
                foreach (CustomField::where('field_encrypted', false)->where('name', 'like', '%locator%')->whereNotNull('db_column')->pluck('db_column') as $column) {
                    $fields[] = $column;
                }
            }
            $query->where(function (Builder $match) use ($fields, $term, $model, $pattern): void {
                foreach ($fields as $field) {
                    $column = $match->getQuery()->getGrammar()->wrap($field);
                    $match->orWhereRaw("$column LIKE ? ESCAPE '!'", [$pattern]);
                }
                if ($model === Asset::class) {
                    $match->orWhereHas('model', fn (Builder $q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("model_number LIKE ? ESCAPE '!'", [$pattern]));
                }
                if ($model === User::class && str_contains($term, ' ')) {
                    $match->orWhere(function (Builder $names) use ($term): void {
                        foreach (preg_split('/\s+/u', $term) as $word) {
                            $names->where(fn (Builder $part) => $part->where('first_name', $word)->orWhere('last_name', $word));
                        }
                    });
                }
            });
            $primary = $fields[0];
            $query->orderByRaw("CASE WHEN $primary = ? THEN 0 ELSE 1 END", [$term])->orderBy($primary)->orderBy('id');
            $results = $query->simplePaginate($type ? 25 : ($preview ? 2 : 5), $columns, 'page', $type ? $request->integer('page', 1) : 1)
                ->appends(['q' => $term, 'type' => $type]);
            if ($results->isNotEmpty() || $results->currentPage() > 1) {
                $groups[$key] = ['items' => $results, 'route' => $route];
            }
        }

        return view($preview ? 'partials.search-results' : 'search', compact('groups', 'term', 'type', 'preview', 'sources'));
    }
}
