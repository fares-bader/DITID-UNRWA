<?php

namespace App\Http\Requests;

use App\Models\CmdbCustomList;
use App\Models\CmdbObject;
use App\Models\CmdbObjectType;
use App\Models\User;
use Illuminate\Validation\Rule;

class SaveCmdbObjectRequest extends Request
{
    protected $rules = [
        'asset_id' => ['sometimes', 'integer', 'required'],
        'name' => 'required|string|max:191',
        'type_id' => 'required|integer|exists:cmdb_object_types,id,deleted_at,NULL',
        'dynamic_fields' => 'nullable|array',
        'location_id' => 'nullable|integer|exists:locations,id,deleted_at,NULL',
        'sublocation_id' => 'nullable|integer|exists:locations,id,deleted_at,NULL',
        'department_id' => 'nullable|integer|exists:departments,id,deleted_at,NULL',
        'subdepartment_id' => 'nullable|integer|exists:departments,id,deleted_at,NULL',
        'maintenance_on' => 'nullable|required_with:maintenance_every|date_format:Y-m-d',
        'maintenance_every' => 'nullable|required_with:maintenance_on|integer|min:1|max:3650',
        'notes' => 'nullable|string|max:16000',
    ];

    public function rules(): array
    {
        $rules = $this->rules + [
            'operational_status' => [Rule::prohibitedIf(! $this->user()->can('cmdb.status')), 'nullable', Rule::in(array_keys(CmdbObject::STATUS_COLORS))],
            'criticality' => ['nullable', Rule::in(CmdbObject::CRITICALITIES)],
            'responsible_id' => ['nullable', 'integer', Rule::exists(User::class, 'id')->withoutTrashed()],
        ];
        $type = is_scalar($this->input('type_id')) ? CmdbObjectType::find($this->input('type_id')) : null;
        $fields = collect($type?->schema_definition ?? [])->keyBy('name');
        $lists = CmdbCustomList::whereIn('id', $fields->pluck('list_id')->filter())->get()->keyBy('id');
        $existing = $this->route('id') ? CmdbObject::find($this->route('id')) : null;
        $values = $this->input('dynamic_fields', []);
        $names = array_unique(array_merge(
            array_keys(is_array($values) ? $values : []),
            $fields->filter(fn (array $field): bool => (bool) ($field['required'] ?? false))->keys()->all()
        ));
        foreach ($names as $name) {
            $field = $fields->get($name);
            $key = 'dynamic_fields.'.str_replace('.', '\.', $name);
            $presence = ($field['required'] ?? false) ? 'required' : 'nullable';
            $rules[$key] = match ($field['type'] ?? 'text') {
                'checkbox' => ['required', 'boolean'],
                'list' => [$presence, 'string', Rule::in(array_merge(
                    $lists->get($field['list_id'] ?? null)?->values ?? [],
                    $existing && $existing->type_id === $type?->id && is_string(($existing->attributes ?? [])[$name] ?? null)
                        ? [$existing->attributes[$name]] : []
                ))],
                'number' => [$presence, 'numeric'],
                'date' => [$presence, 'date_format:Y-m-d'],
                'url' => [$presence, 'url', 'max:2048'],
                default => [$presence, 'string', 'max:16000'],
            };
        }

        return $rules;
    }

    /** @return array<string, mixed> */
    public function dynamicValues(): array
    {
        $values = $this->validated('dynamic_fields') ?? [];
        $type = CmdbObjectType::findOrFail($this->integer('type_id'));
        foreach ($type->schema_definition ?? [] as $field) {
            if (($field['type'] ?? '') === 'checkbox' && (array_key_exists($field['name'], $values) || $this->isMethod('post'))) {
                $values[$field['name']] = (bool) ($values[$field['name']] ?? false);
            }
        }

        return $values;
    }
}
