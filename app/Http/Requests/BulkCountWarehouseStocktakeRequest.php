<?php

namespace App\Http\Requests;

class BulkCountWarehouseStocktakeRequest extends Request
{
    protected $rules = [
        'lines' => ['required', 'array', 'min:1', 'max:40'],
        'lines.*' => ['required', 'array:id,quantity,version,note'],
        'lines.*.id' => ['required', 'integer', 'distinct', 'min:1'],
        'lines.*.quantity' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        'lines.*.version' => ['required', 'integer', 'min:0'],
        'lines.*.note' => ['nullable', 'string', 'max:1000'],
    ];

    public function authorize(): bool
    {
        return $this->user()->can('warehouse_stocktakes.count', $this->route('stocktake'));
    }
}
