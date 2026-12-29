<?php

namespace App\Http\Requests;

class WarehouseStocktakeFilterRequest extends Request
{
    protected $rules = [
        'type' => ['nullable', 'in:assets,accessories,consumables,components,licenses'],
        'filter' => ['nullable', 'in:all,uncounted,differences,changed'],
        'q' => ['nullable', 'string', 'max:191'],
        'page' => ['nullable', 'integer', 'min:1'],
    ];

    public function authorize(): bool
    {
        return true;
    }
}
