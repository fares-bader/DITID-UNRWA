<?php

namespace Tests\Feature;

use App\Models\Accessory;
use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\CmdbObject;
use App\Models\CmdbObjectType;
use App\Models\UnrwaAssetRequest;
use App\Models\User;
use App\Models\WarehouseTransferItem;
use App\Services\SharePointService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DeliveryWorkflowTest extends TestCase
{
    private function checkout(Asset $asset, User $user): Actionlog
    {
        return Actionlog::factory()->create(['action_type' => 'checkout', 'target_id' => $user->id, 'target_type' => User::class, 'item_id' => $asset->id]);
    }

    public function test_document_center_prints_assets_and_accessories_returned_together(): void
    {
        $this->freezeTime();
        $user = User::factory()->superuser()->create();
        $asset = Asset::factory()->create();
        $accessory = Accessory::factory()->create(['name' => 'USB docking station']);
        $return = ['action_type' => 'checkin from', 'target_type' => User::class, 'target_id' => $user->id];
        $receipt = Actionlog::factory()->create($return + ['item_id' => $asset->id]);
        $line = Actionlog::factory()->create($return + ['item_type' => Accessory::class, 'item_id' => $accessory->id]);
        Actionlog::factory()->create(['target_id' => User::factory()->create()->id] + $return);
        $this->checkout($asset, $user);
        $this->travel(1)->second();
        Actionlog::factory()->create($return);

        $url = route('hardware.checkin_receipt', $receipt);
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($user)->get(route('document.center'))->assertOk()->assertSee($url);
        $this->get($url)->assertOk()->assertSee($asset->model->name)->assertSee($asset->asset_tag)->assertSee($accessory->name)
            ->assertViewHas('allLogs', fn ($logs) => $logs->modelKeys() === [$receipt->id, $line->id]);
        $this->get(route('hardware.checkin_receipt', $line))->assertNotFound();
    }

    public function test_signed_documents_are_read_from_storage_and_legacy_remote_ids_still_work(): void
    {
        Storage::fake('local');
        $this->settings->set(['sharepoint_method' => 'email', 'sharepoint_archive_email' => null]);
        $user = User::factory()->superuser()->create(['locale' => 'ar-SA']);
        $log = $this->checkout(Asset::factory()->create(), $user);
        $url = route('document.center.download-signed', $log);
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($user)->get(route('document.center'))->assertOk()->assertSee(trans('general.note_archive_setup'))
            ->assertSee('aria-label="'.trans('general.load_note_filter').'"', false)
            ->assertSee('data-target="#uploadSignedModal"', false)
            ->assertSee('data-logid="'.$log->id.'"', false)
            ->assertSee('aria-label="'.trans('general.note_upload_signed').' · ISD/', false)
            ->assertSee(route('settings.sharepoint.index'));
        $this->post(route('document.center.upload-signed'), [
            'log_id' => $log->id, 'signed_file' => UploadedFile::fake()->image('receipt.png'),
        ])->assertSessionHasNoErrors()->assertSessionHas('warning', trans('general.note_archive_unconfigured'))->assertSessionMissing('success');
        Storage::assertExists('private_uploads/signed_notes/'.$log->refresh()->signed_note_path);
        $this->assertSame('internal', $log->signed_note_archive_status);
        $this->get(route('document.center'))->assertOk()->assertSee(trans('general.note_archive_unconfigured'));
        $this->get(route('document.center'))->assertOk()->assertSee('dir="rtl"', false)->assertSee('نسخة داخلية فقط')
            ->assertSee('aria-label="'.trans('general.note_view_signed').' · ISD/', false)
            ->assertDontSee('data-target="#uploadSignedModal"', false);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        Storage::delete('private_uploads/signed_notes/'.$log->signed_note_path);
        $this->get($url)->assertSessionHas('error');
        $log->signed_note_path = 'legacy-id';
        $log->signed_note_archive_status = null;
        $log->save();
        $this->mock(SharePointService::class)->shouldReceive('downloadFile')->once()->with('legacy-id')->andReturn(['content' => 'remote', 'type' => 'application/pdf']);
        $this->get($url)->assertOk()->assertContent('remote');
    }

    public function test_local_only_pdf_can_be_archived_once_after_sharepoint_is_configured(): void
    {
        $this->settings->set(['sharepoint_method' => 'local']);
        Storage::fake('local');
        Http::preventStrayRequests();
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => 'test-token']),
            'graph.microsoft.com/*' => Http::response(['id' => 'stored-copy'], 201),
        ]);
        $user = User::factory()->superuser()->create();
        $log = $this->checkout(Asset::factory()->create(), $user);
        $retry = route('document.center.archive-signed', $log);
        $pdf = "%PDF-1.4\n%%EOF";
        $this->actingAs($user)->post(route('document.center.upload-signed'), [
            'log_id' => $log->id, 'signed_file' => UploadedFile::fake()->createWithContent('signed.pdf', $pdf),
        ])->assertSessionHas('success', trans('general.note_local_saved'))->assertSessionMissing('warning');
        $name = $log->refresh()->signed_note_path;
        $this->assertSame('internal', $log->signed_note_archive_status);
        $this->get(route('document.center'))->assertOk()->assertSee(trans('general.note_local_storage'))->assertDontSee($retry);
        $this->get(route('document.center.download-signed', $log))->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertStreamedContent($pdf);
        $this->configureSharePoint();
        $this->get(route('document.center'))->assertOk()->assertSee($retry);
        $lock = Cache::lock('signed-note-archive:'.$log->id, 120);
        $this->assertTrue($lock->get());
        try {
            $this->post($retry)->assertSessionHas('warning', trans('general.note_archive_changed'));
        } finally {
            $lock->release();
        }
        Http::assertNothingSent();
        $this->post($retry)->assertSessionHas('success', trans('general.note_saved'));
        $this->assertSame('stored-copy', $log->refresh()->signed_note_sharepoint_id);
        $this->assertSame('sharepoint', $log->signed_note_archive_status);
        $this->assertSame($name, $log->signed_note_path);
        $this->assertSame($pdf, Storage::disk('local')->get('private_uploads/signed_notes/'.$name));
        $this->get(route('document.center'))->assertOk()->assertDontSee($retry);
        $this->post($retry)->assertSessionHas('warning', trans('general.note_archive_changed'));
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT' && $request->body() === $pdf
            && str_ends_with($request->url(), '/UNRWA_Signed_Notes/'.$name.':/content'));
        Http::assertSentCount(2);
    }

    public function test_rearchiving_requires_both_permissions_and_an_existing_local_file(): void
    {
        $this->configureSharePoint();
        Storage::fake('local');
        Http::fake();
        $admin = User::factory()->superuser()->create();
        $log = $this->checkout(Asset::factory()->create(), $admin);
        $log->signed_note_path = 'ISD_'.$log->id.'_Signed_missing.pdf';
        $log->signed_note_archive_status = 'internal';
        $log->save();
        $retry = route('document.center.archive-signed', $log);
        foreach (['upload_signed', 'download_signed'] as $permission) {
            $user = User::factory()->create(['permissions' => json_encode(['document_center.view' => '1', 'document_center.'.$permission => '1'])]);
            $this->actingAs($user)->get(route('document.center'))->assertOk()->assertDontSee($retry);
            $this->post($retry)->assertForbidden();
        }
        $this->actingAs($admin)->post($retry)->assertSessionHas('error', trans('general.note_missing'));
        $this->assertSame('internal', $log->refresh()->signed_note_archive_status);
        Http::assertNothingSent();
    }

    public function test_database_failure_does_not_leave_a_new_unlinked_file_or_replace_the_previous_copy(): void
    {
        $this->configureSharePoint();
        Http::fake();
        $disk = Storage::fake('local');
        $user = User::factory()->superuser()->create();
        $log = $this->checkout(Asset::factory()->create(), $user);
        $log->update(['signed_note_path' => 'prior.pdf']);
        $disk->put('private_uploads/signed_notes/prior.pdf', 'original');
        Actionlog::updated(function (Actionlog $record) use ($log): void {
            if ($record->is($log)) {
                throw new \RuntimeException('Cannot commit signed document metadata');
            }
        });

        $this->actingAs($user)->post(route('document.center.upload-signed'), [
            'log_id' => $log->id, 'signed_file' => UploadedFile::fake()->image('signed.png'),
        ])->assertSessionHas('error', trans('general.note_link_failed'));
        $this->assertSame('prior.pdf', $log->refresh()->signed_note_path);
        $this->assertSame(['private_uploads/signed_notes/prior.pdf'], $disk->allFiles());
        $this->assertSame('original', $disk->get('private_uploads/signed_notes/prior.pdf'));
        Http::assertNothingSent();
    }

    private function configureSharePoint(): void
    {
        $this->settings->set([
            'sharepoint_method' => 'api', 'sharepoint_tenant_id' => 'tenant', 'sharepoint_client_id' => 'client',
            'sharepoint_client_secret' => Crypt::encrypt('test-value'), 'sharepoint_site_id' => 'site', 'sharepoint_drive_id' => 'drive',
        ]);
    }

    public function test_signed_return_is_stored_locally_before_upload_and_can_be_recovered_from_sharepoint(): void
    {
        $this->configureSharePoint();
        Storage::fake('local');
        $user = User::factory()->superuser()->create();
        $log = Actionlog::factory()->create(['action_type' => 'checkin from', 'target_type' => User::class, 'target_id' => $user->id]);
        $file = UploadedFile::fake()->image('return.png');
        $bytes = $file->get();
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => 'test-token']),
            'graph.microsoft.com/*' => function (Request $request) use ($log, $bytes) {
                if ($request->method() === 'GET') {
                    $this->assertStringEndsWith('/items/remote-id/content', $request->url());

                    return Http::response($bytes, 200, ['Content-Type' => 'image/png']);
                }

                $name = $log->refresh()->signed_note_path;
                $this->assertStringStartsWith('RTN_', $name);
                $this->assertSame($bytes, Storage::disk('local')->get('private_uploads/signed_notes/'.$name));
                $this->assertSame('PUT', $request->method());
                $this->assertStringEndsWith('/UNRWA_Signed_Notes/'.$name.':/content', $request->url());
                $this->assertSame($bytes, $request->body());

                return Http::response(['id' => 'remote-id'], 201);
            },
        ]);
        $this->actingAs($user)->post(route('document.center.upload-signed'), [
            'log_id' => $log->id, 'signed_file' => $file,
        ])->assertSessionHas('success', trans('general.note_saved'));
        $this->assertSame('remote-id', $log->refresh()->signed_note_sharepoint_id);
        $this->get(route('document.center'))->assertOk()->assertSee(trans('general.note_status_sharepoint'));
        $url = route('document.center.download-signed', $log);
        $this->get($url)->assertOk()->assertStreamedContent($bytes);
        Http::assertSentCount(2);
        Storage::disk('local')->delete('private_uploads/signed_notes/'.$log->signed_note_path);
        $this->get($url)->assertOk()->assertContent($bytes);
    }

    public static function archiveFailures(): array
    {
        return [
            'missing account' => ['unconfigured'],
            'authentication refused' => ['authentication'],
            'upload unavailable' => ['upload'],
            'missing confirmation' => ['missing-id'],
            'mail transport failed' => ['mail'],
            'mail disabled' => ['log'],
            'only simulated backup mailers' => ['failover'],
        ];
    }

    #[DataProvider('archiveFailures')]
    public function test_archive_failures_leave_a_downloadable_internal_copy(string $failure): void
    {
        config(['filesystems.default' => 'other']);
        Storage::fake('other');
        Storage::fake('local');
        $user = User::factory()->superuser()->create();
        $log = $this->checkout(Asset::factory()->create(), $user);
        $file = UploadedFile::fake()->image('signed.png');
        Http::fake([
            'login.microsoftonline.com/*' => $failure === 'authentication' ? Http::response([], 401) : Http::response(['access_token' => 'token']),
            'graph.microsoft.com/*' => Http::response([], $failure === 'missing-id' ? 201 : 503),
        ]);
        if (in_array($failure, ['mail', 'log', 'failover'], true)) {
            $this->settings->set(['sharepoint_method' => 'email', 'sharepoint_archive_email' => 'archive@example.org']);
            config(['mail.default' => $failure === 'log' ? 'log' : 'failover']);
            if ($failure === 'mail') {
                Mail::shouldReceive('mailer')->once()->with('smtp')->andReturnSelf();
                Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('Mail unavailable'));
            } else {
                config(['mail.mailers.failover.mailers' => ['array', 'log']]);
                Mail::shouldReceive('mailer')->never();
            }
        } elseif ($failure === 'unconfigured') {
            $this->settings->set(['sharepoint_method' => 'api']);
        } else {
            $this->configureSharePoint();
        }
        $warning = in_array($failure, ['unconfigured', 'log', 'failover'], true) ? 'general.note_archive_unconfigured' : 'general.note_archive_failed';
        $this->actingAs($user)->post(route('document.center.upload-signed'), [
            'log_id' => $log->id, 'signed_file' => $file,
        ])->assertSessionHas('warning', trans($warning))->assertSessionMissing('success');
        $this->assertSame('internal', $log->refresh()->signed_note_archive_status);
        $this->assertNull($log->signed_note_sharepoint_id);
        Storage::disk('other')->assertMissing('private_uploads/signed_notes/'.$log->signed_note_path);
        $this->get(route('document.center.download-signed', $log))->assertOk()->assertStreamedContent($file->get());
        Http::assertSentCount(match ($failure) {
            'authentication' => 1, 'upload', 'missing-id' => 2, default => 0,
        });
    }

    public function test_local_write_failure_preserves_the_existing_document_and_stops_external_delivery(): void
    {
        $this->configureSharePoint();
        Http::fake();
        $user = User::factory()->superuser()->create();
        $log = $this->checkout(Asset::factory()->create(), $user);
        $log->update(['signed_note_path' => 'prior.pdf']);
        $disk = $this->mock(FilesystemAdapter::class);
        $disk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::set('local', $disk);
        $this->actingAs($user)->post(route('document.center.upload-signed'), [
            'log_id' => $log->id, 'signed_file' => UploadedFile::fake()->image('signed.png'),
        ])->assertSessionHas('error', trans('general.note_save_failed'))->assertSessionMissing('success')->assertSessionMissing('warning');
        $this->assertSame('prior.pdf', $log->refresh()->signed_note_path);
        Http::assertNothingSent();
    }

    public function test_archive_email_is_distinguished_from_sharepoint_confirmation(): void
    {
        Storage::fake('local');
        $this->settings->set(['sharepoint_method' => 'email', 'sharepoint_archive_email' => 'archive@example.org']);
        $transport = new ArrayTransport;
        Mail::extend('testarchive', fn () => $transport);
        config(['mail.default' => 'testarchive', 'mail.mailers.testarchive.transport' => 'testarchive']);
        $user = User::factory()->superuser()->create();
        $log = $this->checkout(Asset::factory()->create(), $user);
        $file = UploadedFile::fake()->image('receipt.png');
        $bytes = $file->get();
        $this->actingAs($user)->post(route('document.center.upload-signed'), [
            'log_id' => $log->id, 'signed_file' => $file,
        ])->assertSessionHas('success', trans('general.note_emailed'));
        $message = $transport->messages()->sole()->getOriginalMessage();
        $this->assertSame('archive@example.org', $message->getTo()[0]->getAddress());
        $this->assertSame($log->refresh()->signed_note_path, $message->getAttachments()[0]->getFilename());
        $this->assertSame($bytes, $message->getAttachments()[0]->getBody());
        $this->assertSame('emailed', $log->signed_note_archive_status);
        $this->post(route('document.center.archive-signed', $log))->assertSessionHas('warning', trans('general.note_archive_changed'));
        $this->assertCount(1, $transport->messages());
        $this->assertNull($log->signed_note_sharepoint_id);
        $this->get(route('document.center'))->assertOk()->assertSee(trans('general.note_status_emailed'))->assertDontSee(trans('general.note_status_sharepoint'));
    }

    public function test_signed_upload_requires_permission_and_a_valid_file_before_archiving(): void
    {
        Storage::fake('local');
        Http::fake();
        $this->configureSharePoint();
        $viewer = User::factory()->create(['permissions' => '{"document_center.view":"1"}']);
        $log = $this->checkout(Asset::factory()->create(), $viewer);
        $url = route('document.center.upload-signed');
        $this->actingAs($viewer)->get(route('document.center'))->assertOk()->assertDontSee('id="uploadSignedModal"', false);
        $this->post($url, ['log_id' => $log->id, 'signed_file' => UploadedFile::fake()->image('signed.png')])->assertForbidden();
        $this->actingAs(User::factory()->superuser()->create())->post($url, [
            'log_id' => $log->id, 'signed_file' => UploadedFile::fake()->create('invalid.txt'),
        ])->assertSessionHasErrors('signed_file');
        $this->assertNull($log->refresh()->signed_note_path);
        Http::assertNothingSent();
    }

    public function test_old_request_prints_its_original_checkout_after_reassignment(): void
    {
        $user = User::factory()->superuser()->create();
        $asset = Asset::factory()->create();
        $original = $this->checkout($asset, $user);
        $latest = $this->checkout($asset, User::factory()->create());
        $request = UnrwaAssetRequest::create(['user_id' => $user->id, 'quantity' => 1, 'category_id' => $asset->model->category_id,
            'status' => 'Fulfilled', 'fulfilled_asset_id' => $asset->id, 'fulfilled_at' => now()]);
        $request->fulfilledAssets()->attach($asset, ['checkout_action_log_id' => $original->id, 'batch_id' => Str::uuid()]);
        $this->actingAs($user);
        foreach ([route('unrwa.requests.manage'), route('unrwa.requests.show', $request)] as $url) {
            $this->get($url)->assertOk()->assertSee(route('hardware.loadnote', $original))->assertDontSee(route('hardware.loadnote', $latest));
        }
        $request->fulfilledAssets()->detach();
        $this->get(route('unrwa.requests.show', $request))->assertOk()->assertDontSee(route('hardware.loadnote', $latest));
    }

    public function test_printing_keeps_a_legacy_checkout_separate_from_a_request_in_the_same_second(): void
    {
        $this->freezeTime();
        $user = User::factory()->superuser()->create();
        $legacy = $this->checkout(Asset::factory()->create(), $user);
        $asset = Asset::factory()->create();
        $first = $this->checkout($asset, $user);
        $this->travel(2)->seconds();
        $second = $this->checkout(Asset::factory()->create(), $user);
        $request = UnrwaAssetRequest::create(['user_id' => $user->id, 'category_id' => $asset->model->category_id]);
        $batch = Str::uuid();
        foreach ([$first, $second] as $log) {
            $request->fulfilledAssets()->attach($log->item_id, ['checkout_action_log_id' => $log->id, 'batch_id' => $batch]);
        }
        $this->actingAs($user);
        foreach ([$legacy->id => [$legacy->id], $first->id => [$first->id, $second->id]] as $id => $expected) {
            $this->get(route('hardware.loadnote', $id))->assertOk()->assertDontSee('qrserver.com')->assertDontSee('>QR<', false)
                ->assertSee('GOODS DESCRIPTION')->assertViewHas('allLogs', fn ($logs) => $logs->modelKeys() === $expected);
            $this->post(route('document.center.load-note.combined'), ['selection_mode' => 'selected', 'target_user_id' => $user->id, 'log_ids' => [$id]])
                ->assertOk()->assertDontSee('qrserver.com')->assertDontSee('>QR<', false)
                ->assertSee('GOODS DESCRIPTION')->assertViewHas('allLogs', fn ($logs) => $logs->modelKeys() === $expected);
        }
    }

    public function test_pending_transfer_is_excluded_from_request_counts_and_fulfillment(): void
    {
        $user = User::factory()->superuser()->create();
        $asset = Asset::factory()->create();
        $reserved = Asset::factory()->create(['model_id' => $asset->model_id]);
        WarehouseTransferItem::factory()->create(['item_id' => $reserved->id]);
        $request = UnrwaAssetRequest::create(['user_id' => $user->id, 'model_id' => $asset->model_id, 'category_id' => $asset->model->category_id, 'quantity' => 1]);
        $this->actingAs($user)->get(route('unrwa.requests.manage'))->assertOk()->assertViewHas('requests', fn ($rows) => $rows->first()->available_count == 1);
        $this->get(route('unrwa.requests.create'))->assertOk()->assertViewHas('models', fn ($rows) => $rows->find($asset->model_id)->available_count == 1);
        $this->get(route('unrwa.requests.fulfill', $request))->assertOk()->assertViewHas('availableAssets', fn ($items) => $items->modelKeys() === [$asset->id]);
        $this->post(route('unrwa.requests.bulk-fulfill'), ['request_ids' => [$request->id]])->assertOk()->assertViewHas('requests', fn ($rows) => $rows->first()->availableAssets->modelKeys() === [$asset->id]);
    }

    public function test_document_search_and_pagination_keep_entire_batches_and_totals_beyond_2000_rows(): void
    {
        $user = User::factory()->superuser()->create();
        $asset = Asset::factory()->create(['asset_tag' => 'ORIGINAL-TAG']);
        $first = $this->checkout($asset, $user);
        $other = Asset::factory()->create();
        $second = $this->checkout($other, $user);
        $request = UnrwaAssetRequest::create(['user_id' => $user->id, 'category_id' => $asset->model->category_id]);
        $batch = Str::uuid();
        foreach ([$first, $second] as $log) {
            $request->fulfilledAssets()->attach($log->item_id, ['checkout_action_log_id' => $log->id, 'batch_id' => $batch]);
        }
        $rows = [];
        for ($i = 1; $i <= 2000; $i++) {
            $rows[] = ['target_type' => User::class, 'target_id' => $user->id, 'item_type' => Asset::class, 'item_id' => $other->id, 'action_type' => 'checkout', 'created_at' => now()->addSeconds($i), 'created_by' => $user->id];
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('action_logs')->insert($chunk);
        }
        $this->actingAs($user)->get(route('document.center', ['page' => 81]))->assertOk()->assertSee($asset->asset_tag)
            ->assertViewHas('reportStats', fn ($stats) => $stats['notes'] == 2001 && $stats['delivery_items'] == 2002 && $stats['recipients'] == 1);
        $this->get(route('document.center', ['sort' => 'quantity', 'direction' => 'desc']))->assertOk()
            ->assertViewHas('groupedLogs', fn ($groups) => $groups->first()->count() === 2);
        $this->get(route('document.center', ['sort' => 'issuer', 'direction' => 'asc']))->assertOk();
        $this->get(route('document.center', ['q' => $asset->asset_tag]))->assertOk()->assertSee($other->asset_tag)
            ->assertViewHas('groupedLogs', fn ($groups) => $groups->count() === 1 && $groups->first()->count() === 2);
    }

    public function test_cmdb_index_and_lookups_page_search_and_exclude_the_current_object(): void
    {
        $admin = User::factory()->superuser()->create();
        $type = CmdbObjectType::create(['name' => 'Router', 'icon' => 'fas fa-server', 'schema_definition' => []]);
        for ($i = 1; $i <= 52; $i++) {
            $object = CmdbObject::create(['name' => 'Unit '.str_pad($i, 2, '0', STR_PAD_LEFT), 'attributes' => ['code' => 'A'.$i], 'type_id' => $type->id, 'created_by' => $admin->id]);
        }
        $asset = Asset::factory()->create(['asset_tag' => 'FIND-REMOTE-TAG']);
        $this->actingAs($admin)->get(route('cmdb.objects.index'))->assertOk()->assertSee('Unit 52')->assertDontSee('Unit 01')->assertDontSee('FIND-REMOTE-TAG');
        $this->get(route('cmdb.objects.index', ['q' => 'Unit 01']))->assertOk()->assertSee('Unit 01')->assertDontSee('Unit 52');
        $this->get(route('cmdb.objects.show', $object))->assertOk()->assertSee('id="history"', false)
            ->assertSee('aria-label="'.trans('cmdb.edit').'"', false)
            ->assertSee('title="'.trans('general.cmdb_back').'"', false);
        $url = route('api.cmdb.selectlist', ['type' => 'objects', 'exclude' => $object->id]);
        $this->actingAsForApi($admin)->getJson($url)->assertOk()->assertJsonPath('pagination.more', true)->assertJsonPath('total_count', 51);
        $this->getJson($url.'&page=2')->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('results.0.text', 'Unit 51');
        $this->getJson(route('api.cmdb.selectlist', ['type' => 'assets', 'search' => 'REMOTE-TAG']))->assertOk()->assertJsonPath('results.0.id', $asset->id);
    }

    public function test_list_and_link_search_permissions_are_required(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('document.center'))->assertForbidden();
        $this->get(route('cmdb.objects.index'))->assertForbidden();
        $this->get(route('unrwa.requests.manage'))->assertForbidden();
        $this->actingAsForApi($user)->getJson(route('api.cmdb.selectlist', 'objects'))->assertForbidden();
    }

    public function test_request_filters_work_across_pages_and_combine_with_batch_filter(): void
    {
        $admin = User::factory()->superuser()->create();
        $asset = Asset::factory()->create();
        $data = ['user_id' => $admin->id, 'category_id' => $asset->model->category_id, 'quantity' => 1];
        $request = UnrwaAssetRequest::create($data + ['notes' => 'rare note']);
        $request->fulfilledAssets()->attach($asset, ['batch_id' => Str::uuid()]);
        for ($i = 0; $i < 26; $i++) {
            UnrwaAssetRequest::create($data);
        }
        $this->actingAs($admin)->get(route('unrwa.requests.manage'))->assertOk()->assertDontSee('rare note')->assertViewHas('requests', fn ($page) => $page->total() === 27 && $page->count() === 25);
        $this->get(route('unrwa.requests.manage', ['q' => 'rare', 'status' => 'Pending', 'group' => 'grouped']))->assertOk()->assertSee('rare note');
        $this->get(route('unrwa.requests.manage', ['group' => 'individual']))->assertOk()->assertViewHas('requests', fn ($page) => $page->total() === 26);
    }
}
