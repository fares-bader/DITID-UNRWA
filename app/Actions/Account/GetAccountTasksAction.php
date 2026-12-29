<?php

namespace App\Actions\Account;

use App\Models\Asset;
use App\Models\CheckoutAcceptance;
use App\Models\Company;
use App\Models\Setting;
use App\Models\UnrwaAssetRequest;
use App\Models\User;
use App\Models\WarehouseStocktake;
use App\Policies\WarehouseStocktakePolicy;
use App\Policies\WarehouseTransferPolicy;
use Illuminate\Database\Eloquent\Builder;

class GetAccountTasksAction
{
    /** @return array<string, Builder> */
    public static function run(User $user, bool $personalOnly = false): array
    {
        $tasks = [
            'acceptance' => CheckoutAcceptance::forUser($user)->pending()->with('checkoutable')->oldest('id'),
            'return' => Asset::where('assigned_type', User::class)->where('assigned_to', $user->id)
                ->dueOrOverdueForCheckin(Setting::getSettings())->orderBy('expected_checkin')->orderBy('id'),
        ];
        if ($personalOnly) {
            return $tasks;
        }

        if ($user->can('unrwa_requests.view') && $user->canAny(['unrwa_requests.fulfill', 'unrwa_requests.cancel', 'unrwa_requests.edit'])) {
            $tasks['equipment'] = UnrwaAssetRequest::where('status', 'Pending')
                ->whereIn('user_id', Company::scopeCompanyables(User::query())->select('users.id'))
                ->with(['user', 'category'])->oldest('id');
        }
        $tasks['transfer'] = app(WarehouseTransferPolicy::class)->reviewable($user)
            ->with(['sourceLocation', 'destinationLocation'])->oldest('id');
        $tasks['stocktake'] = WarehouseStocktake::where('status', WarehouseStocktake::SUBMITTED)
            ->whereIn('location_id', app(WarehouseStocktakePolicy::class)->warehouses($user, 'approve')->select('locations.id'))
            ->with('warehouse')->oldest('id');

        return $tasks;
    }
}
