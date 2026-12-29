<?php

namespace App\Http\Controllers\Account;

use App\Actions\Account\GetAccountTasksAction;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\CmdbObject;
use App\Models\License;
use App\Models\WarehouseTransfer;
use App\Notifications\WarehouseTransferRequested;
use App\Policies\WarehouseTransferPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationCenterController extends Controller
{
    public function index(Request $request, WarehouseTransferPolicy $policy): View
    {
        $user = $request->user();
        $filter = $request->query('filter') === 'all' ? 'all' : 'unread';
        $notifications = $user->notifications()->when($filter === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->orderByDesc('id')->paginate(12)->withQueryString()->fragment('inbox');
        $tasks = [];
        foreach (GetAccountTasksAction::run($user) as $key => $query) {
            $group = $query->paginate(5, ['*'], $key)->withQueryString()->fragment($key);
            if ($group->total() > 0) {
                $tasks[$key] = $group;
            }
        }

        $transferIds = $notifications->getCollection()->map(fn (DatabaseNotification $notice): ?int => match (true) {
            $notice->type === WarehouseTransferRequested::class => (int) ($notice->data['transfer_id'] ?? 0),
            ($notice->data['topic'] ?? '') === 'transfer' => (int) ($notice->data['record_id'] ?? 0),
            default => null,
        })->filter();
        $transfers = collect();
        if ($transferIds->isNotEmpty()) {
            $query = WarehouseTransfer::with(['sourceLocation', 'destinationLocation'])->whereKey($transferIds->all());
            if (! $user->can('warehouse_transfers.view_all')) {
                $ids = $policy->warehouseIds($user);
                $query->where(fn (Builder $scope) => $scope->whereIn('source_location_id', $ids)->orWhereIn('destination_location_id', $ids));
            }
            $transfers = $query->get()->keyBy('id');
        }

        $alerts = $notifications->getCollection()->filter(fn (DatabaseNotification $notice): bool => ($notice->data['topic'] ?? '') === 'cmdb');
        $cmdbItems = $alertAssets = $alertLicenses = collect();
        if ($alerts->isNotEmpty() && $user->can('cmdb.view')) {
            $data = $alerts->pluck('data');
            $ids = $data->pluck('record_id')->merge($data->where('event', 'service_affected')->pluck('subject_id'));
            $cmdbItems = CmdbObject::whereKey($ids->all())->get(['id', 'name'])->keyBy('id');
            $alertAssets = Asset::forCmdb()->whereKey($data->where('event', 'warranty_due')->pluck('subject_id')->all())->pluck('asset_tag', 'id');
            if ($user->can('index', License::class)) {
                $alertLicenses = License::whereKey($data->where('event', 'license_due')->pluck('subject_id')->all())->pluck('name', 'id');
            }
        }

        $unread = $filter === 'unread' ? $notifications->total() : $user->unreadNotifications()->count();

        return view('account.notifications', compact('notifications', 'filter', 'tasks', 'transfers', 'unread', 'cmdbItems', 'alertAssets', 'alertLicenses'));
    }

    public function read(Request $request, string $id): RedirectResponse
    {
        $notice = $request->user()->notifications()->whereKey($id)->first();
        abort_if($notice === null, 404);
        $notice->markAsRead();

        return back()->with('success', trans('portal.marked_read'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('account.notifications')->with('success', trans('portal.all_read'));
    }
}
