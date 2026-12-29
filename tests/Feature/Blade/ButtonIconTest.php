<?php

namespace Tests\Feature\Blade;

use App\Helpers\IconHelper;
use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\User;
use Tests\TestCase;

class ButtonIconTest extends TestCase
{
    public function test_back_links_have_a_localized_accessible_name_and_follow_reading_direction(): void
    {
        foreach (['en-US' => 'fa-arrow-left', 'ar-SA' => 'fa-arrow-right'] as $locale => $icon) {
            app()->setLocale($locale);
            $link = $this->blade('<x-button.icon icon="back" :label="trans(\'general.back\')" href="/previous" class="btn-default" />');
            $link->assertSee('<a href="/previous"', false)
                ->assertSee('btn-default')->assertSee('workspace-icon')->assertSee($icon)
                ->assertSee('aria-label="'.e(trans('general.back')).'"', false)
                ->assertSee('title="'.e(trans('general.back')).'"', false)
                ->assertSee('aria-hidden="true"', false);
            $this->assertSame('', trim(strip_tags((string) $link)));
        }
    }

    public function test_icon_buttons_preserve_attributes_and_only_submit_when_requested(): void
    {
        $this->blade('<x-button.icon icon="reset" label="Clear &amp; reset" data-action="reset" />')
            ->assertSee('<button', false)->assertSee('type="button"', false)
            ->assertSee('data-action="reset"', false)->assertSee('fa-filter-circle-xmark');
        $this->blade('<x-button.icon icon="search" label="Search" type="submit" disabled />')
            ->assertSee('type="submit"', false)->assertSee('disabled')->assertSee('fa-search')
            ->assertDontSee('type="button"', false);
    }

    public function test_authorization_and_wide_versions_are_preserved_for_shared_actions(): void
    {
        $asset = Asset::factory()->create();
        $data = ['item' => $asset, 'url' => route('hardware.edit', $asset)];
        $edit = '<x-button.edit :item="$item" :route="$url" />';

        $this->actingAs(User::factory()->viewAssets()->create());
        $this->blade($edit, $data)->assertDontSee($data['url']);
        $this->actingAs(User::factory()->superuser()->create());
        $this->blade($edit, $data)->assertSee('workspace-icon')->assertSee('fa-pencil-alt')->assertSee($data['url']);
        $this->blade('<x-button :item="$item" permission="update" :route="$url" class="btn-warning" />', $data)
            ->assertSee('workspace-icon')->assertSee('btn-sm')->assertSee('btn-warning');
        $this->blade('<x-button.edit :item="$item" :route="$url" wide="true" />', $data)
            ->assertSeeText(trans('general.update'))->assertSee('btn-block')->assertDontSee('workspace-icon');
        $this->blade('<x-button.print :item="$item" :route="$url" :count="0" />', $data)->assertDontSee($data['url']);
        $this->blade('<x-button.print :item="$item" :route="$url" :count="1" />', $data)->assertSee('fa-print');
    }

    public function test_tabs_have_one_visible_icon_per_action_and_retain_names_and_counts(): void
    {
        $this->actingAs(User::factory()->superuser()->create());
        $tab = $this->blade('<x-tabs.user-tab name="managed-users" icon_type="manager" label="Managed users" :count="12" />');
        $tab->assertSee('href="#managed-users"', false)->assertSee('title="Managed users"', false)
            ->assertSee('<span class="sr-only">Managed users</span>', false)
            ->assertSee('<span class="badge">12</span>', false)
            ->assertDontSee('hidden-xs')->assertDontSee('hidden-sm');
        $this->assertSame(1, substr_count((string) $tab, IconHelper::icon('manager')));

        $this->blade('<x-tabs.nav-item icon="fas fa-file-export" label="Documents" />')
            ->assertSee('fa-file-export')->assertSeeText('Documents')->assertDontSee('badge');
        $this->blade('<x-tabs.nav-item label="Details" />')->assertSeeText('Details')->assertDontSee('sr-only');
        $this->blade('<x-tabs.upload-tab :item="$item" />', ['item' => Asset::factory()->create()])
            ->assertSee('data-target="#uploadFileModal"', false)->assertSee('fa-paperclip')
            ->assertSee('aria-label="'.e(trans('general.upload_files')).'"', false)->assertDontSee('visible-xs');
    }

    public function test_bulk_forms_keep_the_previous_page_link(): void
    {
        $this->actingAs(User::factory()->superuser()->create(['locale' => 'ar-SA']));
        $asset = Asset::factory()->create();
        $user = User::factory()->create();
        $previous = route('reports.index');
        foreach ([
            ['hardware.bulkedit.show', 'edit', $asset->id],
            ['hardware.bulkedit.show', 'restore', $asset->id],
            ['users/bulkedit', 'edit', $user->id],
        ] as [$route, $operation, $id]) {
            $this->from($previous)->post(route($route), ['ids' => [$id], 'bulk_actions' => $operation, 'sort' => 'id', 'order' => 'asc'])
                ->assertOk()->assertSee('aria-label="'.e(trans('general.back')).'"', false)
                ->assertSee('href="'.$previous.'"', false)->assertSee('fa-arrow-right');
        }
    }

    public function test_document_actions_are_labeled_and_print_links_only_appear_when_authorized(): void
    {
        $asset = Asset::factory()->create();
        $recipient = User::factory()->create();
        $data = ['item_id' => $asset->id, 'item_type' => Asset::class, 'target_id' => $recipient->id, 'target_type' => User::class];
        $checkout = Actionlog::factory()->create(['action_type' => 'checkout'] + $data);
        $checkin = Actionlog::factory()->create(['action_type' => 'checkin from'] + $data);
        $note = route('hardware.loadnote', $checkout);
        $receipt = route('hardware.checkin_receipt', $checkin);

        $this->actingAs(User::factory()->viewAssets()->create())->get(route('hardware.show', $asset))
            ->assertOk()->assertDontSee($note)->assertDontSee($receipt)->assertDontSee('data-action="print-note"', false);

        $this->actingAs(User::factory()->superuser()->create(['locale' => 'ar-SA']));
        foreach ([route('hardware.show', $asset), route('users.show', $recipient)] as $page) {
            $this->get($page)->assertOk()->assertSee($note)->assertSee($receipt)
                ->assertSee('aria-label="'.e(trans('general.note_print_original')).'"', false)
                ->assertSee('aria-label="'.e(trans('general.note_print_return')).'"', false)
                ->assertSee('aria-label="'.e(trans('general.download')).'"', false)
                ->assertSee('aria-label="'.e(trans('general.open_new_window')).'"', false);
        }
    }
}
