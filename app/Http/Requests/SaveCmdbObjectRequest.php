<?php

namespace App\Http\Requests;

use App\Models\CmdbObject;
use App\Models\User;
use Illuminate\Validation\Rule;

class SaveCmdbObjectRequest extends Request
{
    protected $rules = [
        'asset_id' => ['sometimes', 'integer', 'required'],
        'name' => 'required|string|max:191',
        'type_id' => 'required|integer|exists:cmdb_object_types,id,deleted_at,NULL',
        'dynamic_fields' => 'nullable|array',
        'dynamic_fields.*' => 'nullable|string',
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
        return $this->rules + [
            'operational_status' => [Rule::prohibitedIf(! $this->user()->can('cmdb.status')), 'nullable', Rule::in(array_keys(CmdbObject::STATUS_COLORS))],
            'criticality' => ['nullable', Rule::in(CmdbObject::CRITICALITIES)],
            'responsible_id' => ['nullable', 'integer', Rule::exists(User::class, 'id')->withoutTrashed()],
        ];
    }
}
