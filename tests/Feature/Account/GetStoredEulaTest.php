<?php

namespace Tests\Feature\Account;

use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\CheckoutAcceptance;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class GetStoredEulaTest extends TestCase
{
    public function test_download_reformats_legacy_agreements_and_preserves_the_original(): void
    {
        Storage::fake();
        $filename = 'legacy.pdf';
        $path = 'private_uploads/eula-pdfs/'.$filename;
        $original = '%PDF-1.7 <rdf:li xml:lang="x-default">Asset Acceptance: TAG-123</rdf:li>';
        Storage::put($path, $original);
        $acceptance = CheckoutAcceptance::factory()->accepted()->create([
            'stored_eula_file' => $filename,
            'stored_eula' => '<p>Terms at acceptance</p>',
            'note' => 'Recorded at acceptance',
            'signature_filename' => '',
        ]);
        $log = Actionlog::factory()->create([
            'action_type' => 'accepted', 'item_type' => Asset::class, 'item_id' => $acceptance->checkoutable_id,
            'target_type' => User::class, 'target_id' => $acceptance->assigned_to_id,
            'accept_signature' => '', 'filename' => $filename, 'created_by' => $acceptance->assigned_to_id,
        ]);
        $url = route('profile.storedeula.download', $filename);
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->get($url.'?original=1')->assertForbidden();
        $this->actingAs($acceptance->assignedTo);
        $copy = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertDownload('agreement-'.$log->id.'.pdf');
        $this->assertStringStartsWith('%PDF-', $copy->getContent());
        $this->assertStringContainsString(trans('portal.agreement').' #'.$acceptance->id, $copy->getContent());
        $this->assertSame($original, Storage::get($path));
        $archive = $this->get($url.'?original=1')->assertDownload($filename);
        $this->assertSame($original, file_get_contents($archive->getFile()->getPathname()));
        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('log.storedeula.download', ['filename' => $filename, 'inline' => 'true']))
            ->assertOk()->assertHeader('Content-Disposition', 'inline; filename="agreement-'.$log->id.'.pdf"');

        $acceptance->signature_filename = 'missing.png';
        $acceptance->save();
        $log->accept_signature = 'missing.png';
        $log->save();
        $this->assertInstanceOf(BinaryFileResponse::class, $this->get($url)->assertDownload($filename)->baseResponse);
        $acceptance->signature_filename = '';
        $acceptance->save();
        $log->accept_signature = '';
        $log->save();
        Storage::put($path, '%PDF-1.7 already formatted');
        $this->get($url)->assertDownload($filename);
    }

    public function test_requires_authentication(): void
    {
        // Give the setup middleware a user so it doesn't short-circuit
        // us to /setup before auth has a chance to run.
        User::factory()->create();

        $this->get(route('profile.storedeula.download', ['filename' => 'anything.pdf']))
            ->assertRedirect(route('login'));
    }

    public function test_nonexistent_filename_redirects_with_error(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('profile.storedeula.download', ['filename' => 'does-not-exist.pdf']))
            ->assertRedirect(route('home'));
    }

    /**
     * Regression for #19344: a regular end user without users.view
     * still needs to be able to download the EULA PDF for an asset
     * they themselves accepted. We can't verify the actual file bytes
     * come back without wiring a real file into storage_path(), so we
     * assert on the distinct downstream signal: authorization succeeds
     * (no 403), storage lookup misses, controller redirects back with
     * the "file does not exist" error. That's the exact response an
     * end user would see if their EULA PDF had been purged.
     */
    public function test_end_user_can_reach_download_flow_for_their_own_accepted_eula(): void
    {
        $endUser = User::factory()->create();
        $asset = Asset::factory()->create();
        $filename = 'accepted-user-'.uniqid().'.pdf';

        Actionlog::factory()->create([
            'action_type' => 'accepted',
            'item_id' => $asset->id,
            'item_type' => Asset::class,
            'target_id' => $endUser->id,
            'target_type' => User::class,
            'filename' => $filename,
        ]);

        $this->assertFalse($endUser->hasAccess('users.view'));

        $this->from(route('account'))
            ->actingAs($endUser)
            ->get(route('profile.storedeula.download', ['filename' => $filename]))
            ->assertRedirect(route('account'))
            ->assertSessionHas('error', trans('general.file_does_not_exist'));
    }

    public function test_end_user_cannot_download_someone_elses_eula(): void
    {
        $acceptingUser = User::factory()->create();
        $otherEndUser = User::factory()->create();
        $asset = Asset::factory()->create();
        $filename = 'someone-elses-'.uniqid().'.pdf';

        Actionlog::factory()->create([
            'action_type' => 'accepted',
            'item_id' => $asset->id,
            'item_type' => Asset::class,
            'target_id' => $acceptingUser->id,
            'target_type' => User::class,
            'filename' => $filename,
        ]);

        $this->actingAs($otherEndUser)
            ->get(route('profile.storedeula.download', ['filename' => $filename]))
            ->assertForbidden();
    }

    public function test_user_with_users_view_permission_can_reach_download_flow_for_any_eula(): void
    {
        $acceptingUser = User::factory()->create();
        $manager = User::factory()->viewUsers()->create();
        $asset = Asset::factory()->create();
        $filename = 'manager-download-'.uniqid().'.pdf';

        Actionlog::factory()->create([
            'action_type' => 'accepted',
            'item_id' => $asset->id,
            'item_type' => Asset::class,
            'target_id' => $acceptingUser->id,
            'target_type' => User::class,
            'filename' => $filename,
        ]);

        $this->from(route('account'))
            ->actingAs($manager)
            ->get(route('profile.storedeula.download', ['filename' => $filename]))
            ->assertRedirect(route('account'))
            ->assertSessionHas('error', trans('general.file_does_not_exist'));
    }

    public function test_filename_that_matches_a_non_acceptance_log_row_is_rejected(): void
    {
        $endUser = User::factory()->create();
        $filename = 'not-a-eula-'.uniqid().'.pdf';

        // A log row with the same filename but action_type != accepted
        // (e.g. a general file upload) must not be treated as an EULA
        // the end user is entitled to.
        Actionlog::factory()->create([
            'action_type' => 'uploaded',
            'item_id' => $endUser->id,
            'item_type' => User::class,
            'target_id' => $endUser->id,
            'target_type' => User::class,
            'filename' => $filename,
        ]);

        $this->actingAs($endUser)
            ->get(route('profile.storedeula.download', ['filename' => $filename]))
            ->assertRedirect(route('home'));
    }
}
