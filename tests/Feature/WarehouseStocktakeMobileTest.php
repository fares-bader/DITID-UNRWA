<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use App\Models\Location;
use App\Models\User;
use App\Models\WarehouseStocktake;
use App\Models\WarehouseStocktakeEvent;
use App\Models\WarehouseStocktakeItem;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class WarehouseStocktakeMobileTest extends TestCase
{
    private WarehouseStocktake $stocktake;

    private WarehouseStocktakeItem $line;

    private User $manager;

    private string $sync;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = User::factory()->create();
        $warehouse = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $this->manager->id]);
        $this->stocktake = WarehouseStocktake::factory()->create(['location_id' => $warehouse->id, 'created_by' => $this->manager->id]);
        $this->line = WarehouseStocktakeItem::factory()->for($this->stocktake, 'stocktake')->create();
        $this->sync = route('warehouse-stocktakes.sync', $this->stocktake);
        $this->actingAs($this->manager);
    }

    /** @return array{user_id: int, operation_id: string, item_id: int, quantity: int, version: int, note: string} */
    private function operation(): array
    {
        return [
            'user_id' => $this->manager->id, 'operation_id' => (string) Str::uuid(),
            'item_id' => $this->line->id, 'quantity' => 0, 'version' => 0, 'note' => 'Rechecked',
        ];
    }

    public function test_page_renders_and_only_the_mobile_page_enables_the_camera(): void
    {
        $this->withMiddleware(SecurityHeaders::class);
        $mobile = route('warehouse-stocktakes.mobile', $this->stocktake);
        $this->get(route('warehouse-stocktakes.show', $this->stocktake))->assertOk()->assertSee($mobile)
            ->assertHeaderMissing('Permissions-Policy');
        $shell = $this->get($mobile)->assertOk()->assertHeader('X-Stocktake-Shell', '1')
            ->assertHeader('Permissions-Policy', 'camera=(self), microphone=()')
            ->assertSee('stocktake-worker.js')->assertSee('ZXing.BrowserMultiFormatReader')
            ->assertSee('placeholder="'.trans('stocktakes.not_set').'"', false)
            ->assertDontSee('src="https://', false)->assertDontSee(csrf_token())
            ->assertDontSee($this->stocktake->title)->assertDontSee($this->line->asset_tag);
        $this->assertTrue($shell->headers->hasCacheControlDirective('no-store'));
    }

    public function test_closed_stocktake_remains_accessible_in_arabic_to_review_pending_counts(): void
    {
        $this->manager->update(['locale' => 'ar-SA']);
        $this->stocktake->update(['status' => WarehouseStocktake::SUBMITTED]);
        $mobile = route('warehouse-stocktakes.mobile', $this->stocktake);
        $this->get(route('warehouse-stocktakes.show', $this->stocktake))->assertOk()->assertSee($mobile);
        $this->get($mobile)->assertOk()->assertSee('dir="rtl"', false)->assertSee('الجرد الميداني');
        $this->getJson(route('warehouse-stocktakes.manifest', $this->stocktake))->assertOk()->assertJsonPath('status', 'submitted');
        $this->postJson($this->sync, $this->operation())->assertUnprocessable();
        $this->assertNull($this->line->fresh()->counted_quantity);
    }

    public function test_manifest_contains_only_countable_session_rows_and_the_current_identity(): void
    {
        WarehouseStocktakeItem::factory()->for($this->stocktake, 'stocktake')->create(['countable' => false]);
        WarehouseStocktakeItem::factory()->create();
        $response = $this->getJson(route('warehouse-stocktakes.manifest', $this->stocktake))
            ->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.id', $this->line->id)
            ->assertJsonPath('items.0.item_id', $this->line->item_id)->assertJsonPath('items.0.version', 0)
            ->assertJsonPath('items.0.counted_quantity', null)->assertJsonMissingPath('items.0.snapshot')
            ->assertJsonPath('user_id', $this->manager->id)->assertJsonPath('stocktake_id', $this->stocktake->id)
            ->assertJsonPath('status', 'open')->assertJsonPath('csrf_token', csrf_token());
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_mobile_access_requires_count_permission_and_the_original_user(): void
    {
        $staff = User::factory()->create(['permissions' => json_encode(['warehouse_stocktakes.view' => 1])]);
        $staff->inventoryDashboardWarehouseGrants()->sync([$this->stocktake->location_id]);
        $mobile = route('warehouse-stocktakes.mobile', $this->stocktake);
        $this->actingAs($staff)->get(route('warehouse-stocktakes.show', $this->stocktake))->assertOk()->assertDontSee($mobile);
        $this->get($mobile)->assertForbidden();
        $this->getJson(route('warehouse-stocktakes.manifest', $this->stocktake))->assertForbidden();
        $this->postJson($this->sync, ['user_id' => $staff->id] + $this->operation())->assertForbidden();
        $this->actingAs($this->manager)->postJson($this->sync, ['user_id' => $staff->id] + $this->operation())->assertForbidden();
        $this->assertNull($this->line->fresh()->counted_quantity);
    }

    public function test_multipart_sync_is_idempotent_preserves_photos_and_authorizes_their_retrieval(): void
    {
        Storage::fake('local');
        $photo = UploadedFile::fake()->image('shelf.jpg');
        $payload = $this->operation() + ['photo' => $photo];
        $headers = ['Accept' => 'application/json'];
        $this->post($this->sync, $payload, $headers)->assertOk()->assertJsonPath('item.version', 1)
            ->assertJsonPath('item.counted_quantity', 0)->assertJsonPath('item.note', 'Rechecked');
        $this->stocktake->update(['status' => WarehouseStocktake::SUBMITTED]);
        $this->post($this->sync, $payload, $headers)->assertOk()->assertJsonPath('item.version', 1);
        $this->post($this->sync, ['quantity' => 1] + $payload, $headers)->assertUnprocessable();
        $event = $this->stocktake->events()->sole();
        $this->assertSame($this->line->id, $event->warehouse_stocktake_item_id);
        $this->assertSame($this->manager->id, $event->actor_id);
        $this->assertSame('counted', $event->event_type);
        $this->assertSame(0, $event->new_quantity);
        $this->assertSame(1, $event->metadata['version']);
        $this->assertSame([$event->photo_path], Storage::disk('local')->allFiles());
        $url = route('warehouse-stocktakes.photo', [$this->stocktake, $event]);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertStreamedContent($photo->get());
        WarehouseStocktakeEvent::factory()->count(51)->for($this->stocktake, 'stocktake')->create(['actor_id' => $this->manager->id]);
        $this->get(route('warehouse-stocktakes.show', $this->stocktake))->assertOk()->assertSee($url);
        $other = WarehouseStocktake::factory()->create(['location_id' => $this->stocktake->location_id]);
        $this->get(route('warehouse-stocktakes.photo', [$other, $event]))->assertNotFound();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    }

    public function test_desktop_edit_causes_conflict_that_requires_an_explicit_retry_against_the_new_version(): void
    {
        Storage::fake('local');
        $this->post(route('warehouse-stocktakes.count', [$this->stocktake, $this->line]), ['quantity' => 1, 'version' => 0, 'note' => 'Desk'])->assertSessionHasNoErrors();
        $this->post($this->sync, $this->operation() + ['photo' => UploadedFile::fake()->image('new.png')], ['Accept' => 'application/json'])
            ->assertConflict()->assertJsonPath('item.version', 1)->assertJsonPath('item.counted_quantity', 1)->assertJsonPath('item.note', 'Desk');
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(1, $this->stocktake->events()->count());
        $this->postJson($this->sync, ['version' => 1] + $this->operation())->assertOk()->assertJsonPath('item.version', 2);
        $this->assertSame(0, $this->line->fresh()->counted_quantity);
        $this->assertSame(1, $this->stocktake->events()->first()->old_quantity);
    }

    public function test_invalid_quantities_foreign_rows_closed_sessions_and_non_images_are_rejected(): void
    {
        Storage::fake('local');
        $other = WarehouseStocktakeItem::factory()->create();
        $this->postJson($this->sync, ['item_id' => $other->id] + $this->operation())->assertNotFound();
        $this->postJson($this->sync, ['quantity' => 2] + $this->operation())->assertUnprocessable();
        $this->postJson($this->sync, ['quantity' => -1] + $this->operation())->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->post($this->sync, ['photo' => UploadedFile::fake()->create('report.pdf', 32, 'application/pdf')] + $this->operation(), ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('photo');
        $this->line->update(['countable' => false]);
        $this->postJson($this->sync, $this->operation())->assertUnprocessable();
        $this->line->update(['countable' => true]);
        $this->stocktake->update(['status' => WarehouseStocktake::APPROVED]);
        $this->postJson($this->sync, $this->operation())->assertUnprocessable()->assertJsonPath('message', trans('stocktakes.not_open'));
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertNull($this->line->fresh()->counted_quantity);
        $this->assertSame(0, $this->stocktake->events()->count());
    }

    public function test_photo_write_failure_does_not_commit_the_count(): void
    {
        $disk = $this->mock(FilesystemAdapter::class);
        $disk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::set('local', $disk);
        $this->post($this->sync, ['photo' => UploadedFile::fake()->image('shelf.png')] + $this->operation(), ['Accept' => 'application/json'])->assertStatus(503);
        $this->assertNull($this->line->fresh()->counted_quantity);
        $this->assertSame(0, $this->stocktake->events()->count());
    }
}
