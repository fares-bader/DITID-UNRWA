<?php

namespace App\Console\Commands;

use App\Actions\Cmdb\NotifyCmdbOwnersAction;
use App\Models\CmdbObject;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SendCmdbReminders extends Command
{
    protected $signature = 'cmdb:reminders';

    protected $description = 'Notify CMDB owners of planned maintenance, warranties and license expiry';

    public function handle(): int
    {
        $today = today();
        $limit = $today->copy()->addDays(30);
        $items = CmdbObject::where(fn ($query) => $query->whereNull('operational_status')->orWhere('operational_status', '!=', 'retired'))
            ->with(['responsible', 'assets:id,purchase_date,warranty_months', 'assets.licenses' => fn ($licenses) => $licenses
                ->whereNull('license_seats.deleted_at')->whereBetween('expiration_date', [$today->toDateString(), $limit->toDateString()])
                ->select('licenses.id', 'licenses.expiration_date')]);
        foreach ($items->lazyById(100) as $item) {
            DB::transaction(function () use ($item, $today, $limit): void {
                if ($item->maintenance_on && $item->maintenance_every > 0) {
                    $next = Carbon::parse($item->maintenance_on);
                    if ($next->lt($today)) {
                        $next->addDays((int) ceil($next->diffInDays($today) / $item->maintenance_every) * $item->maintenance_every);
                    }
                    if ($next->lte($today->copy()->addDays(7))) {
                        NotifyCmdbOwnersAction::run($item, 'maintenance_due', $next->toDateString(), $item->id);
                    }
                }
                foreach ($item->assets as $asset) {
                    $expiry = $asset->warranty_expires;
                    if ($expiry && $expiry->betweenIncluded($today, $limit)) {
                        NotifyCmdbOwnersAction::run($item, 'warranty_due', $expiry->toDateString(), $asset->id);
                    }
                    foreach ($asset->licenses as $license) {
                        NotifyCmdbOwnersAction::run($item, 'license_due', $license->expiration_date->toDateString(), $license->id);
                    }
                }
            });
        }

        return self::SUCCESS;
    }
}
