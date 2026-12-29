<?php

namespace App\Http\Requests;

class LinkCmdbObjectsRequest extends Request
{
    protected $rules = [
        'parent_id' => 'required|integer|exists:cmdb_objects,id,deleted_at,NULL',
        'child_ids' => 'required|array|min:1|max:250',
        'child_ids.*' => 'required|integer|distinct|different:parent_id|exists:cmdb_objects,id,deleted_at,NULL',
        'relationship_type_id' => 'required|integer|exists:cmdb_relationship_types,id',
    ];
}
