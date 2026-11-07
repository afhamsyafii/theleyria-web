<?php

namespace App\Services\Communications;

use App\Models\CommunicationEvent;
use App\Models\Enquiry;
use App\Services\CommunityPublishing;

class WorkflowCommunications
{
    public function guard(Enquiry $enquiry, string $kind): array
    {
        if (! $enquiry->consented_at) {
            CommunityPublishing::fail('consent', 'Recorded enquiry consent is required.');
        }$guard = ['audience' => 'customer'];
        if ($kind === 'booking_confirmation') {
            $entry = $enquiry->booking()->where('status', 'confirmed')->first();
            if (! $entry || $enquiry->status !== 'confirmed') {
                CommunityPublishing::fail('booking', 'Only a real confirmed calendar booking can receive this message.');
            }$guard += ['booking_id' => $entry->id, 'booking_generation' => (int) $entry->communication_version];
        }
        if ($kind === 'booking_release') {
            $event = CommunicationEvent::where('enquiry_id', $enquiry->id)->where('kind', 'booking_released')->latest('id')->first();
            if (! $event || $enquiry->booking()->where('status', 'confirmed')->exists()) {
                CommunityPublishing::fail('booking', 'A real release event is required.');
            }$guard += ['booking_id' => $event->calendar_entry_id, 'booking_generation' => (int) $event->generation];
        }

        return $guard;
    }
}
