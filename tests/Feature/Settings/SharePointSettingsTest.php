<?php

namespace Tests\Feature\Settings;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SharePointSettingsTest extends TestCase
{
    private const API_FIELDS = [
        'sharepoint_method' => 'api',
        'sharepoint_tenant_id' => 'tenant.example.org',
        'sharepoint_client_id' => 'c6124300-bae8-486a-8f6b-2ecaafbcc2fa',
        'sharepoint_site_id' => 'tenant.sharepoint.com,site,web',
        'sharepoint_drive_id' => 'b!library',
    ];

    public function test_page_renders_with_existing_method_and_without_secret(): void
    {
        $secret = Crypt::encrypt('saved-client-secret');
        $this->settings->set(self::API_FIELDS + ['sharepoint_client_secret' => $secret]);

        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('settings.sharepoint.index'))
            ->assertOk()
            ->assertSee('value="api" selected', false)
            ->assertSee(trans('admin/settings/sharepoint.methods.local'))
            ->assertSee(trans('admin/settings/sharepoint.methods.email'))
            ->assertSee('UNRWA_Signed_Notes')
            ->assertSee(trans('admin/settings/sharepoint.secret_help'))
            ->assertDontSee('saved-client-secret')
            ->assertDontSee($secret);
    }

    public function test_arabic_form_keeps_email_selected_even_when_the_mailbox_is_empty(): void
    {
        $this->settings->set(['sharepoint_method' => 'email', 'sharepoint_archive_email' => null]);

        $this->actingAs(User::factory()->superuser()->create(['locale' => 'ar-SA']))
            ->get(route('settings.sharepoint.index'))
            ->assertOk()
            ->assertSee('value="email" selected', false)
            ->assertSee('التخزين الداخلي فقط');
    }

    public function test_requires_permission(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('settings.sharepoint.index'))->assertForbidden();
        $this->post(route('settings.sharepoint.save'), ['sharepoint_method' => 'local'])->assertForbidden();
    }

    public function test_local_mode_keeps_both_remote_configurations(): void
    {
        $saved = self::API_FIELDS + [
            'sharepoint_client_secret' => Crypt::encrypt('saved-client-secret'),
            'sharepoint_archive_email' => 'archive@example.org',
        ];
        $this->settings->set($saved);

        $this->actingAs(User::factory()->superuser()->create())
            ->post(route('settings.sharepoint.save'), [
                'sharepoint_method' => 'local',
                'sharepoint_archive_email' => 'invalid',
                'sharepoint_client_secret' => 'ignored',
                'sharepoint_drive_id' => null,
            ])
            ->assertRedirect(route('settings.sharepoint.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('settings', ['sharepoint_method' => 'local'] + $saved);
        $this->get(route('settings.index'))->assertOk()->assertSee(route('settings.sharepoint.index'))
            ->assertSee(trans('admin/settings/sharepoint.title'))->assertSee(trans('general.note_settings_help'));
    }

    public function test_email_mode_saves_only_the_archive_mailbox(): void
    {
        $this->settings->set(self::API_FIELDS);
        $email = ['sharepoint_method' => 'email', 'sharepoint_archive_email' => 'archive@example.org'];

        $this->actingAs(User::factory()->superuser()->create())
            ->post(route('settings.sharepoint.save'), $email)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('settings', $email + self::API_FIELDS);
    }

    public function test_api_mode_encrypts_a_new_secret_and_keeps_the_archive_mailbox(): void
    {
        $this->settings->set(['sharepoint_archive_email' => 'archive@example.org']);

        $this->actingAs(User::factory()->superuser()->create())
            ->post(route('settings.sharepoint.save'), self::API_FIELDS + ['sharepoint_client_secret' => 'new-client-secret'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('settings', self::API_FIELDS + ['sharepoint_archive_email' => 'archive@example.org']);
        $this->assertSame('new-client-secret', Crypt::decrypt(Setting::query()->value('sharepoint_client_secret')));
    }

    public function test_blank_api_secret_preserves_the_existing_ciphertext(): void
    {
        $secret = Crypt::encrypt('saved-client-secret');
        $this->settings->set(['sharepoint_method' => 'local', 'sharepoint_client_secret' => $secret]);

        $this->actingAs(User::factory()->superuser()->create())
            ->post(route('settings.sharepoint.save'), self::API_FIELDS + ['sharepoint_client_secret' => ''])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('settings', self::API_FIELDS + ['sharepoint_client_secret' => $secret]);
    }

    /** @return array<string, array{array<string, string>, list<string>}> */
    public static function invalid_settings(): array
    {
        return [
            'missing method' => [[], ['sharepoint_method']],
            'unknown method' => [['sharepoint_method' => 'unknown'], ['sharepoint_method']],
            'missing mailbox' => [['sharepoint_method' => 'email'], ['sharepoint_archive_email']],
            'invalid mailbox' => [['sharepoint_method' => 'email', 'sharepoint_archive_email' => 'invalid'], ['sharepoint_archive_email']],
            'missing secret' => [self::API_FIELDS, ['sharepoint_client_secret']],
            'missing identifiers' => [
                ['sharepoint_method' => 'api', 'sharepoint_client_secret' => 'new-client-secret'],
                ['sharepoint_tenant_id', 'sharepoint_client_id', 'sharepoint_site_id', 'sharepoint_drive_id'],
            ],
        ];
    }

    /**
     * @param  array<string, string>  $input
     * @param  list<string>  $fields
     */
    #[DataProvider('invalid_settings')]
    public function test_invalid_settings_do_not_save_or_flash_secrets(array $input, array $fields): void
    {
        $original = ['sharepoint_method' => 'local', 'sharepoint_client_secret' => null];
        $this->settings->set($original);

        $this->actingAs(User::factory()->superuser()->create())
            ->from(route('settings.sharepoint.index'))
            ->post(route('settings.sharepoint.save'), $input)
            ->assertRedirect(route('settings.sharepoint.index'))
            ->assertSessionHasErrors($fields)
            ->assertSessionMissing('_old_input.sharepoint_client_secret');

        $this->assertDatabaseHas('settings', $original);
    }

    public function test_locked_settings_cannot_be_saved(): void
    {
        config(['app.lock_passwords' => true]);
        $this->settings->set(['sharepoint_method' => 'email']);

        $this->actingAs(User::factory()->superuser()->create())
            ->post(route('settings.sharepoint.save'), ['sharepoint_method' => 'local'])
            ->assertRedirect(route('settings.sharepoint.index'))
            ->assertSessionHas('error')
            ->assertSessionMissing('success');

        $this->assertDatabaseHas('settings', ['sharepoint_method' => 'email']);
    }
}
