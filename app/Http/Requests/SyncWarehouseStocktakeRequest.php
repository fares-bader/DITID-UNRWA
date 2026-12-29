<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class SyncWarehouseStocktakeRequest extends ImageUploadRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('warehouse_stocktakes.count', $this->route('stocktake')) === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'min:1'],
            'item_id' => ['required', 'integer', 'min:1'],
            'operation_id' => ['required', 'uuid'],
            'version' => ['required', 'integer', 'min:0'],
            'quantity' => ['required', 'integer', 'min:0', 'max:10000000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'bail', 'file', 'max:5120', 'image', 'mimes:jpg,jpeg,png'],
        ];
    }

    /** @return array<string, string> */
    protected function base64FileKeys(): array
    {
        return [];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(response()->json([
            'message' => $validator->errors()->first(), 'errors' => $validator->errors(),
        ], 422));
    }
}
