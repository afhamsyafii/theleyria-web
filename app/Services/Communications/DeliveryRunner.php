<?php

namespace App\Services\Communications;

use App\Models\AuditEvent;
use App\Models\CalendarEntry;
use App\Models\CommunicationAttempt;
use App\Models\CommunicationDelivery;
use App\Models\CommunicationSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\HttpTransportException;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;

class DeliveryRunner
{
    public function contextValid(CommunicationDelivery $d): bool
    {
        if (! $d->payload || $d->expires_at->isPast() || $d->event?->cancelled) {
            return false;
        }$settings = app(CommunicationSettings::class)->values();
        if (empty($settings['enabled']) || CommunicationSetting::find(1)->version !== ($d->guard['settings_version'] ?? null)) {
            return false;
        }$revision = $d->revision;
        if (! $revision || $revision->schema_version !== 1 || ! $revision->approved_at || ! $revision->template?->enabled) {
            return false;
        }
        if ($d->confirmed_by && ! User::find($d->confirmed_by)?->managesBusiness()) {
            return false;
        }
        if (($d->guard['audience'] ?? '') === 'test') {
            return ! $d->confirmed_by || User::find($d->confirmed_by)?->admin_role === 'super-admin';
        }
        $enquiry = $d->enquiry;
        if (! $enquiry || ! $enquiry->consented_at) {
            return false;
        }$recipient = $d->payload['recipient'];
        if (($d->guard['audience'] ?? 'customer') === 'customer' && strcasecmp($recipient, $enquiry->email) !== 0) {
            return false;
        }
        if (($d->guard['audience'] ?? '') === 'staff') {
            $staff = User::whereRaw('lower(email) = ?', [strtolower($recipient)])->where('was_staff', true)->first();
            if ($staff && ! $staff->managesBusiness()) {
                return false;
            }
        }
        $user = null;
        if ($d->recipient_user_id) {
            $user = User::find($d->recipient_user_id);
            if (! $user?->managesBusiness() || strcasecmp($recipient, $user->email) !== 0) {
                return false;
            }
        } elseif (($d->guard['audience'] ?? '') === 'staff' && ! in_array(strtolower($recipient), array_map('strtolower', $settings['staff_recipients'] ?? []), true)) {
            return false;
        }
        if (isset($d->guard['reminder_generation']) && ($enquiry->communication_version !== (int) $d->guard['reminder_generation'] || (int) $enquiry->assigned_to !== (int) $d->recipient_user_id || $enquiry->follow_up_date?->format('Y-m-d') !== ($d->guard['due_date'] ?? null))) {
            return false;
        }
        if (isset($d->guard['reminder_generation'])) {
            $kind = $d->event?->kind;
            $today = today('Asia/Kuala_Lumpur')->format('Y-m-d');
            if (! $user || ! app(StaffNotifications::class)->enabled($user, $kind, 'email')) {
                return false;
            }
            if ($kind === 'followup_upcoming' && $d->guard['due_date'] < $today) {
                return false;
            }
            if ($kind === 'followup_overdue' && $d->guard['due_date'] >= $today) {
                return false;
            }
        }
        if (in_array($d->kind, ['booking_confirmation', 'booking_release'], true)) {
            $entry = CalendarEntry::find($d->guard['booking_id'] ?? null);
            if (! $entry || (int) $entry->communication_version !== ($d->guard['booking_generation'] ?? -1)) {
                return false;
            }$confirmed = $entry->status === 'confirmed' && (int) $entry->enquiry_id === $enquiry->id && $enquiry->status === 'confirmed';
            if ($d->kind === 'booking_confirmation' && ! $confirmed) {
                return false;
            }if ($d->kind === 'booking_release' && ($confirmed || $enquiry->booking()->where('status', 'confirmed')->exists())) {
                return false;
            }
        }

        return true;
    }

