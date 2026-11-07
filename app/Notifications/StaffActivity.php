<?php

namespace App\Notifications;

use App\Models\CommunicationEvent;
use Illuminate\Notifications\Notification;

class StaffActivity extends Notification
{
    public function __construct(private CommunicationEvent $event) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return ['event_id' => $this->event->id, 'kind' => $this->event->kind, 'enquiry_id' => $this->event->enquiry_id, 'calendar_entry_id' => $this->event->calendar_entry_id];
    }
}
