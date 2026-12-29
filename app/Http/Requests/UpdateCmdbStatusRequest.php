<?php

namespace App\Http\Requests;

use App\Models\CmdbObject;
use Illuminate\Validation\Rule;

class UpdateCmdbStatusRequest extends Request
{
    public function rules(): array
    {
        return ['operational_status' => ['present', 'nullable', Rule::in(array_keys(CmdbObject::STATUS_COLORS))]];
    }
}
