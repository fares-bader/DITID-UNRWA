<?php

namespace App\Http\Requests;

use App\Models\CmdbObject;
use Illuminate\Validation\Rule;

class SaveCmdbIncidentRequest extends Request
{
    protected $rules = [
        'description' => 'required|string|max:12000',
        'started_at' => 'required|date_format:Y-m-d\TH:i|before_or_equal:now',
        'ended_at' => 'nullable|date_format:Y-m-d\TH:i|after_or_equal:started_at|before_or_equal:now',
        'assigned_to' => 'nullable|integer|exists:users,id,deleted_at,NULL',
        'root_cause' => 'nullable|string|max:12000',
        'solution' => 'nullable|required_with:ended_at|string|max:12000',
    ];

    public function rules(): array
    {
        return $this->rules + ['priority' => ['required', Rule::in(CmdbObject::CRITICALITIES)]];
    }
}
