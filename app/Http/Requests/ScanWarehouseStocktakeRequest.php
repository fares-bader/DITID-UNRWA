<?php

namespace App\Http\Requests;

class ScanWarehouseStocktakeRequest extends Request
{
    protected $rules = [
        'field' => ['required', 'in:asset_tag,serial'],
        'key' => ['required', 'string', 'max:191'],
    ];

    public function authorize(): bool
    {
        return true;
    }
}
