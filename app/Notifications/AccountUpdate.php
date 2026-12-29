<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class AccountUpdate extends Notification
{
    public function __construct(public string $topic, public int $recordId, public string $status) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{topic: string, record_id: int, status: string} */
    public function toDatabase(object $notifiable): array
    {
        return ['topic' => $this->topic, 'record_id' => $this->recordId, 'status' => $this->status];
    }
}
