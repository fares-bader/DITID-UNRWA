<?php

namespace Tests\Feature\Permissions;

use App\Models\Group;
use App\Models\User;
use Tests\TestCase;

/**
 * Regression coverage for #18830.
 *
 * The Reports permission is stored under the remapped key `reports.view`
 * (see resources/views/partials/forms/edit/permissions-base.blade.php lines
 * 5-13). The three radio inputs (allow / inherit / deny) previously used
 * inconsistent keys when pre-checking themselves on page load: allow read
 * $section_name (correct), but inherit and deny read str_slug($main_section)
 * (wrong for reports — that resolved to `reports`, which never appears in
 * the stored permissions). As a result, setting reports to DENY did not
 * pre-check the deny radio when the form was reopened, and the inherit
 * radio was checked via its "unset" fallback.
 *
 * The fix aligns all three radios on $section_name. These tests exercise
 * both the groups edit page (use_inherit = false) and the users edit page
 * (use_inherit = true) so the fix stays covered across both callsites.
 */
class PermissionsFormPreCheckTest extends TestCase
{
    /**
     * Assert the radio input with the given HTML id is (or is not) checked
     * in the rendered response HTML.
     *
     * Matches on the full <input …> tag containing the id and checks for
     * the `checked` attribute anywhere inside — the partial spreads the
     * attributes across multiple lines and the blade `@checked` directive
     * emits a bare `checked` keyword rather than `checked="checked"`, so a
     * simple substring assertion would be too loose or too tight depending
     * on formatting.
     */
    private function assertRadioChecked(string $html, string $id, bool $expected, string $context): void
    {
        $pattern = '/<input\b[^>]*\bid="'.preg_quote($id, '/').'"[^>]*>/is';
        $found = preg_match($pattern, $html, $matches);
        $this->assertSame(1, $found, "Could not find <input id=\"{$id}\"> in {$context}");

        $isChecked = preg_match('/\bchecked\b/i', $matches[0]) === 1;
        $expected
            ? $this->assertTrue($isChecked, "{$id} should be checked in {$context}")
            : $this->assertFalse($isChecked, "{$id} should NOT be checked in {$context}");
    }

    // -------------------------------------------------------------------
    // Groups edit page (use_inherit = false — only allow/deny rendered).
    // -------------------------------------------------------------------

    public function test_group_edit_pre_checks_deny_when_reports_is_denied()
    {
        $group = Group::factory()->create([
            'permissions' => json_encode(['reports.view' => '-1']),
        ]);

        $html = $this->actingAs(User::factory()->superuser()->create())
            ->get(route('groups.edit', $group))
            ->assertOk()
            ->getContent();

        $this->assertRadioChecked($html, 'reports_deny', true, 'group edit with reports.view = -1');
        $this->assertRadioChecked($html, 'reports_allow', false, 'group edit with reports.view = -1');
    }

    public function test_group_edit_pre_checks_allow_when_reports_is_allowed()
    {
        $group = Group::factory()->create([
            'permissions' => json_encode(['reports.view' => '1']),
        ]);

        $html = $this->actingAs(User::factory()->superuser()->create())
            ->get(route('groups.edit', $group))
            ->assertOk()
            ->getContent();

        $this->assertRadioChecked($html, 'reports_allow', true, 'group edit with reports.view = 1');
        $this->assertRadioChecked($html, 'reports_deny', false, 'group edit with reports.view = 1');
    }

    // -------------------------------------------------------------------
    // Users edit page (use_inherit = true — all three radios rendered).
    // -------------------------------------------------------------------

    public function test_user_edit_pre_checks_deny_when_reports_is_denied()
    {
        $target = User::factory()->create([
            'permissions' => json_encode(['reports.view' => '-1']),
        ]);

        $html = $this->actingAs(User::factory()->superuser()->create())
            ->get(route('users.edit', $target))
            ->assertOk()
            ->getContent();

        $this->assertRadioChecked($html, 'reports_deny', true, 'user edit with reports.view = -1');
        $this->assertRadioChecked($html, 'reports_allow', false, 'user edit with reports.view = -1');
        $this->assertRadioChecked($html, 'reports_inherit', false, 'user edit with reports.view = -1');
    }

    public function test_user_edit_pre_checks_allow_when_reports_is_allowed()
    {
        $target = User::factory()->create([
            'permissions' => json_encode(['reports.view' => '1']),
        ]);

        $html = $this->actingAs(User::factory()->superuser()->create())
            ->get(route('users.edit', $target))
            ->assertOk()
            ->getContent();

        $this->assertRadioChecked($html, 'reports_allow', true, 'user edit with reports.view = 1');
        $this->assertRadioChecked($html, 'reports_deny', false, 'user edit with reports.view = 1');
        $this->assertRadioChecked($html, 'reports_inherit', false, 'user edit with reports.view = 1');
    }

