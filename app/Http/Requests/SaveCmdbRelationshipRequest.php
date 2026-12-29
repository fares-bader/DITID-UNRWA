<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class SaveCmdbRelationshipRequest extends Request
{
    protected $rules = [
        'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        'line_style' => 'required|in:solid,dashed,dotted',
        'impact' => 'sometimes|required|in:forward,reverse,both,ignore',
        'direction' => 'required|in:forward,both,none',
    ];

    public function rules(): array
    {
        return $this->rules + ['name' => ['required', 'string', 'max:191',
            Rule::unique('cmdb_relationship_types')->ignore((int) $this->route('id')),
        ]];
    }
}
