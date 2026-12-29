<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class SaveCmdbCustomListRequest extends Request
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        if (is_string($this->input('entries'))) {
            $this->merge(['values' => array_values(array_filter(
                array_map('trim', preg_split('/\R/u', $this->input('entries')) ?: []),
                fn (string $value): bool => $value !== ''
            ))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191', Rule::unique('cmdb_custom_lists')->ignore($this->route('list'))],
            'description' => 'nullable|string|max:3000',
            'entries' => 'sometimes|string|max:100000',
            'values' => 'required|array|min:1|max:500',
            'values.*' => 'required|string|max:191|distinct',
        ];
    }
}
