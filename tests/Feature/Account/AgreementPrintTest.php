<?php

namespace Tests\Feature\Account;

use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\CheckoutAcceptance;
use App\Models\User;
use Tests\TestCase;

class AgreementPrintTest extends TestCase
{
    public function test_print_requires_login(): void
    {
        User::factory()->create();
        $this->get(route('profile.print.agreements'))->assertRedirect(route('login'));
    }

    public function test_agreements_register_only_lists_the_signed_in_users_accepted_files(): void
    {
        [$user, $other] = User::factory()->count(2)->create();
        $asset = Asset::factory()->create(['asset_tag' => 'SIGNED-222']);
        $data = [
            'item_id' => $asset->id, 'item_type' => Asset::class, 'target_type' => User::class,
            'target_id' => $user->id, 'action_type' => 'accepted', 'accept_signature' => 'signature.png',
            'filename' => 'agreement.pdf', 'note' => 'My original receipt',
        ];
        Actionlog::factory()->create($data);
        Actionlog::factory()->create(['target_id' => $other->id, 'filename' => 'other.pdf', 'note' => 'Other receipt'] + $data);
        Actionlog::factory()->create(['action_type' => 'declined', 'filename' => 'not-accepted.pdf'] + $data);
        $this->actingAs($user)->get(route('profile.print.agreements', ['user_id' => $other->id]))
            ->assertOk()->assertSee(trans('general.eula_long'))->assertSee('SIGNED-222')->assertSee('My original receipt')
            ->assertSee(route('profile.storedeula.download', ['filename' => 'agreement.pdf']))
            ->assertDontSee('original=1')
            ->assertDontSee('other.pdf')->assertDontSee('Other receipt')->assertDontSee('not-accepted.pdf');
    }

    public function test_empty_register_and_employee_tabs_render(): void
    {
        $this->actingAs(User::factory()->create())->get(route('profile.print.agreements'))->assertOk()
            ->assertSee(trans('portal.no_agreements'))->assertDontSee('id="print"', false);
        $page = $this->get(route('view-assets'))->assertOk()->assertSee(route('profile.print.agreements'));
        foreach (['assets', 'licenses', 'accessories', 'consumables', 'eulas'] as $tab) {
            $page->assertSeeInOrder(['id="'.$tab.'-title"', 'aria-labelledby="'.$tab.'-title"'], false);
        }
    }

    public function test_multilingual_agreement_with_long_terms_produces_a_multipage_pdf(): void
    {
        $acceptance = CheckoutAcceptance::factory()->pending()->create();
        $this->actingAs($acceptance->assignedTo);
        app()->setLocale('ar-SA');
        $data = [
            'item_tag' => 'INV-1234', 'item_name' => 'Laptop', 'item_model' => 'ThinkPad', 'item_serial' => 'Serial1',
            'assigned_to' => 'موظف تجريبي', 'employee_num' => '4321', 'email' => 'employee@example.org',
            'site_name' => 'Office', 'company_name' => 'Field office', 'logo' => null, 'qty' => 1,
            'check_out_date' => '2026-12-10', 'accepted_date' => '2026-12-14', 'signature' => null,
            'note' => 'Test note', 'custom_fields' => [['label' => 'Locator', 'value' => 'H-50']],
            'eula' => str_repeat("شروط استلام الجهاز\n\n- First term\n    - Nested term\n\n", 32),
        ];
        $pdf = $acceptance->generateAcceptancePdf($data, 'test.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1, preg_match_all('~/Type\s*/Page\b~', $pdf));
    }
}
