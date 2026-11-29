<?php

namespace App\Http\Transformers;

use App\Helpers\Helper;
use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class CategoriesTransformer
{
    public function transformCategories(Collection $categorys, $total)
    {
        $array = [];
        foreach ($categorys as $category) {
            $array[] = self::transformCategory($category);
        }

        return (new DatatablesTransformer)->transformDatatables($array, $total);
    }

    public function transformCategory(?Category $category = null)
    {

        // We only ever use item_count for categories in this transformer, so it makes sense to keep it
        // simple and do this switch here.
        switch ($category->category_type) {
            case 'asset':
                $category->item_count = $category->assets_count;
                break;
            case 'accessory':
                $category->item_count = $category->accessories_count;
                break;
            case 'consumable':
                $category->item_count = $category->consumables_count;
                break;
            case 'component':
                $category->item_count = $category->components_count;
                break;
            case 'license':
                $category->item_count = $category->licenses_count;
                break;
            default:
                $category->item_count = 0;
        }

        // Items directly inside this category (kept for reference / the "direct" count).
        $directItemCount = (int) $category->item_count;

        // UNRWA Customization: a parent category's Qty includes the items of all its sub-categories.
        $category->item_count = $this->rolledUpItemCount((int) $category->id, $directItemCount);

if ($category) {
            $array = [
                'id' => (int) $category->id,
                'name' => e($category->name),
                'image' => ($category->image) ? Storage::disk('public')->url('categories/'.e($category->image)) : null,
                'category_type' => Helper::categoryTypeList($category->category_type),
                
                // ====== UNRWA Customization: Parent Category ======
                'parent' => ($category->parent) ? [
                    'id' => (int) $category->parent->id,
                    'name' => e($category->parent->name),
                    'tag_color' => $category->parent->tag_color ? e($category->parent->tag_color) : null,
                ] : null,
                // ==================================================

                'has_eula' => ($category->eula_text) ? true : false,
                'use_default_eula' => ($category->use_default_eula == '1' ? true : false),
                'eula' => ($category->getEula()),
                'checkin_email' => ($category->checkin_email == '1'),
                'require_acceptance' => ($category->require_acceptance == '1'),
                'item_count' => (int) $category->item_count,
                'direct_item_count' => (int) $directItemCount,
                'assets_count' => (int) $category->assets_count,
                'accessories_count' => (int) $category->accessories_count,
                'consumables_count' => (int) $category->consumables_count,
                'components_count' => (int) $category->components_count,
                'licenses_count' => (int) $category->licenses_count,
                'created_by' => ($category->adminuser) ? [
                    'id' => (int) $category->adminuser->id,
                    'name' => e($category->adminuser->display_name),
                ] : null,
                'tag_color' => $category->tag_color ? e($category->tag_color) : null,
                'notes' => Helper::parseEscapedMarkedownInline($category->notes),
                'created_at' => Helper::getFormattedDateObject($category->created_at, 'datetime'),
                'updated_at' => Helper::getFormattedDateObject($category->updated_at, 'datetime'),
                'hierarchy_depth' => (int) ($category->hierarchy_depth ?? 0),
                'children_count' => (int) ($category->children_count ?? 0),
            ];
            $permissions_array['available_actions'] = [
                'update' => Gate::allows('update', Category::class),
                'delete' => $category->isDeletable(),
                'bulk_selectable' => [
                    'delete' => $category->isDeletable(),
                ],
            ];

            $array += $permissions_array;

            return $array;
        }
    }

    /**
     * UNRWA Customization: lookup of own item counts + children for every category,
     * built once per transformer instance (a single query), used to roll counts up the tree.
     */
    protected ?array $categoryTreeCache = null;

    protected function categoryTree(): array
    {
        if ($this->categoryTreeCache !== null) {
            return $this->categoryTreeCache;
        }

        $rows = Category::select(['categories.id', 'categories.parent_id', 'categories.category_type'])
            ->withCount([
                'showableAssets as assets_count',
                'accessories as accessories_count',
                'consumables as consumables_count',
                'components as components_count',
                'licenses as licenses_count',
            ])
            ->get();

        $tree = [];
        foreach ($rows as $row) {
            switch ($row->category_type) {
                case 'asset':
                    $own = (int) $row->assets_count;
                    break;
                case 'accessory':
                    $own = (int) $row->accessories_count;
                    break;
                case 'consumable':
                    $own = (int) $row->consumables_count;
                    break;
                case 'component':
                    $own = (int) $row->components_count;
                    break;
                case 'license':
                    $own = (int) $row->licenses_count;
                    break;
                default:
                    $own = 0;
            }

            $tree[(int) $row->id] = ['own' => $own, 'children' => []];
        }

        foreach ($rows as $row) {
            if ($row->parent_id && isset($tree[(int) $row->parent_id])) {
                $tree[(int) $row->parent_id]['children'][] = (int) $row->id;
            }
        }

        return $this->categoryTreeCache = $tree;
    }

    /**
     * Own items + items of every descendant category.
     */
    protected function rolledUpItemCount(int $categoryId, int $fallback): int
    {
        $tree = $this->categoryTree();

        if (! isset($tree[$categoryId])) {
            return $fallback;
        }

        $total = 0;
        $stack = [$categoryId];
        $seen = [];
        while ($stack) {
            $id = array_pop($stack);
            if (isset($seen[$id]) || ! isset($tree[$id])) {
                continue; // guards against accidental parent/child loops
            }
            $seen[$id] = true;
            $total += $tree[$id]['own'];
            foreach ($tree[$id]['children'] as $childId) {
                $stack[] = $childId;
            }
        }

        return $total;
    }
}
