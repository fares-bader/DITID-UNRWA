<?php

namespace App\Http\Transformers;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

class WarehouseTransferInventoryTransformer
{
    public function transform(LengthAwarePaginator $items, string $type): array
    {
        return [
            'results' => $items->getCollection()->map(fn (Model $item) => $this->transformItem($item, $type))->values()->all(),
            'pagination' => ['more' => $items->hasMorePages()],
        ];
    }

    public function transformItem(Model $item, string $type): array
    {
        $isAsset = $item instanceof Asset;
        $locator = null;
        if ($isAsset) {
            $locators = [];
            foreach ($item->model?->fieldset?->fields ?? [] as $field) {
                if ($field->field_encrypted) {
                    continue;
                }
                $name = strtolower(trim($field->name));
                if (str_contains($name, 'new locator')) {
                    $locators['new'] = $item->{$field->db_column};
                } elseif (str_contains($name, 'old locator')) {
                    $locators['old'] = $item->{$field->db_column};
                } elseif (str_contains($name, 'locator')) {
                    $locators['locator'] = $item->{$field->db_column};
                }
            }
            $locator = ($locators['new'] ?? null) ?: (($locators['locator'] ?? null) ?: ($locators['old'] ?? null));
        }

        $available = match ($type) {
            'assets' => 1,
            'licenses' => (int) $item->available_seats_count,
            default => max(0, (int) $item->numRemaining() - (int) $item->transfer_reserved_quantity),
        };
        $name = $item->name ?: ($isAsset ? $item->model?->name : null);

        return [
            'id' => (int) $item->id,
            'type' => $type,
            'text' => $isAsset ? trim($item->asset_tag.' - '.$name.' - '.$locator, ' -') : $name,
            'name' => $name,
            'available' => $available,
            'asset_tag' => $isAsset ? $item->asset_tag : null,
            'model' => $isAsset ? $item->model?->name : $item->model_number,
            'category' => $isAsset ? $item->model?->category?->name : $item->category?->name,
            'locator' => $locator,
            'serial' => $isAsset ? $item->serial : null,
        ];
    }
}