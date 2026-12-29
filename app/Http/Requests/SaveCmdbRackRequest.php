<?php

namespace App\Http\Requests;

class SaveCmdbRackRequest extends Request
{
    public function rules(): array
    {
        $name = ['name' => 'required|string|max:100'];
        if ($this->routeIs('cmdb.rooms.*')) {
            return $this->route('room') ? $name : $name + ['location_id' => 'required|integer|min:1'];
        }
        if ($this->routeIs('cmdb.mounts.*')) {
            return [
                'target_rack' => 'sometimes|integer|min:1',
                'kind' => 'required|in:asset,object,component,accessory',
                'custom_name' => 'nullable|string|max:150',
                'manifest' => 'nullable|string|max:5000',
                'notes' => 'nullable|string|max:3000',
                'parent_mount_id' => 'required_if:kind,object,component|nullable|integer|min:1',
                'device_id' => 'required|integer|min:1',
                'start_u' => 'exclude_if:kind,object,component|required|integer|between:1,100',
                'height_u' => 'exclude_if:kind,object,component|required|integer|between:1,100',
            ];
        }

        return $name + [
            'capacity' => 'required|integer|between:1,100',
            'grid_row' => 'required|integer|between:1,24',
            'grid_col' => 'required|integer|between:1,24',
        ];
    }
}
