<?php

namespace Tests\Feature;

use App\Models\Accessory;
use App\Models\AccessoryCheckout;
use App\Models\Asset;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\License;
use App\Models\LicenseSeat;
use App\Models\Location;
use App\Models\Statuslabel;
use App\Models\User;
use App\Models\WarehouseStocktake;
use App\Models\WarehouseStocktakeItem;
use App\Models\WarehouseTransfer;
use Tests\TestCase;

class WarehouseStocktakesTest extends TestCase
{
    /** @return array{manager: User, warehouse: Location, stocktake: WarehouseStocktake, asset: Asset, accessory: Accessory} */
    private function makeStocktakeSession(): array
    {
        $manager = User::factory()->create();
        $warehouse = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $asset = Asset::factory()->create(['location_id' => $warehouse->id, 'serial' => 'SERIAL-STOCKTAKE']);
        $accessory = Accessory::factory()->create(['location_id' => $warehouse->id, 'qty' => 5]);
        $this->actingAs($manager)->post(route('warehouse-stocktakes.store'), ['location_id' => $warehouse->id, 'title' => 'December warehouse count'])->assertSessionHasNoErrors()->assertRedirect();
        $stocktake = WarehouseStocktake::latest('id')->firstOrFail();

        return compact('manager', 'warehouse', 'stocktake', 'asset', 'accessory');
    }

    public function test_pages_render_and_templates_have_translations(): void
    {
        $data = $this->makeStocktakeSession();
        foreach (['index', 'create', 'show'] as $page) {
            $this->get(route('warehouse-stocktakes.'.$page, $page === 'show' ? $data['stocktake'] : []))->assertOk();
            $view = file_get_contents(resource_path('views/warehouse-stocktakes/'.$page.'.blade.php'));
            $this->assertIsArray(token_get_all(app('blade.compiler')->compileString($view), TOKEN_PARSE));
            preg_match_all("/trans\('stocktakes\.([a-z_]+)'\)/", $view, $matches);
            foreach (['en-US', 'ar-SA'] as $locale) {
                $translations = require resource_path('lang/'.$locale.'/stocktakes.php');
                foreach ($matches[1] as $key) {
                    $this->assertArrayHasKey($key, $translations, $locale.': '.$key);
                }
            }
        }
        $this->get(route('warehouse-stocktakes.index'))->assertOk()
            ->assertSee('aria-label="'.trans('stocktakes.details').' #'.$data['stocktake']->id.'"', false)
            ->assertSee('title="'.trans('stocktakes.new').'"', false);
        $this->get(route('warehouse-stocktakes.show', $data['stocktake']))->assertOk()
            ->assertSee('aria-label="'.trans('stocktakes.export').'"', false)
            ->assertSee('href="'.route('warehouse-stocktakes.export', $data['stocktake']).'"', false)
            ->assertSeeText(trans('stocktakes.save_page'));
        $this->get(route('warehouse-stocktakes.export', $data['stocktake']))->assertOk()->assertDownload('warehouse-stocktake-'.$data['stocktake']->id.'.csv');
    }

    public function test_pages_and_all_actions_require_warehouse_access(): void
    {
        $data = $this->makeStocktakeSession();
        $stocktake = $data['stocktake'];
        $item = $stocktake->items()->firstOrFail();
        $this->actingAs(User::factory()->create());
        foreach (['index', 'create', 'show', 'export'] as $page) {
            $this->get(route('warehouse-stocktakes.'.$page, in_array($page, ['show', 'export'], true) ? $stocktake : []))->assertForbidden();
        }
        foreach (['submit', 'approve', 'reopen', 'refresh'] as $action) {
            $this->post(route('warehouse-stocktakes.'.$action, $stocktake))->assertForbidden();
        }
        $this->postJson(route('warehouse-stocktakes.scan', $stocktake), ['field' => 'asset_tag', 'key' => $data['asset']->asset_tag])->assertForbidden();
        $this->post(route('warehouse-stocktakes.count', [$stocktake, $item]), ['quantity' => 1, 'version' => 0])->assertForbidden();
        $this->post(route('warehouse-stocktakes.extra', $stocktake), ['type' => 'assets', 'name' => 'Extra', 'quantity' => 1, 'note' => 'Found'])->assertForbidden();
        $this->post(route('warehouse-stocktakes.cancel', $stocktake), ['reason' => 'Test'])->assertForbidden();
        $this->post(route('warehouse-stocktakes.store'), ['location_id' => $data['warehouse']->id, 'title' => 'Forbidden'])->assertForbidden();
    }

