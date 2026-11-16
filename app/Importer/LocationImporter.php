<?php

namespace App\Importer;

use App\Models\Location;
use Illuminate\Support\Facades\Log;

/**
 * When we are importing users via an Asset/etc import, we use createOrFetchUser() in
 * Importer\Importer.php. [ALG]
 *
 * Class LocationImporter
 */
class LocationImporter extends ParentChildImporter
{
    protected string $parentNameColumn = 'parent_location';

    protected $locations;

    public function __construct($filename)
    {
        parent::__construct($filename);
    }

    protected function handle($row)
    {
        // LocationImporter deliberately does NOT call parent::handle(). See
        // the other subclass migrations for the same pattern: absent CSV
        // columns stay out of $this->item so update mode preserves the DB
        // value, and present-but-empty cells land as null so update mode
        // clears the DB value. The base sanitize's reject-empty pass is
        // suppressed via the sanitizeItemForStoring override below.
        $this->item = [];
        if ($this->hasDuplicateImportKey($row)) {
            $this->setItemFromCsvIfPresent($row, 'name');
            $this->failHierarchyRow(new Location, 'import_key', trans('general.importer.duplicate_import_key'));

            return;
        }

        // Straight CSV-to-item assignments for Location fillable fields.
        $this->setItemFromCsvIfPresent($row, 'name');
        if ($this->csvRowHas($row, 'is_warehouse')) {
            $this->item['is_warehouse'] = (bool) $this->fetchHumanBoolean($this->findCsvMatch($row, 'is_warehouse', ''));
        }
        $this->setItemFromCsvIfPresent($row, 'address');
        $this->setItemFromCsvIfPresent($row, 'address2');
        $this->setItemFromCsvIfPresent($row, 'city');
        $this->setItemFromCsvIfPresent($row, 'state');
        $this->setItemFromCsvIfPresent($row, 'country');
        $this->setItemFromCsvIfPresent($row, 'zip');
        $this->setItemFromCsvIfPresent($row, 'currency');
        $this->setItemFromCsvIfPresent($row, 'ldap_ou');
        $this->setItemFromCsvIfPresent($row, 'notes');
        $this->setItemFromCsvIfPresent($row, 'tag_color');

        // company column resolves to company_id. Applies to both create and
        // update paths (the old importer only did this on create - which
        // silently prevented reassigning a location to a different company
        // via re-import). Present-and-empty clears company_id.
        if ($this->csvRowHas($row, 'company')) {
            $raw = $this->findCsvMatch($row, 'company');
            $this->item['company_id'] = ($raw !== '') ? $this->createOrFetchCompany($raw) : null;
        }

        // Parent references must resolve to a real location. We deliberately
        // do not use createOrFetchLocation here because a typo would otherwise
        // silently create an incomplete parent record.
        if ($this->csvRowHas($row, 'parent_location') || $this->csvRowHas($row, 'parent_import_key')) {
            $parentImportKey = trim((string) $this->findCsvMatch($row, 'parent_import_key', ''));
            $parentName = $this->parentNameForRow($row, 'parent_location');
            if ($parentImportKey !== '' && empty($parentName)) {
                $this->failHierarchyRow(new Location, 'parent_id', trans('general.importer.parent_key_not_found', ['key' => $parentImportKey]));

                return;
            }

            if ($parentName !== null) {
                $parentId = $this->parentIdFromImportKey($row, 'location');
                $parent = $parentId ? Location::find($parentId) : null;
                $parentQuery = Location::where('name', $parentName);
                if (array_key_exists('company_id', $this->item)) {
                    $this->item['company_id']
                        ? $parentQuery->where('company_id', $this->item['company_id'])
                        : $parentQuery->whereNull('company_id');
                }
                $parent ??= $parentQuery->first();

                if (! $parent) {
                    $this->failHierarchyRow(new Location, 'parent_id', trans('general.importer.parent_not_found', ['parent' => $parentName]));

                    return;
                }

                $this->item['parent_id'] = $parent->id;
            } else {
                $this->item['parent_id'] = null;
            }
        }

        // Manager lookup: the 'manager' CSV column is the full name string
        // (space-separated first + last), matched via createOrFetchUser
        // which reads $this->item['manager'] (and optionally 'manager_username'
        // as an alternate lookup key). Both are internal signals, not
        // fillable on Location, so sanitize's fillable filter drops them
        // before the DB write.
        if ($this->csvRowHas($row, 'manager')) {
            $this->item['manager'] = $this->findCsvMatch($row, 'manager');
        }
        if ($this->csvRowHas($row, 'manager_username')) {
            $this->item['manager_username'] = $this->findCsvMatch($row, 'manager_username');
        }
        if (! empty($this->item['manager'])) {
            if ($manager = $this->createOrFetchUser($row, 'manager')) {
                $this->item['manager_id'] = $manager->id;
            }
        } elseif (array_key_exists('manager', $this->item)) {
            // CSV had the manager column but left it empty - clear the FK.
            $this->item['manager_id'] = null;
        }

        $location = $this->createLocationIfNotExists($row);
        $key = trim((string) $this->findCsvMatch($row, 'import_key', ''));
        if ($location instanceof Location && $key !== '') {
            $this->importRowsByKey[$key]['_location_id'] = (string) $location->id;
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
     * Create a location if a duplicate does not exist.
     *
     * @todo Investigate how this should interact with Importer::createLocationIfNotExists
     *
     * @author A. Gianotto
     *
     * @since 6.1.0
     */
    public function createLocationIfNotExists(array $row)
    {
        $editingLocation = false;
        $name = trim($this->item['name'] ?? '');

        $locationQuery = Location::where('name', '=', $name);
        if (array_key_exists('parent_id', $this->item)) {
            $this->item['parent_id']
                ? $locationQuery->where('parent_id', $this->item['parent_id'])
                : $locationQuery->whereNull('parent_id');
        }
        if (array_key_exists('company_id', $this->item)) {
            $this->item['company_id']
                ? $locationQuery->where('company_id', $this->item['company_id'])
                : $locationQuery->whereNull('company_id');
        }
        $location = $locationQuery->first();

        if ($this->findCsvMatch($row, 'id') != '') {
            // Override location if an ID was given
            \Log::debug('Finding location by ID: '.$this->findCsvMatch($row, 'id'));
            $location = Location::find($this->findCsvMatch($row, 'id'));
        }

        if ($location) {
            if (! $this->updating) {
                $this->log('A matching Location '.$name.' already exists');
                $this->recordSkipped();

                return;
            }

            $this->log('Updating Location');
            $editingLocation = true;
        } else {
            $this->log('No Matching Location, Create a new one');
            $location = new Location;
            $location->created_by = $this->created_by;
        }

        Log::debug('Item array is: ');
        Log::debug(print_r($this->item, true));

        if ($editingLocation) {
            Log::debug('Updating existing location');
            $location->update($this->sanitizeItemForUpdating($location));
        } else {
            Log::debug('Creating location');
            $location->fill($this->sanitizeItemForStoring($location));
        }

        if ($location->save()) {
            $this->log('Location '.$location->name.' created or updated from CSV import');
            if ($editingLocation) {
                $this->recordUpdated();
            } else {
                $this->recordCreated();
            }

            return $location;

        } else {
            Log::debug($location->getErrors());
            $this->recordErrored();
            $this->logError($location, 'Location "'.$name.'"');

            return $location->errors;
        }

    }

}
