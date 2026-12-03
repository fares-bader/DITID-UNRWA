<?php

namespace App\Http\Requests;

use App\Models\Asset;
use App\Models\Setting;
use Illuminate\Validation\Rule;

class AssetCheckinRequest extends Request
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $settings = Setting::getSettings();

        $rules = [
            'requestable' => 'nullable|boolean',
        ];

        if ($settings->require_checkinout_notes) {
            $rules['note'] = 'string|required';
        }

        $asset = $this->route('assetId')
            ? Asset::withoutGlobalScopes()->with('model.fieldset.fields')->find($this->route('assetId'))
            : null;
        $conditionField = $asset?->model?->fieldset?->fields?->first(
            fn ($field): bool => strcasecmp(trim((string) $field->name), 'condition') === 0
                && (bool) $field->display_checkin
        );
        if ($conditionField) {
            $allowedValues = array_values(array_filter(array_map(
                static fn (string $value): string => trim($value),
                preg_split('/\R/', (string) $conditionField->field_values) ?: []
            )));
            $allowedValues = array_values(array_filter($allowedValues, static fn (string $value): bool => in_array(strtolower($value), ['new', 'used'], true)));
            if ($allowedValues !== []) {
                $rules[$conditionField->db_column] = ['required', Rule::in($allowedValues)];
            }
        }

        return $rules;
    }

    public function response(array $errors)
    {
        return $this->redirector->back()->withInput()->withErrors($errors, $this->errorBag);
    }
}