    public function test_snapshot_includes_physical_stock_and_reservations_but_excludes_checked_out_and_nested_warehouses(): void
    {
        $manager = User::factory()->create();
        $warehouse = Location::factory()->create(['is_warehouse' => true, 'manager_id' => $manager->id]);
        $shelf = Location::factory()->create(['parent_id' => $warehouse->id]);
        $nested = Location::factory()->create(['is_warehouse' => true, 'parent_id' => $warehouse->id]);
        $asset = Asset::factory()->create(['location_id' => $shelf->id, 'status_id' => Statuslabel::factory()->pending()->create()->id]);
        $checkedOut = Asset::factory()->assignedToUser()->create(['location_id' => $warehouse->id]);
        $nestedAsset = Asset::factory()->create(['location_id' => $nested->id]);
        $deleted = Asset::factory()->create(['location_id' => $warehouse->id]);
        $deleted->delete();
        $accessory = Accessory::factory()->create(['location_id' => $warehouse->id, 'qty' => 10]);
        AccessoryCheckout::factory()->create(['accessory_id' => $accessory->id]);
        $consumable = Consumable::factory()->create(['location_id' => $shelf->id, 'qty' => 8]);
        $consumable->users()->attach(User::factory()->create()->id, ['created_by' => $manager->id]);
        $component = Component::factory()->create(['location_id' => $warehouse->id, 'qty' => 6]);
        $component->assets()->attach($checkedOut->id, ['assigned_qty' => 2, 'created_by' => $manager->id]);
        $license = License::factory()->create(['location_id' => $warehouse->id, 'seats' => 4]);
        $seats = $license->licenseseats()->orderBy('id')->get();
        $seats[0]->update(['assigned_to' => User::factory()->create()->id]);
        $transfer = WarehouseTransfer::factory()->create(['source_location_id' => $warehouse->id]);
        $transfer->items()->createMany([
            ['item_type' => Accessory::class, 'item_id' => $accessory->id, 'quantity' => 3],
            ['item_type' => Asset::class, 'item_id' => $asset->id, 'quantity' => 1],
            ['item_type' => LicenseSeat::class, 'item_id' => $seats[1]->id, 'quantity' => 1],
        ]);
        $this->actingAs($manager)->post(route('warehouse-stocktakes.store'), ['location_id' => $warehouse->id, 'title' => 'All types'])->assertRedirect();
        $stocktake = WarehouseStocktake::latest('id')->firstOrFail();
        foreach (['assets' => 1, 'accessories' => 9, 'consumables' => 7, 'components' => 4, 'licenses' => 3] as $type => $quantity) {
            $line = $stocktake->items()->where('item_type', $type)->firstOrFail();
            $this->assertSame($quantity, $line->expected_quantity, $type);
            $this->assertNull($line->counted_quantity);
        }
        $this->assertSame($asset->id, $stocktake->items()->where('item_type', 'assets')->firstOrFail()->item_id);
        $this->assertDatabaseCount('warehouse_stocktake_items', 5);
        $this->assertNull($stocktake->items()->where('item_id', $nestedAsset->id)->where('item_type', 'assets')->first());
        $licenseLine = $stocktake->items()->where('item_type', 'licenses')->sole();
        $this->assertSame($license->category->name, $licenseLine->snapshot['category']);
        $this->assertSame($seats->slice(1)->pluck('id')->all(), $licenseLine->snapshot['seat_ids']);
        $this->post(route('warehouse-stocktakes.refresh', $stocktake))->assertRedirect()->assertSessionHas('success');
        $this->assertSame(3, $licenseLine->fresh()->current_quantity);
    }

    public function test_count_form_shows_a_recovery_message_for_an_old_page_and_saves_after_reloading(): void
    {
        $data = $this->makeStocktakeSession();
        $line = $data['stocktake']->items()->where('item_type', 'accessories')->sole();
        $show = route('warehouse-stocktakes.show', $data['stocktake']);
        $count = route('warehouse-stocktakes.count', [$data['stocktake'], $line]);
        $this->from($show)->post($count, ['quantity' => 4, 'version' => ''])
            ->assertRedirect($show)->assertSessionHasErrors('version');
        $this->assertNull($line->fresh()->counted_quantity);
        $this->get($show)->assertOk()->assertSee(trans('stocktakes.reload_count'))
            ->assertDontSee(trans('general.notification_error_hint'))
            ->assertSee('name="version" value="0"', false);
        $this->post($count, ['quantity' => 4, 'version' => '0'])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame(4, $line->fresh()->counted_quantity);
        $this->assertSame(1, $line->fresh()->version);
    }

