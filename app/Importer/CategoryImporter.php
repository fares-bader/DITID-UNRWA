<?php

namespace App\Importer;

use App\Models\Category;
use Illuminate\Support\Facades\Log;

/**
 * When we are importing users via an Asset/etc import, we use createOrFetchUser() in
 * Importer\Importer.php. [ALG]
 *
 * Class CategoryImporter
 */
class CategoryImporter extends ParentChildImporter
{
    protected string $parentNameColumn = 'parent_category';

    protected $categories;

    public function __construct($filename)
    {
        parent::__construct($filename);
    }

    protected function handle($row)
    {
        // CategoryImporter deliberately does NOT call parent::handle(). See
        // the other subclass migrations for the same pattern: absent CSV
        // columns stay out of $this->item so update mode preserves the DB
        // value, and present-but-empty cells land as null so update mode
        // clears the DB value. The base sanitize's reject-empty pass is
        // suppressed via the sanitizeItemForStoring override below.
        $this->item = [];

        if ($this->hasDuplicateImportKey($row)) {
            $this->setItemFromCsvIfPresent($row, 'name');
            $this->failHierarchyRow(new Category, 'import_key', trans('general.importer.duplicate_import_key'));

            return;
        }

        $this->setItemFromCsvIfPresent($row, 'name');
        $this->setItemFromCsvIfPresent($row, 'notes');
        $this->setItemFromCsvIfPresent($row, 'eula_text');
        $this->setItemFromCsvIfPresent($row, 'tag_color');

        // category_type is required-in-list-of-5 validation. Lowercase it so
        // "Asset" from a human-authored CSV lands as "asset". Present-empty
        // stays as null (which will fail validation with a clear message).
        if ($this->csvRowHas($row, 'category_type')) {
            $raw = $this->findCsvMatch($row, 'category_type');
            $this->item['category_type'] = ($raw !== '') ? strtolower($raw) : null;
        }

        if ($this->csvRowHas($row, 'parent_category') || $this->csvRowHas($row, 'parent_import_key')) {
            $parentImportKey = trim((string) $this->findCsvMatch($row, 'parent_import_key', ''));
            $parentName = $this->parentNameForRow($row, 'parent_category');
            if ($parentImportKey !== '' && empty($parentName)) {
                $this->failHierarchyRow(new Category, 'parent_id', trans('general.importer.parent_key_not_found', ['key' => $parentImportKey]));

                return;
            }

            if ($parentName !== null) {
                $parentId = $this->parentIdFromImportKey($row, 'category');
                $parent = $parentId
                    ? Category::find($parentId)
                    : Category::where('name', $parentName)
                        ->where('category_type', $this->item['category_type'] ?? null)
                        ->first();

                if (! $parent) {
                    $this->failHierarchyRow(new Category, 'parent_id', trans('general.importer.parent_not_found', ['parent' => $parentName]));

                    return;
                }

                $currentCategory = null;
                if ($this->updating) {
                    $currentId = trim((string) $this->findCsvMatch($row, 'id', ''));
                    $currentCategory = $currentId !== ''
                        ? Category::find($currentId)
                        : Category::where('name', $this->item['name'] ?? '')
                            ->where('category_type', $this->item['category_type'] ?? null)
                            ->first();
                }
                $ancestor = $parent;
                while ($currentCategory && $ancestor) {
                    if ($ancestor->id === $currentCategory->id) {
                        $this->failHierarchyRow(new Category, 'parent_id', trans('general.importer.parent_cycle'));

                        return;
                    }
                    $ancestor = $ancestor->parent;
                }

                $this->item['parent_id'] = $parent->id;
            } else {
                $this->item['parent_id'] = null;
            }
        }

        // Boolean flags. Present-empty maps to 0; present-with-value uses
        // fetchHumanBoolean; absent leaves the DB value alone on update.
        foreach (['use_default_eula', 'require_acceptance', 'checkin_email', 'alert_on_response'] as $flag) {
            if ($this->csvRowHas($row, $flag)) {
                $raw = $this->findCsvMatch($row, $flag);
                $this->item[$flag] = ($this->fetchHumanBoolean($raw) == 1) ? 1 : 0;
            }
        }

        $category = $this->createCategoryIfNotExists($row);
        $key = trim((string) $this->findCsvMatch($row, 'import_key', ''));
        if ($category instanceof Category && $key !== '') {
            $this->importRowsByKey[$key]['_category_id'] = (string) $category->id;
        }
    }

    /**
     * Override the base sanitize to skip the reject-empty pass. See handle()
     * above for the matching item-population.
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    protected function sanitizeItemForStoring($model, $updating = false)
    {
        return collect($this->item)->only($model->getFillable())->toArray();
    }

    /**
     * Create a category if a duplicate does not exist.
     *
     * @todo Investigate how this should interact with Importer::createCategoryIfNotExists
     *
     * @author A. Gianotto
     *
     * @since 6.1.0
     */
    public function createCategoryIfNotExists(array $row)
    {
        $editingCategory = false;
        $name = trim($this->item['name'] ?? '');

        $category = Category::where('name', '=', $name)
            ->where('category_type', $this->item['category_type'] ?? null)
            ->first();

        if ($this->findCsvMatch($row, 'id') != '') {
            // Override category if an ID was given
            \Log::debug('Finding category by ID: '.$this->findCsvMatch($row, 'id'));
            $category = Category::find($this->findCsvMatch($row, 'id'));
        }

        if ($category) {
            if (! $this->updating) {
                $this->log('A matching Category '.$name.' already exists');
                $this->recordSkipped();

                return;
            }

            $this->log('Updating Category');
            $editingCategory = true;
        } else {
            $this->log('No Matching Category, Create a new one');
            $category = new Category;
            $category->created_by = $this->created_by;
        }

        Log::debug('Item array is: ');
        Log::debug(print_r($this->item, true));

        if ($editingCategory) {
            Log::debug('Updating existing category');
            $category->update($this->sanitizeItemForUpdating($category));
        } else {
            Log::debug('Creating category');
            $category->fill($this->sanitizeItemForStoring($category));
        }

        if ($category->save()) {
            $this->log('Category '.$category->name.' created or updated from CSV import');
            if ($editingCategory) {
                $this->recordUpdated();
            } else {
                $this->recordCreated();
            }

            return $category;

        } else {
            Log::debug($category->getErrors());
            $this->recordErrored();
            $this->logError($category, 'Category "'.$name.'"');

            return $category->errors;
        }

    }

}
