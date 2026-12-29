<?php

namespace App\Http\Controllers\Account;

use App\Actions\Account\GetAccountTasksAction;
use App\Http\Controllers\Controller;
use App\Models\UnrwaAssetRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class EmployeePortalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tasks = GetAccountTasksAction::run($user, personalOnly: true);
        $counts = [
            'assets' => $user->assets()->withoutTrashed()->assetsForShow()->count(),
            'accessories' => $user->accessories()->withoutTrashed()->count(),
            'consumables' => $user->consumables()->withoutTrashed()->count(),
            'licenses' => $user->licenses()->wherePivotNull('asset_id')->wherePivotNull('deleted_at')->count(),
        ];
        $acceptances = $tasks['acceptance']->paginate(4, ['*'], 'acceptances')->withQueryString()->fragment('acceptances');
        $returns = $tasks['return']->paginate(4, ['*'], 'returns')->withQueryString()->fragment('returns');
        $orderId = $request->integer('order');
        $requests = UnrwaAssetRequest::with(['category', 'assetModel'])->withCount('fulfilledAssets')
            ->where('user_id', $user->id)->when($orderId, fn ($query) => $query->whereKey($orderId))
            ->latest('id')->paginate(6, ['*'], 'requests')->withQueryString()->fragment('my-requests');
        $unread = $user->unreadNotifications()->count();

        return view('account.portal', compact('user', 'counts', 'acceptances', 'returns', 'requests', 'orderId', 'unread'));
    }
}
