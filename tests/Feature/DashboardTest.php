<?php

namespace Tests\Feature;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\License;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_users_without_admin_access_are_redirected()
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertRedirect(route('account.portal'));
    }

    public function test_empty_dashboard_and_component_only_inventory_render_the_correct_panels(): void
    {
        $this->actingAs(User::factory()->superuser()->create())->get(route('home'))->assertOk()
            ->assertSee(trans('general.home_start'))->assertDontSee('id="statusPieChart"', false);
        Component::factory()->create();
        $this->get(route('home'))->assertOk()->assertSee('id="statusPieChart"', false)
            ->assertSee('id="dashActivityReport"', false)->assertSee('id="global-search"', false)
            ->assertSee(route('assets.audit.due'))->assertSee(route('unrwa.requests.manage', ['status' => 'Pending']))
            ->assertDontSee(trans('general.home_start'));
    }

    public function test_dashboard_actions_use_accessible_icons_and_activity_has_its_own_date_format(): void
    {
        Asset::factory()->create();
        $html = $this->actingAs(User::factory()->superuser()->create())->get(route('home'))
            ->assertOk()
            ->assertSee('data-formatter="dashboardActivityDate"', false)
            ->assertSee(trans('general.home_available'))
            ->assertSee(route('hardware.index', ['status_type' => 'RTD']))
            ->assertSee(route('api.dashboard.locations'))
            ->assertSee(route('api.dashboard.categories'))
            ->assertSee(trans('general.home_location_totals'))
            ->assertSee(trans('general.home_category_totals'))
            ->getContent();

        $actions = Str::betweenFirst($html, '<div class="home-shortcuts"', '</div>');
        $this->assertSame(3, substr_count($actions, 'workspace-icon'));
        $this->assertSame('', trim(strip_tags(Str::after($actions, '>'))));
        foreach ([
            'hardware.create' => 'new_asset',
            'hardware.bulkcheckout.show' => 'bulk_checkout',
            'hardware/quickscancheckin' => 'quickscan_checkin',
        ] as $route => $label) {
            $this->assertStringContainsString('href="'.route($route).'"', $actions);
            $this->assertStringContainsString('aria-label="'.e(trans('general.'.$label)).'"', $actions);
            $this->assertStringContainsString('title="'.e(trans('general.'.$label)).'"', $actions);
        }
    }

    public function test_company_summary_still_replaces_unscoped_locations_with_company_support(): void
    {
        $this->settings->set(['full_multiple_companies_support' => 1, 'scope_locations_fmcs' => 0]);
        Asset::factory()->create();
        $this->actingAs(User::factory()->superuser()->create())->get(route('home'))->assertOk()
            ->assertSee('id="dashCompanySummary"', false)
            ->assertDontSee('id="dashLocationSummary"', false)
            ->assertSee('id="dashCategorySummary"', false);
    }

    public function test_admin_dashboard_requests_status_charts_with_the_page_csrf_header(): void
    {
        $admin = User::factory()->admin()->create();
        Asset::factory()->create();

        foreach (['name', 'type'] as $mode) {
            $this->settings->set(['dash_chart_type' => $mode]);
            $this->actingAs($admin)->get(route('home'))->assertOk()
                ->assertSeeInOrder([
                    'name="csrf-token"',
                    route('api.statuslabels.assets.by'.$mode),
                    'X-CSRF-TOKEN',
                    'meta[name="csrf-token"]',
                    'new Chart(',
                ], false);
        }
    }

    public function test_admin_can_load_asset_counts_for_both_dashboard_charts(): void
    {
        Asset::factory()->create();
        $this->actingAsForApi(User::factory()->admin()->create());

        foreach (['name', 'type'] as $mode) {
            $this->getJson(route('api.statuslabels.assets.by'.$mode))
                ->assertOk()->assertJsonPath('datasets.0.data', [1]);
        }
    }

    public function test_counts_are_loaded_correctly_for_admins()
    {
        Asset::factory()->count(2)->create();
        Accessory::factory()->count(2)->create();
        License::factory()->count(2)->create();
        Consumable::factory()->count(2)->create();
        Component::factory()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('home'))
            ->assertViewIs('dashboard')
            ->assertViewHas('counts', function ($value) {
                $accessoryCount = Accessory::count();
                $assetCount = Asset::count();
                $componentCount = Component::count();
                $consumableCount = Consumable::count();
                $licenseCount = License::assetcount();
                $userCount = User::count();

                $this->assertEquals($value['accessory'], $accessoryCount, 'Accessory count incorrect.');
                $this->assertEquals($value['asset'], $assetCount, 'Asset count incorrect.');
                $this->assertEquals($value['license'], $licenseCount, 'License count incorrect.');
                $this->assertEquals($value['consumable'], $consumableCount, 'Consumable count incorrect.');
                $this->assertEquals($value['component'], $componentCount, 'Component count incorrect.');
                $this->assertEquals($value['user'], $userCount, 'User count incorrect.');
                $this->assertEquals(
                    $value['grand_total'],
                    $accessoryCount + $assetCount + $consumableCount + $licenseCount,
                    'Grand total count incorrect.'
                );

                return true;
            });
    }
}
