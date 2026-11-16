<?php

namespace App\Importer;

use App\Models\CustomField;
use App\Models\CustomFieldset;

class CustomFieldImporter extends ItemImporter
{
    protected function handle($row): void
    {
        $item = [];
        foreach ([
            'name', 'element', 'format', 'field_values', 'help_text', 'field_encrypted',
            'is_unique', 'show_in_listview', 'show_in_email', 'display_checkout',
            'display_in_user_view', 'display_checkin', 'display_audit', 'show_in_requestable_list', 'auto_add_to_fieldsets',
        ] as $field) {
            if ($this->csvRowHas($row, $field)) {
                $item[$field] = $this->findCsvMatch($row, $field);
            }
        }

        if (isset($item['format']) && strtoupper(trim((string) $item['format'])) === 'CUSTOM REGEX') {
            $item['format'] = $this->findCsvMatch($row, 'custom_format');
        }

        foreach ([
            'field_encrypted', 'is_unique', 'show_in_listview', 'show_in_email',
            'display_in_user_view', 'display_checkout', 'display_checkin', 'display_audit',
            'show_in_requestable_list', 'auto_add_to_fieldsets',
        ] as $flag) {
            if (array_key_exists($flag, $item)) {
                $item[$flag] = $this->fetchHumanBoolean($item[$flag]);
            }
        }

        $format = strtoupper(trim((string) ($item['format'] ?? 'ANY')));
        if ($format === 'DATE') {
            $item['element'] = 'date_picker';
        } elseif ($format === 'DATETIME') {
            $item['element'] = 'datetime_picker';
        } elseif (in_array($item['element'] ?? null, ['checkbox', 'radio'], true)) {
            $item['format'] = 'ANY';
        }
        if (! empty($item['field_encrypted'])) {
            foreach (['is_unique', 'show_in_email', 'display_in_user_view', 'show_in_requestable_list'] as $restrictedFlag) {
                $item[$restrictedFlag] = false;
            }
        }

        $fieldset = null;
        if ($this->csvRowHas($row, 'fieldset')) {
            $fieldsetName = trim((string) $this->findCsvMatch($row, 'fieldset', ''));
            if ($fieldsetName !== '') {
                $fieldset = CustomFieldset::where('name', $fieldsetName)->first();
                if (! $fieldset) {
                    $this->failRow(new CustomField, 'fieldset', trans('general.importer.related_record_not_found', ['field' => 'fieldset', 'value' => $fieldsetName]));

                    return;
                }
            }
        }

        $field = null;
        $id = trim((string) $this->findCsvMatch($row, 'id', ''));
        if ($id !== '') {
            $field = CustomField::find($id);
        }
        if (! $field) {
            $field = CustomField::where('name', $item['name'] ?? '')->first();
        }

        if ($field && ! $this->updating) {
            $this->recordSkipped();
            $this->log('A matching Custom Field already exists. Skipping.');

            return;
        }

        $isUpdate = (bool) $field;
        $field ??= new CustomField;
        if (! $isUpdate) {
            $field->created_by = $this->created_by;
        }
        $field->fill($item);
        if (! $field->save()) {
            $this->recordErrored();
            $this->logError($field, 'Custom Field "'.($item['name'] ?? '').'"');

            return;
        }

        if ($fieldset) {
            $required = $this->fetchHumanBoolean($this->findCsvMatch($row, 'fieldset_required', '0')) === 1;
            $order = max(1, (int) $this->findCsvMatch($row, 'fieldset_order', 1));
            $field->fieldset()->syncWithoutDetaching([
                $fieldset->id => ['required' => $required, 'order' => $order],
            ]);
        }

        $isUpdate ? $this->recordUpdated() : $this->recordCreated();
        $this->log('Custom Field '.$field->name.' '.($isUpdate ? 'updated' : 'created').' from CSV import.');
    }

    private function failRow(CustomField $field, string $fieldName, string $message): void
    {
        $field->name = $this->item['name'] ?? '';
        $field->getErrors()->add($fieldName, $message);
        $this->recordErrored();
        $this->addErrorToBag($field, $fieldName, $message);
        $this->log($message);
    }
}
