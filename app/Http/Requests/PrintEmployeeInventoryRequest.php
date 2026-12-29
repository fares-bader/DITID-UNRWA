<?php

namespace App\Http\Requests;

class PrintEmployeeInventoryRequest extends Request
{
    protected $rules = [
        'type' => ['sometimes', 'string', 'in:all,assets,accessories,consumables,licenses,components'],
        'items' => ['required_with:selection_count', 'array', 'min:1', 'prohibits:type'],
        'selection_count' => ['required_with:items', 'integer', 'min:1'],
        'items.*' => ['string', 'regex:/^(assets|accessories|consumables|licenses|components)-[0-9]+$/'],
    ];

    public function rules(): array
    {
        if ($this->isMethod('post')) {
            $this->rules['items'][] = 'required';
            $this->rules['items'][] = 'size:'.$this->integer('selection_count');
        } else {
            $this->rules['items'] = ['missing'];
        }

        return $this->rules;
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }
}
