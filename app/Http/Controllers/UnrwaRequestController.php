<?php

namespace App\Http\Controllers;

use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\Category;
use App\Models\UnrwaAssetRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UnrwaRequestController extends Controller
{
    private function availableAssets(): Builder
    {
        return Asset::query()->withoutTransferReservations()->whereNull('assets.assigned_to')
            ->whereHas('status', fn (Builder $status) => $status->where('deployable', 1)->where('pending', 0)->where('archived', 0));
    }

    public function index(Request $request): View
    {
        $this->authorize('unrwa_requests.view');
        $status = ucfirst(strtolower($request->string('status')->trim()->toString()));
        $group = $request->string('group')->toString();
        $search = $request->string('q')->trim()->limit(191, '')->toString();
        $links = DB::table('unrwa_asset_request_assets')->select('request_id')->whereNotNull('batch_id');
        $requestsQuery = UnrwaAssetRequest::with(['user', 'category', 'assetModel'])->withCount('fulfilledAssets');
        if (in_array($status, ['Pending', 'Fulfilled', 'Canceled'], true)) {
            $requestsQuery->where('status', $status);
        }
        if (in_array($group, ['grouped', 'individual'], true)) {
            $requestsQuery->whereIn('id', clone $links, 'and', $group === 'individual');
        }
        if ($search !== '') {
            $requestsQuery->where(function (Builder $query) use ($search, $links): void {
                $like = '%'.$search.'%';
                $query->where('notes', 'like', $like)->orWhere('id', 'like', $like)
                    ->orWhereHas('category', fn (Builder $q) => $q->where('name', 'like', $like))
                    ->orWhereHas('assetModel', fn (Builder $q) => $q->where('name', 'like', $like))
                    ->orWhereHas('user', function (Builder $user) use ($search): void {
                        foreach (explode(' ', $search) as $word) {
                            $user->where(fn (Builder $q) => $q->where('first_name', 'like', '%'.$word.'%')->orWhere('last_name', 'like', '%'.$word.'%')->orWhere('username', 'like', '%'.$word.'%'));
                        }
                    })->orWhereIn('id', (clone $links)->where('batch_id', 'like', '%'.preg_replace('/^batch +/i', '', $search).'%'));
            });
        }
        $requests = $requestsQuery->orderByRaw("CASE status WHEN 'Pending' THEN 0 WHEN 'Fulfilled' THEN 1 ELSE 2 END")
            ->orderByRaw("CASE request_tier WHEN 'Manager/Admin' THEN 0 ELSE 1 END")
            ->latest()->orderByDesc('id')->paginate(25)->withQueryString();

        $pending = $requests->getCollection()->where('status', 'Pending');
        $counts = $this->availableAssets()->join('models as requested_models', 'requested_models.id', '=', 'assets.model_id')
            ->whereNull('requested_models.deleted_at')->whereIn('requested_models.category_id', $pending->pluck('category_id')->unique())
            ->select('requested_models.category_id', 'assets.model_id')->selectRaw('COUNT(*) AS available')
            ->groupBy('requested_models.category_id', 'assets.model_id')->get();
        $modelCounts = $counts->keyBy('model_id');
        $categoryCounts = $counts->groupBy('category_id')->map->sum('available');
        $originalLogs = Actionlog::query()->join('unrwa_asset_request_assets as link', 'link.checkout_action_log_id', '=', 'action_logs.id')
            ->join('unrwa_asset_requests as original', 'original.id', '=', 'link.request_id')
            ->whereIn('link.request_id', $requests->pluck('id'))->whereColumn('link.asset_id', 'action_logs.item_id')
            ->whereColumn('original.user_id', 'action_logs.target_id')->where('action_logs.target_type', User::class)
            ->where('action_logs.item_type', Asset::class)->where('action_logs.action_type', 'checkout')
            ->select('link.request_id')->selectRaw('MIN(action_logs.id) AS log_id')->groupBy('link.request_id')->pluck('log_id', 'request_id');

        $categories = Category::where('category_type', 'asset')->orderBy('name', 'asc')->get();
        $models = AssetModel::orderBy('name', 'asc')->get();

        $batchRequestLinks = DB::table('unrwa_asset_request_assets')
            ->whereIn('request_id', $requests->pluck('id'))
            ->whereNotNull('batch_id')
            ->select('request_id', 'batch_id')
            ->distinct()
            ->get()
            ->groupBy('request_id');

        $groupColors = ['#006d77', '#6b4c9a', '#a24b00', '#236b45', '#a83246', '#365f91'];
        $batchGroups = DB::table('unrwa_asset_request_assets')
            ->whereIn('batch_id', $batchRequestLinks->flatten(1)->pluck('batch_id')->unique()->values())
            ->whereNotNull('batch_id')
            ->select(
                'batch_id',
                DB::raw('COUNT(DISTINCT request_id) as request_count'),
                DB::raw('COUNT(DISTINCT asset_id) as asset_count'),
                DB::raw('MIN(created_at) as created_at')
            )
            ->groupBy('batch_id')
            ->orderByDesc(DB::raw('MIN(created_at)'))
            ->get()
            ->map(function ($batch) use ($groupColors) {
                $batch->display_id = strtoupper(substr(str_replace('-', '', $batch->batch_id), 0, 8));
                $batch->color = $groupColors[abs(crc32($batch->batch_id)) % count($groupColors)];

                return $batch;
            })
            ->keyBy('batch_id');

        foreach ($requests as $req) {
            $req->fulfilled_quantity = $req->status === 'Fulfilled'
                ? $req->quantity
                : min($req->quantity, $req->fulfilled_assets_count);
            $req->remaining_quantity = max(0, $req->quantity - $req->fulfilled_quantity);

            $modelCount = $modelCounts->get($req->model_id);
            $req->available_count = $req->model_id
                ? ($modelCount && $modelCount->category_id === $req->category_id ? $modelCount->available : 0)
                : $categoryCounts->get($req->category_id, 0);
            $req->log_id = $originalLogs->get($req->id);
            $req->batch_groups = collect($batchRequestLinks->get($req->id, []))
                ->map(fn ($link) => $batchGroups->get($link->batch_id))
                ->filter()
                ->unique('batch_id')
                ->values();
        }

        return view('hardware.unrwa-requested', compact('requests', 'categories', 'models', 'status', 'group', 'search'));
    }

    public function show(int $id): View
    {
        $this->authorize('unrwa_requests.view');
        $assetRequest = UnrwaAssetRequest::with([
            'user.department',
            'user.location',
            'category',
            'assetModel',
            'parentRequest',
            'followUpRequests.category',
            'followUpRequests.assetModel',
            'fulfilledAssets.model',
            'fulfilledAssets.status',
            'fulfilledAssets.location',
            'fulfilledAsset.model',
            'fulfilledAsset.status',
            'fulfilledAsset.location',
        ])->withCount('fulfilledAssets')->findOrFail($id);

        $assets = $assetRequest->fulfilledAssets;
        if ($assetRequest->fulfilledAsset && ! $assets->contains('id', $assetRequest->fulfilledAsset->id)) {
            $assets->push($assetRequest->fulfilledAsset);
        }

        $checkoutLogs = Actionlog::with(['adminuser', 'location'])
            ->where('item_type', Asset::class)
            ->where('action_type', 'checkout')
            ->where('target_type', User::class)->where('target_id', $assetRequest->user_id)
            ->whereIn('id', $assets->pluck('pivot.checkout_action_log_id')->filter())->get()->keyBy('id');
        $batchColors = ['#006d77', '#6b4c9a', '#a24b00', '#236b45', '#a83246', '#365f91'];

        foreach ($assets as $asset) {
            $checkoutLogId = $asset->pivot?->checkout_action_log_id;
            $original = $checkoutLogs->get($checkoutLogId);
            $asset->setRelation('checkoutLog', $original?->item_id == $asset->id ? $original : null);

            $batchId = $asset->pivot?->batch_id;
            $asset->batchDisplayId = $batchId ? strtoupper(substr(str_replace('-', '', $batchId), 0, 8)) : null;
            $asset->batchColor = $batchId ? $batchColors[abs(crc32($batchId)) % count($batchColors)] : null;
        }

        $fulfilledQuantity = $assetRequest->status === 'Fulfilled'
            ? $assetRequest->quantity
            : min($assetRequest->quantity, $assets->count());
        $remainingQuantity = max(0, $assetRequest->quantity - $fulfilledQuantity);

        return view('hardware.unrwa-request-detail', compact(
            'assetRequest',
            'assets',
            'fulfilledQuantity',
            'remainingQuantity'
        ));
    }

    public function create()
    {
        $this->authorize('unrwa_requests.submit');
        $user = Auth::user();
        $categories = Category::where('category_type', 'asset')->orderBy('name', 'asc')->get();
        $isManagerOrAdmin = $user->isSuperUser() || $user->hasAccess('admin');

        $models = collect();
        if ($isManagerOrAdmin) {
            $models = AssetModel::orderBy('name')->addSelect(['available_count' => $this->availableAssets()
                ->whereColumn('assets.model_id', 'models.id')->selectRaw('COUNT(*)')])->get();
        }

        $requestHistory = UnrwaAssetRequest::with(['category', 'assetModel', 'parentRequest'])
            ->withCount('fulfilledAssets')
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(10, ['*'], 'historyPage');

        return view('hardware.unrwa-request', compact('categories', 'models', 'isManagerOrAdmin', 'requestHistory'));
    }

    public function store(Request $request)
    {
        $this->authorize('unrwa_requests.submit');
        $user = Auth::user();
        $isManagerOrAdmin = $user->isSuperUser() || $user->hasAccess('admin');

        $request->validate([
            'category_id' => 'required|array',
            'category_id.*' => 'required|exists:categories,id',
            'model_id' => 'nullable|array',
            'quantity' => 'required|array',
            'quantity.*' => 'required|integer|min:1|max:50',
            'notes' => 'nullable|array',
        ]);

        $requestTier = $isManagerOrAdmin ? 'Manager/Admin' : 'User';

        foreach ($request->category_id as $index => $cat_id) {
            $assetRequest = new UnrwaAssetRequest;
            $assetRequest->user_id = $user->id;
            $assetRequest->category_id = $cat_id;
            $assetRequest->quantity = $request->quantity[$index];
            $assetRequest->request_tier = $requestTier;
            $assetRequest->notes = $request->notes[$index] ?? null;
            $assetRequest->status = 'Pending';

            if ($isManagerOrAdmin && ! empty($request->model_id[$index])) {
                $assetRequest->model_id = $request->model_id[$index];
            }

            $assetRequest->save();
        }

        return redirect()->back()->with('success', trans('general.request_submitted_ok'));
    }

    public function update(Request $request, $id)
    {
        $this->authorize('unrwa_requests.edit');
        $user = Auth::user();

        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $assetRequest = UnrwaAssetRequest::findOrFail($id);
        $assetRequest->category_id = $request->category_id;
        $assetRequest->model_id = $request->model_id ?: null;
        $assetRequest->quantity = $request->quantity;
        if ($request->filled('notes')) {
            $assetRequest->notes = $request->notes;
        }
        $assetRequest->save();

        return redirect()->back()->with('success', trans('general.request_updated_ok'));
    }

    public function cancel($id)
    {
        $this->authorize('unrwa_requests.cancel');
        $user = Auth::user();

        $assetRequest = UnrwaAssetRequest::findOrFail($id);
        $assetRequest->status = 'Canceled';
        $assetRequest->save();

        return redirect()->back()->with('success', trans('general.request_canceled_ok'));
    }

    public function fulfill($id)
    {
        $this->authorize('unrwa_requests.fulfill');
        $this->authorize('checkout', Asset::class);
        $user = Auth::user();

        $request = UnrwaAssetRequest::with(['user', 'category', 'assetModel'])
            ->withCount('fulfilledAssets')
            ->findOrFail($id);

        if ($request->status !== 'Pending') {
            return redirect()->route('unrwa.requests.manage')->with('error', trans('general.request_not_pending'));
        }

        $request->remaining_quantity = max(0, $request->quantity - $request->fulfilled_assets_count);

        if ($request->remaining_quantity === 0) {
            return redirect()->route('unrwa.requests.manage')->with('success', trans('general.request_completed_already'));
        }

        $query = $this->availableAssets()->with(['model', 'location', 'status'])
            ->whereHas('model', function ($q) use ($request) {
                $q->where('category_id', $request->category_id);
                if ($request->model_id) {
                    $q->where('id', $request->model_id);
                }
            });

        $availableAssets = $query->get();

        return view('hardware.unrwa-fulfill', compact('request', 'availableAssets'));
    }

    public function bulkFulfill(Request $request)
    {
        $this->authorize('unrwa_requests.fulfill');
        $this->authorize('checkout', Asset::class);
        $user = Auth::user();

        $requestIds = array_values(array_unique($request->input('request_ids', [])));
        if (! $requestIds || count($requestIds) == 0) {
            return redirect()->back()->with('error', trans('general.request_select_one'));
        }

        $requests = UnrwaAssetRequest::with(['user', 'category', 'assetModel'])
            ->withCount('fulfilledAssets')
            ->whereIn('id', $requestIds)
            ->where('status', 'Pending')
            ->get();

        if ($requests->isEmpty() || $requests->count() !== count($requestIds)) {
            return redirect()->back()->with('error', trans('general.request_not_pending'));
        }

        $userIds = $requests->pluck('user_id')->unique();
        if ($userIds->count() > 1) {
            return redirect()->back()->with('error', trans('general.request_one_user'));
        }

        $targetUser = $requests->first()->user;

        $categoryIds = $requests->whereNull('model_id')->pluck('category_id')->unique();
        $modelIds = $requests->pluck('model_id')->filter()->unique();
        $assets = $this->availableAssets()->with(['model', 'location', 'status'])
            ->whereHas('model', fn (Builder $query) => $query->whereIn('category_id', $categoryIds)->orWhereIn('id', $modelIds))->get();
        $byModel = $assets->groupBy('model_id');
        $byCategory = $assets->groupBy('model.category_id');
        foreach ($requests as $req) {
            $req->remaining_quantity = max(0, $req->quantity - $req->fulfilled_assets_count);
            $req->availableAssets = $req->model_id
                ? $byModel->get($req->model_id, (new Asset)->newCollection())->where('model.category_id', $req->category_id)->values()
                : $byCategory->get($req->category_id, (new Asset)->newCollection());
        }

        return view('hardware.unrwa-bulk-fulfill', compact('requests', 'targetUser'));
    }
}
