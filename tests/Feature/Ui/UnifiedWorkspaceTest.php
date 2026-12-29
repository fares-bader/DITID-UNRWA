<?php

namespace Tests\Feature\Ui;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\Category;
use App\Models\Company;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Department;
use App\Models\License;
use App\Models\LicenseSeat;
use App\Models\Location;
use App\Models\Maintenance;
use App\Models\Manufacturer;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class UnifiedWorkspaceTest extends TestCase
{
    public function test_six_direct_shortcuts_have_translated_names_and_the_create_menu_has_only_a_plus(): void
    {
        $this->settings->set(['shortcuts_enabled' => 1]);
        $this->actingAs(User::factory()->superuser()->create(['locale' => 'ar-SA']));
        $html = $this->get(route('hardware.create'))->assertOk()->getContent();
        $shortcuts = Str::betweenFirst($html, '<ul class="nav-shortcuts"', '</ul>');
        $this->assertSame(6, substr_count($shortcuts, '<a '));
        $this->assertSame(6, substr_count($shortcuts, 'aria-hidden="true"'));
        $this->assertSame(1, substr_count($shortcuts, 'aria-current="page"'));
        $this->assertStringNotContainsString('dropdown', $shortcuts);
        $this->assertSame('', trim(strip_tags(Str::after($shortcuts, '>'))));
        foreach (['hardware', 'licenses', 'accessories', 'consumables', 'components', 'users'] as $index => $resource) {
            $label = trans('general.'.($resource === 'hardware' ? 'assets' : $resource));
            $this->assertStringContainsString('href="'.route($resource.'.index').'"', $shortcuts);
            $this->assertStringContainsString('aria-label="'.e($label).'"', $shortcuts);
            $this->assertStringContainsString('title="'.e($label).'"', $shortcuts);
            $this->assertSame(1, substr_count($html, 'accesskey="'.($index + 1).'"'));
        }

        $create = Str::betweenFirst($html, '<li class="dropdown nav-create">', '</ul>');
        $trigger = Str::before($create, '</a>');
        $this->assertStringContainsString('fa-plus', $trigger);
        $this->assertStringContainsString('aria-label="'.e(trans('general.create')).'"', $trigger);
        $this->assertSame('', trim(strip_tags($trigger)));
        $this->assertStringContainsString('href="'.route('hardware.create').'"', $create);
        $this->assertStringContainsString('data-select="company_id"', $html);
        $this->assertStringContainsString('aria-label="إضافة شركة"', $html);
    }

    public function test_shortcuts_keep_assigned_numbers_and_respect_permissions_and_settings(): void
    {
        $this->settings->set(['shortcuts_enabled' => 1]);
        $viewer = User::factory()->viewAccessories()->create();
        $html = $this->actingAs($viewer)->get(route('accessories.index'))->assertOk()
            ->assertDontSee('class="dropdown nav-create"', false)->getContent();
        $shortcuts = Str::betweenFirst($html, '<ul class="nav-shortcuts"', '</ul>');
        $this->assertSame(1, substr_count($shortcuts, '<a '));
        $this->assertStringContainsString('href="'.route('accessories.index').'"', $shortcuts);
        $this->assertStringContainsString('accesskey="3"', $shortcuts);
        $this->settings->set(['shortcuts_enabled' => 0]);
        $html = $this->get(route('accessories.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('accesskey=', Str::betweenFirst($html, '<ul class="nav-shortcuts"', '</ul>'));

        $this->actingAs(User::factory()->canViewReports()->create())->get(route('reports.index'))->assertOk()
            ->assertDontSee('<ul class="nav-shortcuts"', false)->assertDontSee('class="dropdown nav-create"', false);
    }

    public function test_details_panel_toggle_is_available_on_record_pages_only(): void
    {
        $this->actingAs(User::factory()->superuser()->create());
        $this->get(route('hardware.show', Asset::factory()->create()))->assertOk()
            ->assertSee('id="expand-info-panel-button" aria-expanded="true"', false)
            ->assertSee('aria-label="'.e(trans('button.show_hide_info')).'"', false)
            ->assertSee('col-md-9 main-panel')->assertSee('side-box expanded');
        $this->get(route('hardware.create'))->assertOk()->assertDontSee('id="expand-info-panel-button"', false);
    }

    public function test_view_only_report_users_have_no_activity_links_or_export_controls(): void
    {
        $viewer = User::factory()->canViewReports()->create();
        $this->actingAs($viewer)->get(route('reports.index'))->assertOk()
            ->assertDontSee('href="'.route('reports.activity').'"', false)
            ->assertDontSee('href="'.route('reports.audit').'"', false);
        $this->get(route('reports.activity'))->assertForbidden();
        $this->get(route('reports.audit'))->assertOk()->assertDontSee('id="auditReport"', false);
        $this->get(route('reports/export/accessories'))->assertForbidden();
        $this->get(route('reports/export/maintenances'))->assertForbidden();
        $this->get(route('ui.reports.maintenances'))->assertOk()->assertSee('data-show-export="false"', false);
        $this->actingAs(User::factory()->canExportReports()->canViewActivity()->create());
        $this->get(route('reports.audit'))->assertOk()->assertSee('id="auditReport"', false)->assertSee('data-show-export="true"', false);
        $this->get(route('ui.reports.maintenances'))->assertOk()->assertSee('data-show-export="true"', false);
        $this->actingAsForApi($viewer)->getJson(route('api.activity.index'))->assertForbidden();
    }

    public function test_arabic_report_and_inventory_labels(): void
    {
        $this->actingAs(User::factory()->superuser()->create(['locale' => 'ar-SA']));
        $this->get(route('reports.index'))->assertOk()->assertSee('dir="rtl"', false)
            ->assertSee('تقرير مخصّص للمواد الاستهلاكية')->assertSee('البحث عن تقرير');
        $this->get(route('accessories.show', Accessory::factory()->create()))->assertOk()
            ->assertSee('المسلّم')->assertSee('المتاح');
    }

    public function test_report_chart_data_includes_current_and_previous_series(): void
    {
        $this->actingAsForApi(User::factory()->superuser()->create())
            ->getJson(route('api.reports.activity.chart', ['days' => 7]))
            ->assertOk()->assertJsonCount(7, 'labels')
            ->assertJsonCount(7, 'asset_checkouts')->assertJsonCount(7, 'prev_asset_checkouts');
    }

    public function test_admin_can_navigate_the_workspace_and_find_reports_and_permissions(): void
    {
        $this->actingAs(User::factory()->superuser()->create());
        foreach ([
            'reports.index' => 'class="workspace-links',
            'settings.index' => 'class="list clearfix settings-grid',
            'settings.ldap.index' => 'class="callout callout-legend',
            'settings.security.index' => 'class="callout callout-legend',
            'settings.alerts.index' => 'class="callout callout-legend',
            'users.create' => 'class="workspace-permission',
            'groups.create' => 'class="workspace-permission',
            'cmdb.relationships.index' => 'class="cm-work',
            'hardware.bulkcheckout.show' => '<strong data-selection-count>',
            'hardware.bulkcheckin.show' => '<strong data-selection-count>',
            'hardware.bulk-audit.show' => '<strong data-selection-count>',
            'assets.bulkaudit' => 'class="workspace-scan-empty',
            'hardware/quickscancheckin' => 'class="workspace-scan-empty',
        ] as $route => $marker) {
            $this->get(route($route))->assertOk()->assertSee('id="unified-workspace-styles"', false)
                ->assertSee($marker, false);
        }
    }

    public function test_record_headers_and_edit_forms_render_for_each_resource(): void
    {
        $this->actingAs(User::factory()->superuser()->create());
        foreach ([
            'locations' => Location::class, 'departments' => Department::class, 'companies' => Company::class,
            'models' => AssetModel::class, 'categories' => Category::class, 'manufacturers' => Manufacturer::class,
            'suppliers' => Supplier::class, 'maintenances' => Maintenance::class,
            'accessories' => Accessory::class, 'components' => Component::class,
            'consumables' => Consumable::class, 'licenses' => License::class,
        ] as $resource => $model) {
            $record = $model::factory()->create();
            $this->get(route($resource.'.show', $record))->assertOk()->assertSee('<header class="record-summary">', false)->assertSee($record->name);
            $this->get(route($resource.'.edit', $record))->assertOk()->assertSee('form-horizontal workspace-form');
        }
    }

    public function test_checkout_and_return_sections_preserve_required_controls(): void
    {
        $this->actingAs(User::factory()->superuser()->create());
        foreach (['accessories' => Accessory::class, 'components' => Component::class, 'consumables' => Consumable::class, 'licenses' => License::class] as $resource => $model) {
            $item = $model::factory()->create();
            $this->get(route($resource === 'licenses' ? 'licenses.checkout' : $resource.'.checkout.show', $item))->assertOk()
                ->assertSee(trans('general.workspace_assignment'))->assertSee('id="checkout_form"', false);
            $this->get(route($resource.'.create'))->assertOk()->assertSee(trans('general.workspace_purchase'));
        }
        $asset = Asset::factory()->create();
        $this->get(route('hardware.checkout.create', $asset))->assertOk()->assertSee('name="destination_location"', false)->assertSee(trans('general.workspace_dispatch'));
        $this->get(route('hardware.checkin.create', Asset::factory()->assignedToUser()->create()))->assertOk()->assertSee(trans('general.workspace_return'));
        $seat = LicenseSeat::factory()->assignedToUser()->create();
        $this->get(route('licenses.checkin', $seat))->assertOk()->assertSee($seat->user->display_name)->assertSee(trans('general.workspace_return'));
        $this->get(route('hardware.create'))->assertOk()->assertSee('class="workspace-section-title"', false);
        $this->get(route('asset.audit.create', $asset))->assertOk()->assertSee('class="workspace-section-title"', false);
    }

    public function test_employee_navigation_respects_permissions_and_ldap(): void
    {
        $employee = User::factory()->create(['ldap_import' => 1, 'permissions' => json_encode(['self.profile' => 1])]);
        $this->actingAs($employee)->get(route('profile'))->assertOk()->assertSee('<nav class="workspace-account-nav"', false)
            ->assertSee(route('account.portal'))->assertDontSee(route('account.password.index'))->assertDontSee(route('user.api'));
        $this->actingAs(User::factory()->superuser()->create(['ldap_import' => 0]));
        foreach (['profile', 'account.password.index', 'account.requested', 'requestable-assets'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('href="'.route($route).'" aria-current="page"', false);
        }
    }

    public function test_print_documents_keep_their_own_content_with_shared_print_rules(): void
    {
        $this->actingAs(User::factory()->superuser()->create());
        foreach (['locations.print_assigned' => Location::factory()->create(), 'users.print' => User::factory()->create(), 'maintenances.gatepass' => Maintenance::factory()->create()] as $route => $record) {
            $this->get(route($route, $record))->assertOk()->assertSee('id="inventory-print-styles"', false)->assertSee('<body class="inventory-print"', false);
        }
    }
}