    public function test_user_edit_pre_checks_inherit_when_reports_is_unset()
    {
        // No reports.view key at all — inherit should be the fallback.
        $target = User::factory()->create([
            'permissions' => json_encode([]),
        ]);

        $html = $this->actingAs(User::factory()->superuser()->create())
            ->get(route('users.edit', $target))
            ->assertOk()
            ->getContent();

        $this->assertRadioChecked($html, 'reports_inherit', true, 'user edit with no reports permission set');
        $this->assertRadioChecked($html, 'reports_allow', false, 'user edit with no reports permission set');
        $this->assertRadioChecked($html, 'reports_deny', false, 'user edit with no reports permission set');
    }

    public function test_granular_permissions_are_available_in_user_and_group_forms()
    {
        $admin = User::factory()->superuser()->create();
        $target = User::factory()->create();
        $group = Group::factory()->create([
            'permissions' => json_encode([]),
        ]);
        $permissionNames = [
            'load_notes.print',
            'checkin_receipts.print',
            'document_center.print',
            'document_center.upload_signed',
            'document_center.download_signed',
            'unrwa_requests.submit',
            'unrwa_requests.fulfill',
            'unrwa_requests.edit',
            'unrwa_requests.cancel',
            'inventory_dashboard.view',
            'reports.export',
            'reports.templates.manage',
            'reports.acceptance.manage',
            'activity.view',
            'maintenances.create',
            'licenses.keys',
            'imports.asset_models',
            'imports.categories',
            'imports.departments',
            'imports.locations',
            'imports.manufacturers',
            'imports.suppliers',
            'imports.custom_fields',
            'imports.fieldsets',
        ];

        $userForm = $this->actingAs($admin)
            ->get(route('users.edit', $target))
            ->assertOk();

        foreach ($permissionNames as $permissionName) {
            $userForm->assertSee('name="permission['.$permissionName.']"', false);
        }

        $groupForm = $this->actingAs($admin)
            ->get(route('groups.edit', $group))
            ->assertOk();

        foreach ($permissionNames as $permissionName) {
            $groupForm->assertSee('name="permission['.$permissionName.']"', false);
        }
    }

    public function test_single_permission_sections_use_the_permission_key_for_allow_inherit_and_deny()
    {
        $admin = User::factory()->superuser()->create();
        $target = User::factory()->create([
            'permissions' => json_encode(['load_notes.print' => '1']),
        ]);
        $group = Group::factory()->create([
            'permissions' => json_encode(['inventory_dashboard.view' => '-1']),
        ]);

        $userHtml = $this->actingAs($admin)
            ->get(route('users.edit', $target))
            ->assertOk()
            ->getContent();

        $this->assertRadioChecked($userHtml, 'load-notes_allow', true, 'user edit with load_notes.print allowed');
        $this->assertRadioChecked($userHtml, 'load-notes_inherit', false, 'user edit with load_notes.print allowed');
        $this->assertRadioChecked($userHtml, 'load-notes_deny', false, 'user edit with load_notes.print allowed');

        $groupHtml = $this->actingAs($admin)
            ->get(route('groups.edit', $group))
            ->assertOk()
            ->getContent();

        $this->assertRadioChecked($groupHtml, 'inventory-dashboard_deny', true, 'group edit with inventory_dashboard.view denied');
        $this->assertRadioChecked($groupHtml, 'inventory-dashboard_allow', false, 'group edit with inventory_dashboard.view denied');
    }

    public function test_granular_permission_allow_and_deny_choices_are_saved_for_groups()
    {
        $admin = User::factory()->superuser()->create();
        $group = Group::factory()->create([
            'permissions' => json_encode([
                'load_notes.print' => '1',
                'inventory_dashboard.view' => '0',
                'imports.categories' => '0',
            ]),
        ]);

        $this->actingAs($admin)
            ->put(route('groups.update', $group), [
                'name' => $group->name,
                'notes' => $group->notes,
                'permission' => [
                    'load_notes.print' => '-1',
                    'inventory_dashboard.view' => '1',
                    'imports.categories' => '-1',
                ],
            ])
            ->assertRedirect(route('groups.index'));

        $savedPermissions = $group->fresh()->decodePermissions();
        $this->assertSame(-1, $savedPermissions['load_notes.print']);
        $this->assertSame(1, $savedPermissions['inventory_dashboard.view']);
        $this->assertSame(-1, $savedPermissions['imports.categories']);
    }

    public function test_sensitive_print_routes_and_inventory_dashboard_require_their_permissions(): void
    {
        $user = User::factory()->create();

        $this->get(route('hardware.loadnote', 1))
            ->assertRedirect(route('login'));

        $this->actingAs($user)
            ->get(route('hardware.loadnote', 1))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('hardware.checkin_receipt', 1))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('inventory.dashboard'))
            ->assertForbidden();
    }

    public function test_administrators_can_open_the_inventory_dashboard_from_home(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('inventory.dashboard').'"', false);

        $this->get(route('inventory.dashboard'))->assertOk();
    }
}
