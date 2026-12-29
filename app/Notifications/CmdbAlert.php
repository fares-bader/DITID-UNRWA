<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class CmdbAlert extends Notification
{
    public function __construct(public int $objectId, public string $event, public ?string $due = null, public ?int $subjectId = null) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return ['topic' => 'cmdb', 'record_id' => $this->objectId, 'event' => $this->event, 'due' => $this->due, 'subject_id' => $this->subjectId];
    }
}