    public function test_one_active_session_per_warehouse_and_staff_grants_and_permissions_are_independent(): void
    {
        $data = $this->makeStocktakeSession();
        $this->post(route('warehouse-stocktakes.store'), ['location_id' => $data['warehouse']->id, 'title' => 'Duplicate'])->assertSessionHasErrors('location_id');
        $staff = User::factory()->create(['permissions' => json_encode(['warehouse_stocktakes.count' => 1])]);
        $staff->inventoryDashboardWarehouseGrants()->sync([$data['warehouse']->id]);
        $this->actingAs($staff)->get(route('warehouse-stocktakes.index'))->assertOk()->assertSee('December warehouse count');
        $this->get(route('warehouse-stocktakes.create'))->assertForbidden();
        $line = $data['stocktake']->items()->where('item_type', 'accessories')->firstOrFail();
        $this->post(route('warehouse-stocktakes.count', [$data['stocktake'], $line]), ['quantity' => 4, 'version' => 0])->assertRedirect();
        $this->post(route('warehouse-stocktakes.approve', $data['stocktake']))->assertForbidden();
        $staff->inventoryDashboardWarehouseGrants()->sync([]);
        $this->get(route('warehouse-stocktakes.show', $data['stocktake']))->assertForbidden();
        $this->assertDatabaseCount('warehouse_stocktakes', 1);
    }

    public function test_scans_by_tag_and_serial_are_idempotent_and_serial_duplicates_are_rejected(): void
    {
        $data = $this->makeStocktakeSession();
        $route = route('warehouse-stocktakes.scan', $data['stocktake']);
        $this->post($route, ['field' => 'asset_tag', 'key' => $data['asset']->asset_tag], [
            'X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json',
        ])->assertOk()->assertJsonPath('status', 'success')->assertJsonPath('duplicate', false);
        $this->postJson($route, ['field' => 'serial', 'key' => $data['asset']->serial])->assertOk()->assertJsonPath('duplicate', true);
        $line = $data['stocktake']->items()->where('item_type', 'assets')->firstOrFail();
        $this->assertSame(1, $line->counted_quantity);
        $this->assertSame(1, $data['stocktake']->events()->where('event_type', 'counted')->count());
        $this->postJson($route, ['field' => 'serial', 'key' => 'unknown'])->assertNotFound();
        WarehouseStocktakeItem::factory()->create(['warehouse_stocktake_id' => $data['stocktake']->id, 'serial' => $data['asset']->serial]);
        $this->postJson($route, ['field' => 'serial', 'key' => $data['asset']->serial])->assertUnprocessable();
    }

    public function test_zero_is_explicit_and_stale_counts_and_foreign_session_lines_cannot_be_overwritten(): void
    {
        $data = $this->makeStocktakeSession();
        $line = $data['stocktake']->items()->where('item_type', 'assets')->firstOrFail();
        $route = route('warehouse-stocktakes.count', [$data['stocktake'], $line]);
        $this->post($route, ['quantity' => 0, 'version' => 0, 'note' => 'Not found'])->assertRedirect();
        $this->assertSame(0, $line->fresh()->counted_quantity);
        $this->post($route, ['quantity' => 1, 'version' => 0])->assertConflict();
        $this->post($route, ['quantity' => 2, 'version' => 1])->assertUnprocessable();
        $foreign = WarehouseStocktakeItem::factory()->create();
        $this->post(route('warehouse-stocktakes.count', [$data['stocktake'], $foreign]), ['quantity' => 0, 'version' => 0])->assertNotFound();
        $this->assertNull($foreign->fresh()->counted_quantity);
        $this->assertSame(0, $line->fresh()->counted_quantity);
    }

