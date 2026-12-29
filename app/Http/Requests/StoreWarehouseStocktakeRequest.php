<?php

namespace App\Http\Requests;

class StoreWarehouseStocktakeRequest extends Request
{
    protected $rules = [
        'location_id' => ['required', 'integer', 'exists:locations,id'],
        'title' => ['required', 'string', 'max:191'],
        'note' => ['nullable', 'string', 'max:2000'],
    ];

    public function authorize(): bool
    {
        return true;
    }
}
