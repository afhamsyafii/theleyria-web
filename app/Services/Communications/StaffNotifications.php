<?php

namespace App\Services\Communications;

use App\Models\AuditEvent;
use App\Models\CommunicationEvent;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\StaffActivity;
use App\Services\CommunityPublishing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Ramsey\Uuid\Uuid;

class StaffNotifications
{
    public const KINDS = ['enquiry_received', 'enquiry_assigned', 'followup_upcoming', 'followup_overdue', 'booking_confirmed', 'booking_released'];

    public function preferences(User $user): array
    {
        return NotificationPreference::where('user_id', $user->id)->first()?->data ?? [];
    }

    public function enabled(User $user, string $kind, string $channel): bool
    {
        return (bool) ($this->preferences($user)[$kind][$channel] ?? ($channel === 'in_app'));
    }

    public function record(CommunicationEvent $event, User $user): void
    {
        $user->refresh();
        if (! $user->managesBusiness() || empty(app(CommunicationSettings::class)->values()['in_app']) || ! $this->enabled($user, $event->kind, 'in_app')) {
            return;
        }
        // Deterministic IDs make replays safe. Native database channel stores references only.
        $notification = new StaffActivity($event);
        $notification->id = (string) Uuid::uuid5(Uuid::NAMESPACE_URL, 'theleyria:'.$event->id.':'.$user->id);
        if (! $user->notifications()->whereKey($notification->id)->exists()) {
            $user->notifyNow($notification);
        }
    }

    public function save(User $user, array $data, int $version): void
    {
        Gate::authorize('manage-communications');
        $rules = ['data' => 'array:'.implode(',', self::KINDS)];
        foreach (self::KINDS as $kind) {
            $rules['data.'.$kind] = 'sometimes|array:in_app,email';
            foreach (['email', 'in_app'] as $channel) {
                $rules['data.'.$kind.'.'.$channel] = 'sometimes|boolean';
            }
        }$data = Validator::make(['data' => $data], $rules)->validate()['data'];
        DB::transaction(function () use ($user, $data, $version) {
            if (DB::connection()->getDriverName() === 'sqlite') {
                DB::table('users')->where('id', $user->id)->update(['id' => DB::raw('id')]);
            }User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $p = NotificationPreference::firstOrCreate(['user_id' => $user->id], ['data' => [], 'version' => 1]);
            CommunityPublishing::checkVersion($p, $version);
            $p->update(['data' => $data, 'version' => $p->version + 1]);
            AuditEvent::record('communications.preferences_updated', $p);
        }, 3);
    }

    public function visible(User $user)
    {
        return $user->notifications()->whereNotIn('data->event_id', CommunicationEvent::where('cancelled', true)->select('id'));
    }
}