    public function test_approved_difference_report_does_not_modify_inventory_or_audit_dates_and_becomes_immutable(): void
    {
        $data = $this->makeStocktakeSession();
        $stocktake = $data['stocktake'];
        $this->post(route('warehouse-stocktakes.submit', $stocktake))->assertUnprocessable();
        foreach ($stocktake->items as $line) {
            $this->post(route('warehouse-stocktakes.count', [$stocktake, $line]), ['quantity' => 0, 'version' => 0])->assertRedirect();
        }
        $this->post(route('warehouse-stocktakes.submit', $stocktake))->assertRedirect();
        $this->assertSame(WarehouseStocktake::SUBMITTED, $stocktake->fresh()->status);
        $this->post(route('warehouse-stocktakes.approve', $stocktake))->assertRedirect()->assertSessionHas('success');
        $this->assertSame(WarehouseStocktake::APPROVED, $stocktake->fresh()->status);
        $this->assertSame($data['manager']->id, $stocktake->fresh()->approved_by);
        $this->assertSame(5, (int) $data['accessory']->fresh()->qty);
        $this->assertSame($data['warehouse']->id, (int) $data['asset']->fresh()->location_id);
        $this->assertSame($data['asset']->last_audit_date, $data['asset']->fresh()->last_audit_date);
        foreach (['approve', 'submit', 'refresh', 'reopen'] as $action) {
            $this->post(route('warehouse-stocktakes.'.$action, $stocktake))->assertUnprocessable();
        }
        $this->post(route('warehouse-stocktakes.cancel', $stocktake), ['reason' => 'Too late'])->assertUnprocessable();
        $line = $stocktake->items()->firstOrFail();
        $this->post(route('warehouse-stocktakes.count', [$stocktake, $line]), ['quantity' => 1, 'version' => 1])->assertUnprocessable();
        $this->assertSame(1, $stocktake->events()->where('event_type', 'approved')->count());
    }

    public function test_new_and_changed_stock_are_marked_and_new_lines_must_be_counted_before_approval(): void
    {
        $data = $this->makeStocktakeSession();
        $stocktake = $data['stocktake'];
        foreach ($stocktake->items as $line) {
            $this->post(route('warehouse-stocktakes.count', [$stocktake, $line]), ['quantity' => $line->expected_quantity, 'version' => 0])->assertRedirect();
        }
        $data['accessory']->adjustQuantity(2, 'New receipt');
        $newAsset = Asset::factory()->create(['location_id' => $data['warehouse']->id]);
        $this->post(route('warehouse-stocktakes.submit', $stocktake))->assertRedirect();
        $this->post(route('warehouse-stocktakes.approve', $stocktake))->assertRedirect()->assertSessionHas('error');
        $this->assertSame(WarehouseStocktake::SUBMITTED, $stocktake->fresh()->status);
        $newLine = $stocktake->items()->where('item_type', 'assets')->where('item_id', $newAsset->id)->firstOrFail();
        $this->assertSame(0, $newLine->expected_quantity);
        $this->assertNull($newLine->counted_quantity);
        $changed = $stocktake->items()->where('item_type', 'accessories')->firstOrFail();
        $this->assertSame(5, $changed->expected_quantity);
        $this->assertSame(7, $changed->current_quantity);
        $this->assertTrue($changed->stock_changed);
        $this->post(route('warehouse-stocktakes.reopen', $stocktake))->assertRedirect();
        $this->post(route('warehouse-stocktakes.count', [$stocktake, $newLine]), ['quantity' => 1, 'version' => 0])->assertRedirect();
        $this->post(route('warehouse-stocktakes.submit', $stocktake))->assertRedirect();
        $this->post(route('warehouse-stocktakes.approve', $stocktake))->assertRedirect()->assertSessionHas('success');
        $this->assertSame(7, (int) $data['accessory']->fresh()->qty);
    }

