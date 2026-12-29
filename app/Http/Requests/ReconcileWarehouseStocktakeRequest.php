<?php

namespace App\Http\Requests;

class ReconcileWarehouseStocktakeRequest extends Request
{
    protected $rules = [
        'reason' => ['required', 'string', 'max:500'],
        'preview' => ['required', 'string', 'size:64'],
        'confirm' => ['accepted'],
    ];

    public function authorize(): bool
    {
        return $this->user()->can('warehouse_stocktakes.reconcile', $this->route('stocktake'));
    }
}
