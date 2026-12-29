<?php

namespace Tests\Feature;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\CustomField;
use App\Models\License;
use App\Models\Location;
use App\Models\User;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    public function test_search_only_returns_permitted_groups_and_scoped_records(): void
    {
        [$first, $other] = Company::factory()->count(2)->create();
        $user = $first->users()->save(User::factory()->viewAssets()->make());
        $visible = Asset::factory()->for($first)->create(['asset_tag' => 'FIND-101']);
        Asset::factory()->for($other)->create(['asset_tag' => 'FIND-102']);
        Accessory::factory()->for($first)->create(['name' => 'FIND-103']);
        $this->settings->enableMultipleFullCompanySupport();
        $url = route('global.search', ['q' => 'FIND-']);
        $this->actingAs($user)->get($url)->assertOk()->assertSee(route('hardware.show', $visible))->assertDontSee('FIND-102')->assertDontSee('FIND-103');
        $this->get($url.'&type=accessories')->assertForbidden();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    }

    public function test_preview_and_search_cover_inventory_and_people_without_returning_license_keys(): void
    {
        $admin = User::factory()->superuser()->create();
        $asset = Asset::factory()->create(['serial' => 'Team28-serial']);
        $person = User::factory()->create(['first_name' => 'Team28', 'last_name' => 'Person']);
        Accessory::factory()->create(['name' => 'Team28 Dock']);
        Component::factory()->create(['name' => 'Team28 SSD']);
        Consumable::factory()->create(['name' => 'Team28 Paper']);
        License::factory()->create(['name' => 'Team28 Suite', 'serial' => 'private-product-key']);
        Location::factory()->create(['name' => 'Team28 Room']);
        $this->actingAs($admin)->get(route('global.search', ['q' => 'Team28', 'preview' => 1]))
            ->assertOk()->assertDontSee('<html', false)->assertSee($asset->asset_tag)->assertSee($person->username)
            ->assertSee('Team28 Dock')->assertSee('Team28 SSD')->assertSee('Team28 Paper')->assertSee('Team28 Suite')
            ->assertSee('Team28 Room')->assertDontSee('private-product-key');
        $this->get(route('global.search', ['q' => 'Team28 Person']))->assertOk()->assertSee(route('users.show', $person));
        $this->get(route('global.search', ['q' => $asset->asset_tag, 'quick' => 1]))->assertRedirect(route('hardware.show', $asset));
    }

    public function test_search_matches_locator_and_model_and_treats_underscores_as_literal(): void
    {
        $locator = CustomField::factory()->create(['name' => 'New Locator H', 'field_encrypted' => false]);
        $asset = Asset::factory()->create([$locator->db_column => 'RACK_728']);
        $other = Asset::factory()->create([$locator->db_column => 'RACK-728']);
        $this->actingAs(User::factory()->superuser()->create())->get(route('global.search', ['q' => 'RACK_728', 'preview' => 1]))
            ->assertOk()->assertSee($asset->asset_tag)->assertDontSee(route('hardware.show', $other));
        $this->get(route('global.search', ['q' => $asset->model->name]))->assertOk()
            ->assertSee(route('models.show', $asset->model))->assertSee(route('hardware.show', $asset));
    }

    public function test_type_filter_keeps_the_query_across_pages_and_skips_deleted_items(): void
    {
        $admin = User::factory()->superuser()->create();
        Accessory::factory()->count(26)->create(['model_number' => 'PAGETEST']);
        Accessory::factory()->create(['name' => 'Deleted row', 'model_number' => 'PAGETEST'])->delete();
        $url = route('global.search', ['q' => 'PAGETEST', 'type' => 'accessories']);
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('page=2')->assertDontSee('Deleted row');
        $this->get($url.'&page=2')->assertOk()->assertViewHas('groups', fn ($groups) => $groups['accessories']['items']->count() === 1);
        $this->get(route('global.search', ['q' => ' ']))->assertSessionHasErrors('q');
    }
}