    public function test_batch_saves_all_edits_or_none_including_zero_and_notes(): void
    {
        $data = $this->makeStocktakeSession();
        $stocktake = $data['stocktake'];
        $url = route('warehouse-stocktakes.bulk-count', $stocktake);
        $this->get(route('warehouse-stocktakes.show', $stocktake))->assertSee($url)->assertSee(trans('stocktakes.save_page'));
        $asset = $stocktake->items()->where('item_type', 'assets')->sole();
        $accessory = $stocktake->items()->where('item_type', 'accessories')->sole();
        $lines = [
            ['id' => $asset->id, 'version' => '0', 'quantity' => '0', 'note' => 'Missing'],
            ['id' => $accessory->id, 'version' => '1', 'quantity' => '3', 'note' => 'Shelf 2'],
        ];
        $this->postJson($url, compact('lines'))->assertJsonPath('status', 'error')
            ->assertJsonFragment(['conflict.'.$accessory->id => [$accessory->name.' — '.trans('stocktakes.batch_conflict')]]);
        $this->assertNull($asset->fresh()->counted_quantity);
        $this->assertSame(0, $stocktake->events()->where('event_type', 'counted')->count());
        $lines[1]['version'] = '0';
        $this->postJson($url, compact('lines'))->assertOk()->assertJsonPath('status', 'success');
        $this->assertSame(0, $asset->fresh()->counted_quantity);
        $this->assertSame('Shelf 2', $accessory->fresh()->note);
        $this->assertSame(3, $accessory->fresh()->counted_quantity);
        $this->assertSame(2, $stocktake->events()->where('event_type', 'counted')->count());
        $lines[0]['id'] = WarehouseStocktakeItem::factory()->create()->id;
        $this->postJson($url, compact('lines'))->assertNotFound();
        $this->actingAs(User::factory()->create())->postJson($url, compact('lines'))->assertForbidden();
    }

    public function test_partial_counts_leave_blank_lines_pending_and_preserve_saved_zero_until_submission(): void
    {
        $stocktake = $this->makeStocktakeSession()['stocktake'];
        $url = route('warehouse-stocktakes.bulk-count', $stocktake);
        $show = route('warehouse-stocktakes.show', $stocktake);
        $submit = route('warehouse-stocktakes.submit', $stocktake);
        $asset = $stocktake->items()->where('item_type', 'assets')->sole();
        $accessory = $stocktake->items()->where('item_type', 'accessories')->sole();

        $this->get($show)->assertOk()->assertSee('name="quantity" value="" placeholder="'.trans('stocktakes.not_set').'"', false);
        $this->postJson($url, ['lines' => [
            ['id' => $asset->id, 'version' => 0, 'quantity' => '0', 'note' => 'Missing'],
            ['id' => $accessory->id, 'version' => 0, 'quantity' => ''],
        ]])->assertOk()->assertJsonPath('status', 'success');
        $this->assertSame(0, $asset->fresh()->counted_quantity);
        $this->assertSame($accessory->getAttributes(), $accessory->fresh()->getAttributes());
        $this->get($show.'?filter=uncounted')->assertOk()->assertSee('id="count-'.$accessory->id.'"', false)
            ->assertDontSee('id="count-'.$asset->id.'"', false)
            ->assertSee('id="stocktake-submit" disabled', false)
            ->assertSee(trans('stocktakes.submit_help', ['save' => trans('stocktakes.save_page')]))
            ->assertViewHas('summary', fn (array $summary): bool => $summary['counted'] === 1 && $summary['differences'] === 1);
        $this->post($submit)->assertUnprocessable();

        $saved = $asset->fresh();
        $this->postJson($url, ['lines' => [
            ['id' => $asset->id, 'version' => 0, 'quantity' => null, 'note' => ''],
            ['id' => $accessory->id, 'version' => 0, 'quantity' => 5],
        ]])->assertOk()->assertJsonPath('status', 'success');
        $this->assertSame($saved->getAttributes(), $asset->fresh()->getAttributes());
        $this->assertSame(2, $stocktake->events()->where('event_type', 'counted')->count());
        $this->get($show)->assertOk()->assertSee('id="stocktake-submit"', false)->assertDontSee('id="stocktake-submit" disabled', false);
        $this->post($submit)->assertRedirect()->assertSessionHas('success');
    }

    public function test_partial_stocktake_controls_and_note_history_are_translated_in_arabic(): void
    {
        $data = $this->makeStocktakeSession();
        $data['manager']->locale = 'ar-SA';
        $stocktake = $data['stocktake'];
        $item = $stocktake->items()->firstOrFail();
        $this->actingAs($data['manager'])->postJson(route('warehouse-stocktakes.bulk-count', $stocktake), ['lines' => [
            ['id' => $item->id, 'version' => 0, 'quantity' => '', 'note' => 'مراجعة الرف الثاني'],
        ]])->assertJsonPath('status', 'success');

        $this->get(route('warehouse-stocktakes.show', $stocktake))->assertOk()->assertSee('dir="rtl"', false)
            ->assertSee('placeholder="لم يُعدّ بعد"', false)->assertSee('استخدم «حفظ التقدّم في هذه الصفحة»')
            ->assertSee('تعديل الملاحظة')->assertSee('مراجعة الرف الثاني');
    }