    public function run(int $id): bool
    {
        $allowedOuter = app()->environment('testing') && config('communications.allow_test_transport') ? 1 : 0;
        if (DB::transactionLevel() > $allowedOuter) {
            return false;
        }
        $claim = DB::transaction(function () use ($id) {
            $d = app(DeliveryManager::class)->lock($id);
            if ($d->status !== 'queued' || ! $d->confirmed_at || $d->attempts >= config('communications.max_attempts')) {
                return null;
            }
            if (! $this->contextValid($d)) {
                $d->update(['status' => 'cancelled', 'error_category' => 'context_changed', 'version' => $d->version + 1]);

                return null;
            }
            if (app(DeliveryTransport::class)->readiness()) {
                $d->update(['status' => 'failed', 'error_category' => 'configuration', 'version' => $d->version + 1]);

                return null;
            }
            $token = (string) Str::uuid();
            $d->attempts++;
            $d->status = 'attempting';
            $d->attempted_at = now();
            $d->claim_token = $token;
            $d->version++;
            $d->save();
            CommunicationAttempt::create(['communication_delivery_id' => $id, 'number' => $d->attempts, 'token' => $token, 'status' => 'attempting', 'started_at' => now()]);

            return ['token' => $token, 'payload' => $d->payload];
        }, 3);
        if (! $claim) {
            return false;
        }
        try {
            TemplateRenderer::address($claim['payload']['recipient']);
            TemplateRenderer::address($claim['payload']['from_address']);
            TemplateRenderer::address($claim['payload']['reply_to']);
            $result = app(DeliveryTransport::class)->send($claim['payload']);
            $this->finish($id, $claim['token'], null, $result);
        } catch (\Throwable $error) {
            $category = $this->category($error);
            $this->finish($id, $claim['token'], $category);
        }

        return true;
    }

    private function category(\Throwable $error): string
    {
        if ($error instanceof SafeDeliveryFailure) {
            return in_array($error->category, ['transient', 'permanent', 'configuration', 'ambiguous'], true) ? $error->category : 'ambiguous';
        }
        if ($error instanceof ValidationException) {
            return 'permanent';
        }$code = (int) $error->getCode();
        if ($error instanceof UnexpectedResponseException) {
            if (in_array($code, [530, 534, 535], true)) {
                return 'configuration';
            }if ($code >= 400 && $code < 500) {
                return 'transient';
            }if ($code >= 500 && $code < 600) {
                return 'permanent';
            }
        }
        if ($error instanceof HttpTransportException) {
            try {
                $status = $error->getResponse()->getStatusCode();
            } catch (\Throwable) {
                return 'ambiguous';
            }if ($status === 429) {
                return 'transient';
            }if (in_array($status, [401, 403], true)) {
                return 'configuration';
            }if ($status >= 400 && $status < 500 && $status !== 408) {
                return 'permanent';
            }
        }

        return 'ambiguous';
    }

    private function finish(int $id, string $token, ?string $error, array $result = []): void
    {
        DB::transaction(function () use ($id, $token, $error, $result) {
            $d = app(DeliveryManager::class)->lock($id);
            if ($d->status !== 'attempting' || $d->claim_token !== $token) {
                return;
            }$state = $error ? 'failed' : 'accepted';
            $retry = $error === 'transient' && $d->attempts < config('communications.max_attempts') ? now()->addSeconds(config('communications.backoff')[min($d->attempts - 1, 2)]) : null;
            $d->update(['status' => $state, 'error_category' => $error, 'next_attempt_at' => $retry, 'accepted_at' => $error ? null : now(), 'transport' => $result['transport'] ?? null, 'simulation' => $result['simulation'] ?? false, 'version' => $d->version + 1]);
            CommunicationAttempt::where('token', $token)->update(['status' => $state, 'error_category' => $error, 'provider_id' => $result['provider_id'] ?? null, 'ended_at' => now()]);
            AuditEvent::record('communications.'.$state, $d, ['attempt' => $d->attempts, 'category' => $error, 'simulation' => $d->simulation]);
        }, 3);
    }

    public function recoverStale(): int
    {
        $ids = CommunicationDelivery::where('status', 'attempting')->where('attempted_at', '<', now()->subSeconds(config('communications.stale_after')))->pluck('id');
        foreach ($ids as $id) {
            DB::transaction(function () use ($id) {
                $d = app(DeliveryManager::class)->lock($id);
                if ($d->status !== 'attempting' || ! $d->attempted_at->lt(now()->subSeconds(config('communications.stale_after')))) {
                    return;
                }$d->update(['status' => 'failed', 'error_category' => 'ambiguous', 'version' => $d->version + 1]);
                CommunicationAttempt::where('token', $d->claim_token)->update(['status' => 'failed', 'error_category' => 'ambiguous', 'ended_at' => now()]);
                AuditEvent::record('communications.ambiguous', $d, ['attempt' => $d->attempts]);
            }, 3);
        }

        return $ids->count();
    }
}
