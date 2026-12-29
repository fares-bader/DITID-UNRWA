<?php

namespace App\Http\Requests;

class GlobalSearchRequest extends Request
{
    protected $rules = [
        'q' => ['required', 'string', 'max:191'],
        'type' => ['nullable', 'string', 'max:32'],
        'page' => ['nullable', 'integer', 'min:1'],
        'preview' => ['sometimes', 'boolean'],
        'quick' => ['sometimes', 'boolean'],
    ];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }
}
