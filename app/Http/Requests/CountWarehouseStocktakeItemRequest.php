<?php

namespace App\Http\Requests;

class CountWarehouseStocktakeItemRequest extends Request
{
    protected $rules = [
        'quantity' => ['required', 'integer', 'min:0', 'max:10000000'],
        'version' => ['required', 'integer', 'min:0'],
        'note' => ['nullable', 'string', 'max:1000'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return ['version.required' => trans('stocktakes.reload_count')];
    }
}
