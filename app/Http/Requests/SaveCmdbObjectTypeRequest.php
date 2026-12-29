<?php

namespace App\Http\Requests;

use App\Models\CmdbCustomList;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveCmdbObjectTypeRequest extends Request
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191', Rule::unique('cmdb_object_types')->ignore($this->route('id'))],
            'icon' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:16000',
            'is_service' => 'sometimes|boolean',
            'default_location_id' => 'nullable|integer|exists:locations,id,deleted_at,NULL',
            'default_sublocation_id' => 'nullable|integer|exists:locations,id,deleted_at,NULL',
            'default_department_id' => 'nullable|integer|exists:departments,id,deleted_at,NULL',
            'default_subdepartment_id' => 'nullable|integer|exists:departments,id,deleted_at,NULL',
            'field_name' => 'nullable|array|max:100',
            'field_name.*' => ['nullable', 'string', 'max:191', 'distinct', 'not_regex:/[\[\]\*]/'],
            'field_type' => 'nullable|array|max:100',
            'field_type.*' => ['required', Rule::in(['text', 'textarea', 'number', 'date', 'url', 'checkbox', 'list'])],
            'field_required' => 'nullable|array|max:100',
            'field_required.*' => 'required|boolean',
            'field_list_id' => 'nullable|array|max:100',
            'field_list_id.*' => ['nullable', 'integer', Rule::exists(CmdbCustomList::class, 'id')->withoutTrashed()],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            foreach ($this->input('field_name', []) ?? [] as $index => $name) {
                if (filled($name) && $this->input('field_type.'.$index) === 'list' && ! $this->filled('field_list_id.'.$index)) {
                    $validator->errors()->add('field_list_id.'.$index, trans('cmdb.list_required'));
                }
            }
        }];
    }

    /** @return list<array{name: string, type: string, list_id?: int, required?: bool}> */
    public function fieldSchema(): array
    {
        $schema = [];
        foreach ($this->validated('field_name') ?? [] as $index => $name) {
            if (! filled($name)) {
                continue;
            }
            $field = ['name' => $name, 'type' => $this->input('field_type.'.$index, 'text')];
            if ($this->boolean('field_required.'.$index)) {
                $field['required'] = true;
            }
            if ($field['type'] === 'list') {
                $field['list_id'] = $this->integer('field_list_id.'.$index);
            }
            $schema[] = $field;
        }

        return $schema;
    }
}
