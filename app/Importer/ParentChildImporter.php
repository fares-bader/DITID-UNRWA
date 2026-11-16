<?php

namespace App\Importer;

/**
 * Adds deterministic parent-before-child ordering for imports that contain
 * `import_key` and `parent_import_key` columns.
 */
abstract class ParentChildImporter extends ItemImporter
{
    protected string $parentNameColumn = 'parent';

    /** @var array<string, array<string, string>> */
    protected array $importRowsByKey = [];

    /** @var array<string, true> */
    protected array $duplicateImportKeys = [];

    protected function recordsForImport(array $headerRow): iterable
    {
        $rows = [];
        foreach ($this->csv->getRecords($headerRow) as $row) {
            if (! self::rowIsBlank($row)) {
                $rows[] = array_change_key_case($row, CASE_LOWER);
            }
        }

        foreach ($rows as $row) {
            $key = trim((string) $this->findCsvMatch($row, 'import_key', ''));
            if ($key !== '') {
                if (isset($this->importRowsByKey[$key])) {
                    $this->duplicateImportKeys[$key] = true;
                }
                $this->importRowsByKey[$key] = $row;
            }
        }

        $rowIndexByName = [];
        foreach ($rows as $index => $row) {
            $name = mb_strtolower(trim((string) $this->findCsvMatch($row, 'name', '')));
            if ($name !== '') {
                $rowIndexByName[$name] ??= $index;
            }
        }

        $pending = array_keys($rows);
        $ordered = [];
        $availableKeys = [];

        while ($pending !== []) {
            $progress = false;

            foreach ($pending as $pendingIndex => $rowIndex) {
                $row = $rows[$rowIndex];
                $parentKey = trim((string) $this->findCsvMatch($row, 'parent_import_key', ''));
                if ($parentKey === '') {
                    $parentName = mb_strtolower(trim((string) $this->findCsvMatch($row, $this->parentNameColumn, '')));
                    $parentRowIndex = $rowIndexByName[$parentName] ?? null;
                    if ($parentRowIndex !== null) {
                        $parentKey = trim((string) $this->findCsvMatch($rows[$parentRowIndex], 'import_key', ''));
                        if ($parentKey === '') {
                            // The parent row can still be ordered by its source index
                            // when the caller elected to match parents by name.
                            if (! isset($availableKeys['row:'.$parentRowIndex]) && $parentRowIndex !== $rowIndex) {
                                continue;
                            }
                        }
                    }
                }

                if ($parentKey !== '' && isset($this->importRowsByKey[$parentKey]) && ! isset($availableKeys[$parentKey])) {
                    continue;
                }

                if ($parentKey === '' && isset($parentRowIndex) && $parentRowIndex !== null && $parentRowIndex !== $rowIndex) {
                    $parentName = mb_strtolower(trim((string) $this->findCsvMatch($row, $this->parentNameColumn, '')));
                    if ($parentName !== '' && isset($rowIndexByName[$parentName])
                        && ! isset($availableKeys['row:'.$rowIndexByName[$parentName]])) {
                        continue;
                    }
                }

                $ordered[] = $row;
                $key = trim((string) $this->findCsvMatch($row, 'import_key', ''));
                if ($key !== '') {
                    $availableKeys[$key] = true;
                }
                $availableKeys['row:'.$rowIndex] = true;
                unset($pending[$pendingIndex]);
                $progress = true;
            }

            if (! $progress) {
                // Cycles are left in the original relative order. The row
                // handlers will report the missing/invalid parent relation.
                foreach ($pending as $rowIndex) {
                    $ordered[] = $rows[$rowIndex];
                }
                break;
            }
        }

        return $ordered;
    }

    protected function parentNameForRow(array $row, string $parentNameColumn): ?string
    {
        $parentImportKey = trim((string) $this->findCsvMatch($row, 'parent_import_key', ''));
        if ($parentImportKey !== '') {
            $parentRow = $this->importRowsByKey[$parentImportKey] ?? null;

            return $parentRow ? trim((string) $this->findCsvMatch($parentRow, 'name', '')) : null;
        }

        $parentName = trim((string) $this->findCsvMatch($row, $parentNameColumn, ''));

        return $parentName !== '' ? $parentName : null;
    }

    protected function hasDuplicateImportKey(array $row): bool
    {
        $key = trim((string) $this->findCsvMatch($row, 'import_key', ''));

        return $key !== '' && isset($this->duplicateImportKeys[$key]);
    }

    protected function parentIdFromImportKey(array $row, string $entityKey): ?int
    {
        $parentImportKey = trim((string) $this->findCsvMatch($row, 'parent_import_key', ''));
        $id = $this->importRowsByKey[$parentImportKey]['_'.$entityKey.'_id'] ?? null;

        return $id !== null ? (int) $id : null;
    }

    protected function failHierarchyRow(\Illuminate\Database\Eloquent\Model $model, string $field, string $message): void
    {
        $model->name = $this->item['name'] ?? '';
        $model->getErrors()->add($field, $message);
        $this->recordErrored();
        $this->addErrorToBag($model, $field, $message);
        $this->log($message);
    }
}
