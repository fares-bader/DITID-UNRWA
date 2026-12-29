<?php

namespace Tests\Feature\Api;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\Category;
use App\Models\Company;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\License;
use App\Models\Location;
use App\Models\Statuslabel;
use App\Models\User;
use Tests\TestCase;

class DashboardSummaryTest extends TestCase
{
    public function test_summaries_require_dashboard_access_even_with_resource_permissions(): void
    {
        $this->actingAsForApi(User::factory()->create(['permissions' => json_encode(['locations.view' => 1, 'categories.view' => 1])]));

        $this->getJson(route('api.dashboard.locations'))->assertForbidden();
        $this->getJson(route('api.dashboard.categories'))->assertForbidden();
    }

    public function test_locations_roll_up_current_assets_assignments_and_people_before_sorting_and_paging(): void
    {
        $site = Location::factory()->create(['name' => 'Site North']);
        $floor = Location::factory()->create(['name' => 'Site North Floor12B', 'parent_id' => $site->id]);
        $room = Location::factory()->create(['name' => 'Lab', 'parent_id' => $floor->id]);
        $other = Location::factory()->create(['name' => 'Site East']);
        User::factory()->create(['location_id' => $room->id]);
        Asset::factory()->create(['location_id' => $site->id, 'rtd_location_id' => $other->id]);
        Asset::factory()->count(2)->assignedToLocation($room)->create(['location_id' => $room->id, 'rtd_location_id' => $other->id]);
        Asset::factory()->count(2)->create(['location_id' => $other->id, 'rtd_location_id' => $other->id]);

        $this->actingAsForApi(User::factory()->admin()->create());
        $query = ['sort' => 'assets_count', 'order' => 'desc', 'limit' => 1];
        $this->getJson(route('api.dashboard.locations', $query))->assertOk()
            ->assertJsonPath('total', 2)->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.id', $site->id)->assertJsonPath('rows.0.assets_count', 3)
            ->assertJsonPath('rows.0.assigned_assets_count', 2)->assertJsonPath('rows.0.users_count', 1);
        $this->getJson(route('api.dashboard.locations', $query + ['offset' => 1]))->assertOk()
            ->assertJsonPath('rows.0.id', $other->id)->assertJsonPath('rows.0.assets_count', 2);
        $this->getJson(route('api.dashboard.locations', ['search' => 'Floor12B']))->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('rows.0.id', $floor->id)->assertJsonPath('rows.0.assets_count', 2);
    }

    public function test_category_totals_include_all_levels_as_units_and_active_seats_without_duplicate_rows(): void
    {
        $root = Category::factory()->forAssets()->create(['name' => 'Office equipment']);
        $child = Category::factory()->forAccessories()->create(['name' => 'Office extras', 'parent_id' => $root->id]);
        $leaf = Category::factory()->forAccessories()->create(['parent_id' => $child->id]);
        $parts = Category::factory()->forComponents()->create(['parent_id' => $root->id]);
        $supplies = Category::factory()->forConsumables()->create(['parent_id' => $child->id]);
        $software = Category::factory()->forLicenses()->create(['parent_id' => $child->id]);
        Asset::factory()->create(['model_id' => AssetModel::factory()->create(['category_id' => $root->id])->id]);
        Accessory::factory()->create(['category_id' => $child->id, 'qty' => 3]);
        Accessory::factory()->create(['category_id' => $leaf->id, 'qty' => 7]);
        Component::factory()->create(['category_id' => $parts->id, 'qty' => 6]);
        Consumable::factory()->create(['category_id' => $supplies->id, 'qty' => 12]);
        $license = License::factory()->create(['category_id' => $software->id, 'seats' => 5]);
        $license->licenseseats()->firstOrFail()->delete();

        $this->actingAsForApi(User::factory()->admin()->create());
        $this->getJson(route('api.dashboard.categories', ['search' => 'Office']))->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('rows.0.id', $root->id)
            ->assertJsonPath('rows.0.assets_count', 1)->assertJsonPath('rows.0.accessories_qty', 10)
            ->assertJsonPath('rows.0.components_qty', 6)->assertJsonPath('rows.0.consumables_qty', 12)
            ->assertJsonPath('rows.0.license_seats', 4);
        $this->getJson(route('api.dashboard.categories', ['filter' => json_encode(['accessories_qty' => 10])]))->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('rows.0.id', $root->id);
    }

    public function test_both_summaries_respect_archive_visibility_and_exclude_deleted_assets(): void
    {
        $location = Location::factory()->create();
        $category = Category::factory()->forAssets()->create();
        $child = Category::factory()->forAssets()->create(['parent_id' => $category->id]);
        $model = AssetModel::factory()->create(['category_id' => $child->id]);
        $assets = Asset::factory()->assignedToLocation($location)->state([
            'model_id' => $model->id,
            'location_id' => $location->id,
            'rtd_location_id' => $location->id,
        ]);
        $assets->create();
        $assets->create(['status_id' => Statuslabel::factory()->archived()->create()->id]);
        $assets->create(['deleted_at' => now()]);
        $this->actingAsForApi(User::factory()->admin()->create());

        foreach ([0 => 1, 1 => 2] as $showArchived => $expected) {
            $this->settings->set(['show_archived_in_list' => $showArchived]);
            $this->getJson(route('api.dashboard.locations'))->assertOk()
                ->assertJsonPath('rows.0.assets_count', $expected)->assertJsonPath('rows.0.assigned_assets_count', $expected);
            $this->getJson(route('api.dashboard.categories'))->assertOk()
                ->assertJsonPath('rows.0.id', $category->id)->assertJsonPath('rows.0.assets_count', $expected);
        }
    }

    public function test_company_scoped_admin_sees_only_visible_locations_and_inventory_in_shared_categories(): void
    {
        $company = Company::factory()->create();
        $other = Company::factory()->create();
        $admin = User::factory()->admin()->forCompany($company)->create();
        $site = Location::factory()->create(['company_id' => $company->id]);
        Location::factory()->create(['company_id' => $other->id]);
        $category = Category::factory()->forAssets()->create();
        $model = AssetModel::factory()->create(['category_id' => $category->id]);
        $child = Category::factory()->forAccessories()->create(['parent_id' => $category->id]);
        $software = Category::factory()->forLicenses()->create(['parent_id' => $category->id]);
        foreach ([$company, $other] as $owner) {
            User::factory()->forCompany($owner)->create(['location_id' => $site->id]);
            $inventory = ['location_id' => $site->id, 'company_id' => $owner->id];
            Asset::factory()->create($inventory + ['model_id' => $model->id, 'rtd_location_id' => $site->id]);
            Accessory::factory()->create($inventory + ['category_id' => $child->id, 'qty' => 7]);
            License::factory()->create($inventory + ['category_id' => $software->id, 'seats' => 3]);
        }
        $this->settings->enableMultipleFullCompanySupport();
        $this->settings->set(['scope_locations_fmcs' => 1, 'null_company_is_floater' => 0]);
        $this->actingAsForApi($admin);

        $this->getJson(route('api.dashboard.locations'))->assertOk()->assertJsonPath('total', 1)
            ->assertJsonPath('rows.0.id', $site->id)->assertJsonPath('rows.0.assets_count', 1)->assertJsonPath('rows.0.users_count', 1);
        $this->getJson(route('api.dashboard.categories', ['sort' => 'accessories_qty']))->assertOk()
            ->assertJsonPath('rows.0.id', $category->id)->assertJsonPath('rows.0.assets_count', 1)
            ->assertJsonPath('rows.0.accessories_qty', 7)->assertJsonPath('rows.0.license_seats', 3);
    }
}
