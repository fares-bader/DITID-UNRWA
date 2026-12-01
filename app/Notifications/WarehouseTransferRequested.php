<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use App\Models\WarehouseTransfer;
use Illuminate\Notifications\Notification;

class WarehouseTransferRequested extends Notification
{
    use Queueable;

    public function __construct(public WarehouseTransfer $transfer)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, int|string> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'transfer_id' => $this->transfer->id,
            'title' => trans('general.warehouse_transfer_notification_title'),
            'message' => trans('general.warehouse_transfer_notification_message', [
                'source' => $this->transfer->sourceLocation?->name ?? '',
                'destination' => $this->transfer->destinationLocation?->name ?? '',
            ]),
            'url' => route('warehouse-transfers.index'),
        ];
    }
}
