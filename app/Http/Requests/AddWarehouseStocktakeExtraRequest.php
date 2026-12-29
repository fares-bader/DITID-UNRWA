<?php

namespace App\Http\Requests;

class AddWarehouseStocktakeExtraRequest extends Request
{
    protected $rules = [
        'type' => ['required', 'in:assets,accessories,consumables,components,licenses'],
        'name' => ['required', 'string', 'max:191'],
        'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
        'asset_tag' => ['nullable', 'string', 'max:191'],
        'serial' => ['nullable', 'string', 'max:191'],
        'note' => ['required', 'string', 'max:1000'],
    ];

    public function authorize(): bool
    {
        return true;
    }
}
