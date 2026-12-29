<?php

namespace App\Http\Controllers;

use App\Actions\WarehouseStocktakes\RecordStocktakeCountAction;
use App\Http\Requests\SyncWarehouseStocktakeRequest;
use App\Models\WarehouseStocktake;
use App\Models\WarehouseStocktakeItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class WarehouseStocktakeMobileController extends Controller
{
    private const FIELDS = ['id', 'item_type', 'item_id', 'name', 'asset_tag', 'serial', 'version', 'counted_quantity', 'note'];

    private const PRIVATE_HEADERS = ['Cache-Control' => 'private, no-store'];

    public function index(WarehouseStocktake $stocktake): Response
    {
        $this->authorize('warehouse_stocktakes.count', $stocktake);

        return response()->view('warehouse-stocktakes.mobile', compact('stocktake'), 200, self::PRIVATE_HEADERS + ['X-Stocktake-Shell' => '1']);
    }

    public function manifest(Request $request, WarehouseStocktake $stocktake): JsonResponse
    {
        $this->authorize('warehouse_stocktakes.count', $stocktake);
        $items = $stocktake->items()->where('countable', true)->orderBy('id')->get(self::FIELDS);

        return response()->json([
            'user_id' => $request->user()->id, 'stocktake_id' => $stocktake->id,
            'warehouse' => $stocktake->warehouse_name, 'title' => $stocktake->title,
            'status' => $stocktake->status, 'csrf_token' => csrf_token(),
            'items' => $items->map(fn (WarehouseStocktakeItem $item): array => $item->only(self::FIELDS)),
        ], 200, self::PRIVATE_HEADERS);
    }

    public function sync(SyncWarehouseStocktakeRequest $request, WarehouseStocktake $stocktake): JsonResponse
    {
        abort_unless($request->integer('user_id') === (int) $request->user()->id, 403);
        $photo = $request->file('photo');
        $data = $request->validated();
        $fingerprint = hash('sha256', json_encode([
            $request->integer('user_id'), $request->integer('item_id'), $request->integer('version'),
            $request->integer('quantity'), $data['note'] ?? null, $photo ? hash('sha256', $photo->get()) : null,
        ], JSON_THROW_ON_ERROR));
        $path = null;

        try {
            return DB::transaction(function () use ($stocktake, $request, $data, $photo, $fingerprint, &$path): JsonResponse {
                $session = WarehouseStocktake::whereKey($stocktake->id)->lockForUpdate()->firstOrFail();
                $this->authorize('warehouse_stocktakes.count', $session);
                $item = $session->items()->whereKey($request->integer('item_id'))->lockForUpdate()->first() ?? abort(404);

                // A lost response can be retried after submission or another count. Never apply the same operation twice.
                $prior = $session->events()->where('operation_id', $data['operation_id'])->first();
                if ($prior) {
                    if (($prior->metadata['fingerprint'] ?? null) !== $fingerprint) {
                        return response()->json(['message' => trans('field.operation_reused')], 422, self::PRIVATE_HEADERS);
                    }

                    return response()->json(['item' => $item->only(self::FIELDS)], 200, self::PRIVATE_HEADERS);
                }
                $quantity = $request->integer('quantity');
                $error = match (true) {
                    $session->status !== WarehouseStocktake::OPEN => 'not_open',
                    ! $item->countable => 'not_countable',
                    $item->item_type === 'assets' && $quantity > 1 => 'asset_quantity',
                    default => null,
                };
                if ($error) {
                    return response()->json(['message' => trans('stocktakes.'.$error)], 422, self::PRIVATE_HEADERS);
                }
                if ($item->version !== $request->integer('version')) {
                    return response()->json(['item' => $item->only(self::FIELDS), 'message' => trans('stocktakes.stale_count')], 409, self::PRIVATE_HEADERS);
                }

                if ($photo) {
                    // Count evidence belongs with private audit attachments, outside the public model image store.
                    $path = $photo->storeAs('private_uploads/audits', 'stocktake-'.$session->id.'-'.$photo->hashName(), 'local');
                    if (! $path) {
                        return response()->json(['message' => trans('field.photo_failed')], 503, self::PRIVATE_HEADERS);
                    }
                }
                $note = array_key_exists('note', $data) ? $data['note'] : $item->note;
                RecordStocktakeCountAction::run($session, $item, $request->user(), $quantity, $note, [
                    'operation_id' => $data['operation_id'], 'photo_path' => $path,
                    'metadata' => ['fingerprint' => $fingerprint, 'version' => $item->version + 1],
                ]);

                return response()->json(['item' => $item->only(self::FIELDS)], 200, self::PRIVATE_HEADERS);
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }
    }

    public function photo(WarehouseStocktake $stocktake, int $photo): StreamedResponse
    {
        $this->authorize('warehouse_stocktakes.view', $stocktake);
        $event = $stocktake->events()->whereNotNull('photo_path')->find($photo) ?? abort(404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($event->photo_path), 404);

        return $disk->response($event->photo_path, null, self::PRIVATE_HEADERS + ['X-Content-Type-Options' => 'nosniff']);
    }
}