    public function test_scan_completes_the_stocktake_when_only_non_countable_lines_are_left(): void
    {
        $data = $this->makeStocktakeSession();
        $stocktake = $data['stocktake'];
        $stocktake->items()->where('item_type', 'accessories')->update(['countable' => false]);

        $this->postJson(route('warehouse-stocktakes.scan', $stocktake), ['field' => 'asset_tag', 'key' => $data['asset']->asset_tag])
            ->assertOk()->assertJsonPath('counted', 2)->assertJsonPath('total', 2);
        $this->get(route('warehouse-stocktakes.show', $stocktake))->assertOk()->assertDontSee('id="stocktake-submit" disabled', false);
        $this->post(route('warehouse-stocktakes.submit', $stocktake))->assertRedirect()->assertSessionHas('success');
    }

    public function test_draft_notes_are_versioned_without_counting_or_overwriting_a_pending_line(): void
    {
        $stocktake = $this->makeStocktakeSession()['stocktake'];
        $url = route('warehouse-stocktakes.bulk-count', $stocktake);
        $item = $stocktake->items()->firstOrFail();
        $line = ['id' => $item->id, 'version' => 0, 'quantity' => null];
        $this->postJson($url, ['lines' => [$line]])->assertOk()->assertJsonPath('status', 'success');
        $this->assertSame(0, $item->fresh()->version);

        $this->postJson($url, ['lines' => [$line + ['note' => 'Check shelf 2']]])->assertOk()->assertJsonPath('status', 'success');
        $item->refresh();
        $this->assertSame('Check shelf 2', $item->note);
        $this->assertSame(1, $item->version);
        $this->assertNull($item->counted_quantity);
        $this->assertNull($item->counted_at);
        $this->assertNull($item->counted_by);
        $this->assertSame('note_updated', $stocktake->events()->where('warehouse_stocktake_item_id', $item->id)->sole()->event_type);
        $this->postJson($url, ['lines' => [$line + ['note' => 'Stale note']]])->assertJsonPath('status', 'error');
        $this->postJson($url, ['lines' => [['id' => $item->id, 'version' => 1, 'quantity' => -1]]])->assertJsonPath('status', 'error');
        $this->postJson($url, ['lines' => [['id' => $item->id, 'version' => 1, 'quantity' => 1]]])->assertJsonPath('status', 'success');
        $this->postJson($url, ['lines' => [$line + ['note' => 'Stale after count']]])->assertJsonPath('status', 'error');
        $item->refresh();
        $this->assertSame('Check shelf 2', $item->note);
        $this->assertSame(1, $item->counted_quantity);
        $this->postJson($url, ['lines' => [[
            'id' => $item->id, 'version' => $item->version, 'quantity' => 1, 'note' => 'Found on shelf 2',
        ]]])->assertJsonPath('status', 'success');
        $this->assertSame('Found on shelf 2', $item->fresh()->note);
        $this->assertSame(1, $stocktake->events()->where('event_type', 'counted')->count());
    }

