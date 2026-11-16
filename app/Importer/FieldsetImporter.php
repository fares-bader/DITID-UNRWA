<?php

namespace App\Importer;

use App\Models\CustomField;
use App\Models\CustomFieldset;

class FieldsetImporter extends ItemImporter
{
    protected function handle($row): void
    {
        $name = trim((string) $this->findCsvMatch($row, 'name', ''));
        $id = trim((string) $this->findCsvMatch($row, 'id', ''));
        $fieldset = $id !== '' ? CustomFieldset::find($id) : null;
        $fieldset ??= CustomFieldset::where('name', $name)->first();

        if ($fieldset && ! $this->updating) {
            $this->recordSkipped();
            $this->log('A matching Fieldset '.$name.' already exists. Skipping.');

            return;
        }

        $isUpdate = (bool) $fieldset;
        $fieldset ??= new CustomFieldset;
        $fieldset->name = $name;
        if (! $isUpdate) {
            $fieldset->created_by = $this->created_by;
        }

        $relations = [];
        if ($this->csvRowHas($row, 'fields')) {
            $fieldNames = $this->splitNames($this->findCsvMatch($row, 'fields', ''));
            $requiredNames = $this->splitNames($this->findCsvMatch($row, 'required_fields', ''));
            $orderedNames = $this->splitNames($this->findCsvMatch($row, 'field_order', ''));
            $fields = CustomField::whereIn('name', $fieldNames)->get()->keyBy('name');
            $missingNames = array_values(array_diff($fieldNames, $fields->keys()->all()));
            if ($missingNames !== []) {
                $fieldset->getErrors()->add('fields', trans('general.importer.fields_not_found', ['fields' => implode(', ', $missingNames)]));
                $this->recordErrored();
                $this->addErrorToBag($fieldset, 'fields', trans('general.importer.fields_not_found', ['fields' => implode(', ', $missingNames)]));

                return;
            }

            foreach ($fieldNames as $position => $fieldName) {
                $relations[$fields[$fieldName]->id] = [
                    'required' => in_array($fieldName, $requiredNames, true),
                    'order' => ($orderPosition = array_search($fieldName, $orderedNames, true)) !== false
                        ? $orderPosition + 1
                        : $position + 1,
                ];
            }
        }

        if (! $isUpdate) {
            foreach (CustomField::where('auto_add_to_fieldsets', true)->get() as $autoAddedField) {
                $relations[$autoAddedField->id] ??= ['required' => false, 'order' => count($relations) + 1];
            }
        }

        if (! $fieldset->save()) {
            $this->recordErrored();
            $this->logError($fieldset, 'Fieldset "'.$name.'"');

            return;
        }

        if ($this->csvRowHas($row, 'fields')) {
            $fieldset->fields()->sync($relations);
        } elseif (! $isUpdate && $relations !== []) {
            $fieldset->fields()->sync($relations);
        }

        $isUpdate ? $this->recordUpdated() : $this->recordCreated();
        $this->log('Fieldset '.$name.' '.($isUpdate ? 'updated' : 'created').' from CSV import.');
    }

    /** @return list<string> */
    private function splitNames(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[;|]/', $value) ?: []), fn (string $name): bool => $name !== ''));
    }
}
