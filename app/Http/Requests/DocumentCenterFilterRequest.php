<?php

namespace App\Http\Requests;

class DocumentCenterFilterRequest extends Request
{
    protected $rules = [
        'target_user_id' => ['nullable', 'integer', 'exists:users,id'],
        'document_type' => ['nullable', 'in:load_note,return_receipt'],
        'from' => ['nullable', 'date'],
        'to' => ['nullable', 'date', 'after_or_equal:from'],
        'q' => ['nullable', 'string', 'max:191'],
        'sort' => ['nullable', 'in:date,reference,type,recipient,quantity,issuer'],
        'direction' => ['nullable', 'in:asc,desc'],
        'page' => ['nullable', 'integer', 'min:1'],
    ];

    public function authorize(): bool
    {
        return $this->user()->can('document_center.view');
    }
}