    public function test_reconciliation_adjusts_only_eligible_balances_once_after_approval(): void
    {
        $admin = User::factory()->admin()->create();
        $warehouse = Location::factory()->create(['is_warehouse' => true]);
        $attributes = ['location_id' => $warehouse->id, 'qty' => 5];
        $accessory = Accessory::factory()->create($attributes);
        AccessoryCheckout::factory()->create(['accessory_id' => $accessory->id]);
        $component = Component::factory()->create($attributes);
        $consumable = Consumable::factory()->create($attributes);
        $asset = Asset::factory()->create(['location_id' => $warehouse->id]);
        $license = License::factory()->create(['location_id' => $warehouse->id, 'seats' => 3]);
        $this->actingAs($admin)->post(route('warehouse-stocktakes.store'), ['location_id' => $warehouse->id, 'title' => 'Count'])->assertSessionHasNoErrors();
        $stocktake = WarehouseStocktake::sole();
        $get = route('warehouse-stocktakes.reconciliation', $stocktake);
        $post = route('warehouse-stocktakes.reconcile', $stocktake);
        $this->get($get)->assertUnprocessable();
        $quantities = ['assets' => 0, 'licenses' => 1, 'components' => 9, 'accessories' => 2, 'consumables' => 0];
        $lines = $stocktake->items->map(fn (WarehouseStocktakeItem $line): array => ['id' => $line->id, 'version' => 0, 'quantity' => $quantities[$line->item_type]])->all();
        $this->postJson(route('warehouse-stocktakes.bulk-count', $stocktake), compact('lines'))->assertJsonPath('status', 'success');
        $this->post(route('warehouse-stocktakes.submit', $stocktake))->assertSessionHas('success');
        $this->post(route('warehouse-stocktakes.approve', $stocktake))->assertSessionHas('success');
        $this->assertSame(5, (int) $accessory->fresh()->qty);
        $plan = $this->get($get)->assertOk()->assertSee(trans('stocktakes.decision_individual'))->viewData('plan');
        $this->assertSame(3, $plan['eligible']);
        $input = ['preview' => $plan['preview'], 'reason' => 'Verified', 'confirm' => '1'];
        $this->from($get)->post($post, $input)->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame(3, (int) $accessory->fresh()->qty);
        $this->assertSame(9, (int) $component->fresh()->qty);
        $this->assertSame(0, (int) $consumable->fresh()->qty);
        $this->assertSame(3, $license->licenseseats()->count());
        $this->assertSame($warehouse->id, (int) $asset->fresh()->location_id);
        $this->assertSame(-2, (int) $accessory->quantityAdjustLogs()->sole()->quantity);
        $this->assertSame(4, $stocktake->items()->where('item_type', 'accessories')->sole()->expected_quantity);
        $this->get($get)->assertOk()->assertSee(trans('stocktakes.decision_applied'))->assertSee('Verified')->assertDontSee('name="confirm"', false);
        $this->post($post, $input)->assertSessionHasErrors('preview');
        $this->assertSame(1, $stocktake->events()->where('event_type', 'reconciled')->count());
        $this->assertSame(9, (int) $component->fresh()->qty);
    }

    public function test_reconciliation_requires_its_own_warehouse_permission_and_rechecks_movements_and_reservations(): void
    {
        $data = $this->makeStocktakeSession();
        $stocktake = $data['stocktake'];
        $stocktake->items()->update(['counted_quantity' => 1]);
        $this->post(route('warehouse-stocktakes.submit', $stocktake))->assertSessionHas('success');
        $this->post(route('warehouse-stocktakes.approve', $stocktake))->assertSessionHas('success');
        $url = route('warehouse-stocktakes.reconciliation', $stocktake);
        $this->get($url)->assertForbidden();
        $this->post($url)->assertForbidden();
        $staff = User::factory()->create(['permissions' => json_encode(['warehouse_stocktakes.reconcile' => 1])]);
        $this->actingAs($staff)->get($url)->assertForbidden();
        $staff->inventoryDashboardWarehouseGrants()->sync([$data['warehouse']->id]);
        $plan = $this->get($url)->assertOk()->viewData('plan');
        $this->assertSame(1, $plan['eligible']);
        $transfer = WarehouseTransfer::factory()->create(['source_location_id' => $data['warehouse']->id]);
        $transfer->items()->create(['item_type' => Accessory::class, 'item_id' => $data['accessory']->id, 'quantity' => 2]);
        $this->from($url)->post($url, ['preview' => $plan['preview'], 'reason' => 'Review', 'confirm' => 1])->assertSessionHasErrors('preview');
        $this->get($url)->assertSee(trans('stocktakes.decision_reserved'));
        $data['accessory']->adjustQuantity(3, 'Receipt');
        $this->get($url)->assertSee(trans('stocktakes.decision_movement'));
        $this->assertSame(8, (int) $data['accessory']->fresh()->qty);
        $this->assertFalse($stocktake->events()->where('event_type', 'reconciled')->exists());
    }

    public function test_cancellation_releases_session_slot_without_deleting_report(): void
    {
        $data = $this->makeStocktakeSession();
        $this->post(route('warehouse-stocktakes.cancel', $data['stocktake']))->assertSessionHasErrors('reason');
        $this->post(route('warehouse-stocktakes.cancel', $data['stocktake']), ['reason' => 'Count postponed'])->assertRedirect();
        $this->assertSame(WarehouseStocktake::CANCELLED, $data['stocktake']->fresh()->status);
        $this->assertSame($data['manager']->id, $data['stocktake']->fresh()->cancelled_by);
        $this->post(route('warehouse-stocktakes.store'), ['location_id' => $data['warehouse']->id, 'title' => 'Restart'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('warehouse_stocktakes', 2);
        $this->assertSame(2, $data['stocktake']->items()->count());
    }
}
