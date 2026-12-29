<?php

namespace App\Http\Requests;

class UploadSignedNoteRequest extends ImageUploadRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('document_center.upload_signed');
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'log_id' => ['required', 'integer', 'exists:action_logs,id'],
            'signed_file' => ['required', 'bail', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
        ];
    }

    /** @return array<string, string> */
    protected function base64FileKeys(): array
    {
        return [];
    }
}
