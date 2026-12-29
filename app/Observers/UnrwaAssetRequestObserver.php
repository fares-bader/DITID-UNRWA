<?php

namespace App\Observers;

use App\Models\UnrwaAssetRequest;
use App\Notifications\AccountUpdate;

class UnrwaAssetRequestObserver
{
    public function updated(UnrwaAssetRequest $request): void
    {
        if ($request->wasChanged('status')) {
            $request->user?->notify(new AccountUpdate('equipment', $request->id, strtolower($request->status)));
        }
    }
}
