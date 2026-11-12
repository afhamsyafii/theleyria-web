<?php

namespace App\Services\Communications;

use App\Models\CalendarEntry;
use App\Models\CommunicationDelivery;
use App\Models\CommunicationEvent;
use App\Models\Enquiry;
use App\Models\User;
use App\Services\CommunityPublishing;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class WorkflowCommunications
{
    public function event(string $key, string $kind, Enquiry $enquiry, ?CalendarEntry $entry = null, int $generation = 0, array $data = []): CommunicationEvent
    {
        return CommunicationEvent::firstOrCreate(['key' => $key], ['kind' => $kind, 'enquiry_id' => $enquiry->id, 'calendar_entry_id' => $entry?->id, 'actor_id' => auth()->id(), 'generation' => $generation, 'data' => $data]);
    }

    private function notify(CommunicationEvent $event, ?User $only = null): void
    {
        $users = $only ? collect([$only]) : User::whereIn('admin_role', ['admin', 'super-admin'])->where('is_active', true)->where('password_setup_required', false)->get();
        foreach ($users as $user) {
            app(StaffNotifications::class)->record($event, $user);
        }
    }

    private function automatic(CommunicationEvent $event, string $flag, string $key, Enquiry $enquiry, array $guard = []): void
    {
        $settings = app(CommunicationSettings::class)->values();
        if (empty($settings['enabled']) || empty($settings[$flag])) {
            return;
        }
        $context = app(MessageContext::class)->forEnquiry($enquiry);
        if ($key === 'new_enquiry') {
            foreach (array_unique(array_map('strtolower', $settings['staff_recipients'] ?? [])) as $email) {
                $staff = User::whereRaw('lower(email) = ?', [$email])->where('was_staff', true)->first();
                if ($staff && ! $staff->managesBusiness()) {
                    continue;
                }
                app(DeliveryManager::class)->create($event, $key, $email, $context, ['audience' => 'staff']);
            }
        } else {
            app(DeliveryManager::class)->create($event, $key, $enquiry->email, $context, ['audience' => 'customer', ...$guard]);
        }
    }

    public function received(Enquiry $enquiry): void
    {
        $event = $this->event('enquiry.received:'.$enquiry->id, 'enquiry_received', $enquiry);
        if (! $event->wasRecentlyCreated) {
            return;
        }
        $this->notify($event);
        $this->automatic($event, 'acknowledgements', 'enquiry_ack', $enquiry);
        $this->automatic($event, 'staff_alerts', 'new_enquiry', $enquiry);
    }

    public function booking(CalendarEntry $entry, array $before): void
    {
        $beforeDate = isset($before['date']) ? Carbon::parse($before['date'])->format('Y-m-d') : null;
        if (($before['status'] ?? null) === $entry->status && (int) ($before['enquiry_id'] ?? 0) === (int) $entry->enquiry_id && $beforeDate === $entry->date->format('Y-m-d')) {
            return;
        }
        $entry->increment('communication_version');
        $entry->refresh();
        if (($before['status'] ?? null) === 'confirmed' && (! ($entry->status === 'confirmed') || (int) $before['enquiry_id'] !== (int) $entry->enquiry_id)) {
            $old = Enquiry::find($before['enquiry_id']);
            if ($old) {
                $event = $this->event('booking.released:'.$entry->id.':'.$entry->communication_version, 'booking_released', $old, $entry, $entry->communication_version);
                $this->notify($event);
                $this->automatic($event, 'booking_releases', 'booking_release', $old, ['booking_id' => $entry->id, 'booking_generation' => $entry->communication_version]);
            }
        }
        if ($entry->status === 'confirmed' && $entry->enquiry_id) {
            $enquiry = Enquiry::findOrFail($entry->enquiry_id);
            $event = $this->event('booking.confirmed:'.$entry->id.':'.$entry->communication_version, 'booking_confirmed', $enquiry, $entry, $entry->communication_version);
            $this->notify($event);
            $this->automatic($event, 'booking_confirmations', 'booking_confirmation', $enquiry, ['booking_id' => $entry->id, 'booking_generation' => $entry->communication_version]);
        }
    }

    public function assigned(Enquiry $enquiry, array $before): void
    {
        $oldDate = isset($before['follow_up_date']) ? Carbon::parse($before['follow_up_date'])->format('Y-m-d') : null;
        if ((int) ($before['assigned_to'] ?? 0) === (int) $enquiry->assigned_to && $oldDate === $enquiry->follow_up_date?->format('Y-m-d')) {
            return;
        }
        $enquiry->increment('communication_version');
        $enquiry->refresh();
        $events = CommunicationEvent::where('enquiry_id', $enquiry->id)->whereIn('kind', ['followup_upcoming', 'followup_overdue']);
        $ids = $events->pluck('id');
        $events->update(['cancelled' => true]);
        CommunicationDelivery::whereIn('communication_event_id', $ids)->whereIn('status', ['pending', 'queued', 'failed'])->update(['status' => 'cancelled', 'error_category' => 'context_changed', 'version' => DB::raw('version + 1')]);
        if ((int) ($before['assigned_to'] ?? 0) !== (int) $enquiry->assigned_to && $enquiry->assigned_to) {
            $event = $this->event('enquiry.assigned:'.$enquiry->id.':'.$enquiry->communication_version, 'enquiry_assigned', $enquiry, null, $enquiry->communication_version);
            $user = User::find($enquiry->assigned_to);
            if ($user) {
                $this->notify($event, $user);
            }
        }
    }

    public function reminders(): int
    {
        $count = 0;
        $settings = app(CommunicationSettings::class)->values();
        $today = today('Asia/Kuala_Lumpur');
        Enquiry::whereNotNull('follow_up_date')->whereNotNull('assigned_to')->whereDate('follow_up_date', '<=', $today->copy()->addDays((int) ($settings['reminder_lead_days'] ?? 1)))->orderBy('id')->chunkById(100, function ($items) use (&$count, $today, $settings) {
            foreach ($items as $item) {
                DB::transaction(function () use ($item, &$count, $today, $settings) {
                    if (DB::connection()->getDriverName() === 'sqlite') {
                        DB::table('enquiries')->where('id', $item->id)->update(['communication_version' => DB::raw('communication_version')]);
                    }
                    $enquiry = Enquiry::lockForUpdate()->find($item->id);
                    if (! $enquiry?->follow_up_date || ! $enquiry->assigned_to || $enquiry->follow_up_date->format('Y-m-d') > $today->copy()->addDays((int) ($settings['reminder_lead_days'] ?? 1))->format('Y-m-d')) {
                        return;
                    }
                    $user = User::find($enquiry->assigned_to);
                    if (! $user?->managesBusiness()) {
                        return;
                    }
                    $kind = $enquiry->follow_up_date->format('Y-m-d') < $today->format('Y-m-d') ? 'followup_overdue' : 'followup_upcoming';
                    $due = $enquiry->follow_up_date->format('Y-m-d');
                    $event = $this->event($kind.':'.$enquiry->id.':'.$enquiry->communication_version.':'.$due, $kind, $enquiry, null, $enquiry->communication_version, ['due_date' => $due]);
                    if (! $event->wasRecentlyCreated) {
                        return;
                    }$count++;
                    $this->notify($event, $user);
                    if (! empty($settings['enabled']) && ! empty($settings['staff_reminders']) && app(StaffNotifications::class)->enabled($user, $kind, 'email')) {
                        app(DeliveryManager::class)->create($event, 'staff_reminder', $user->email, app(MessageContext::class)->forEnquiry($enquiry), ['audience' => 'staff', 'reminder_generation' => $enquiry->communication_version, 'due_date' => $due], true, $user->id);
                    }
                }, 3);
            }
        });

        return $count;
    }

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
