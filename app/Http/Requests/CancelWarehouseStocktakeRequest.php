<?php

namespace App\Http\Requests;

class CancelWarehouseStocktakeRequest extends Request
{
    protected $rules = [
        'reason' => ['required', 'string', 'max:1000'],
    ];

    public function authorize(): bool
    {
        return true;
    }
}
