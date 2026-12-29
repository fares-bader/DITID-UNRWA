<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Transformers\SelectlistTransformer;
use App\Models\Asset;
use App\Models\CmdbObject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CmdbSelectlistController extends Controller
{
    public function selectlist(Request $request, string $type): array
    {
        $this->authorize('cmdb.view');
        $this->authorize('cmdb.relationships');
        $assets = $type === 'assets';
        if ($assets) {
            $this->authorize('index', Asset::class);
        }
        $query = $assets ? Asset::query()->forCmdb()->select(['id', 'name', 'asset_tag', 'model_id'])->with('model:id,name')
            : CmdbObject::query()->select(['id', 'name'])->whereKeyNot($request->integer('exclude'));
        $search = $request->string('search')->trim()->limit(191, '')->toString();
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function (Builder $match) use ($like, $assets): void {
                $match->where('name', 'like', $like);
                if ($assets) {
                    $match->orWhere('asset_tag', 'like', $like)->orWhere('serial', 'like', $like)
                        ->orWhereHas('model', fn (Builder $model) => $model->where('name', 'like', $like));
                }
            });
        }
        $items = $query->orderBy($assets ? 'asset_tag' : 'name')->orderBy('id')->paginate(50);
        if ($assets) {
            foreach ($items as $asset) {
                $asset->use_text = $asset->asset_tag.' - '.($asset->name ?: $asset->model?->name);
            }
        }

        return (new SelectlistTransformer)->transformSelectlist($items);
    }
}
