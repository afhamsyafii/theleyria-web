<?php

namespace App\Services\Communications;

use App\Jobs\DeliverCommunication;
use App\Models\AuditEvent;
use App\Models\CommunicationDelivery;
use App\Models\CommunicationEvent;
use App\Models\CommunicationSetting;
use App\Models\EmailTemplate;
use App\Models\Enquiry;
use App\Services\CommunityPublishing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;

class DeliveryManager
{
    public function lock(int $id): CommunicationDelivery
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::table('communication_deliveries')->where('id', $id)->update(['version' => DB::raw('version')]);
        }

        return CommunicationDelivery::lockForUpdate()->findOrFail($id);
    }

    public function create(CommunicationEvent $event, string $key, string $recipient, array $context, array $guard = [], bool $automatic = true, ?int $recipientUser = null): ?CommunicationDelivery
    {
        $template = EmailTemplate::with('publishedRevision')->where('key', $key)->where('enabled', true)->first();
        $revision = $template?->publishedRevision;
        if (! $revision || ! $revision->approved_at || $revision->schema_version !== 1) {
            return null;
        }
        $settings = app(CommunicationSettings::class)->values();
        $hash = hash_hmac('sha256', strtolower($recipient), config('app.key'));
        $unique = hash('sha256', $event->id.':'.$key.':'.$hash);
        $existing = CommunicationDelivery::where('idempotency_key', $unique)->first();
        if ($existing) {
            return $existing;
        }
        $payload = null;
        $error = null;
        try {
            $recipient = TemplateRenderer::address($recipient);
            $rendered = app(TemplateRenderer::class)->render($key, $revision->subject, $revision->body, $context);
            $payload = [...$rendered, 'recipient' => $recipient, 'sender_name' => $settings['sender_name'] ?? $context['studio_name'], 'from_address' => $settings['from_address'] ?? '', 'reply_to' => $settings['reply_to'] ?? $settings['from_address'] ?? '', 'studio_name' => $context['studio_name'], 'reference' => $context['enquiry_reference'], 'admin_url' => config('communication-templates.'.$key.'.staff') ? ($context['admin_url'] ?? null) : null];
            $mask = TemplateRenderer::mask($recipient);
        } catch (ValidationException) {
            $error = 'invalid_recipient_or_content';
            $mask = 'Unavailable recipient';
        }
        $delivery = CommunicationDelivery::create(['communication_event_id' => $event->id, 'email_template_revision_id' => $revision->id, 'enquiry_id' => $event->enquiry_id, 'recipient_user_id' => $recipientUser, 'requested_by' => auth()->id(), 'confirmed_at' => $automatic ? now() : null, 'idempotency_key' => $unique, 'kind' => $key, 'recipient_mask' => $mask, 'recipient_hash' => $hash, 'payload' => $payload, 'guard' => ['settings_version' => CommunicationSetting::find(1)->version, ...$guard], 'status' => $error ? 'failed' : 'pending', 'error_category' => $error, 'expires_at' => now()->addHours(config('communications.ttl_hours'))]);
        AuditEvent::record('communications.delivery_created', $delivery, ['event' => $event->id, 'kind' => $key]);
        if ($automatic && ! $error) {
            DB::afterCommit(fn () => $this->kick($delivery->id));
        }

        return $delivery->refresh();
    }

    public function kick(int $id): void
    {
        try {
            $push = DB::transaction(function () use ($id) {
                $d = $this->lock($id);
                if (! $d->confirmed_at || ! $d->payload || ! in_array($d->status, ['pending', 'failed'], true) || ($d->status === 'failed' && $d->error_category !== 'transient') || ($d->next_attempt_at && $d->next_attempt_at->isFuture()) || $d->attempts >= config('communications.max_attempts')) {
                    return false;
                }$reason = app(DeliveryTransport::class)->readiness();
                if ($reason) {
                    $d->update(['status' => 'failed', 'error_category' => 'configuration', 'version' => $d->version + 1]);

                    return false;
                }$d->update(['status' => 'queued', 'next_attempt_at' => null, 'error_category' => null, 'version' => $d->version + 1]);

                return true;
            }, 3);
            if ($push) {
                try {
                    Queue::connection(config('communications.queue_connection'))->pushOn(config('communications.queue'), new DeliverCommunication($id));
                } catch (\Throwable) {
                    DB::transaction(function () use ($id) {
                        $d = $this->lock($id);
                        if ($d->status === 'queued') {
                            $d->update(['status' => 'pending', 'error_category' => 'queue_unavailable', 'version' => $d->version + 1]);
                        }
                    });
                    Log::warning('Communication queue unavailable', ['delivery_id' => $id]);
                }
            }
        } catch (\Throwable) {
            Log::warning('Communication dispatch deferred', ['delivery_id' => $id]);
        }
    }

    public function confirm(int $id, int $version): void
    {
        Gate::authorize('manage-communications');
        DB::transaction(function () use ($id, $version) {
            $d = $this->lock($id);
            if (($d->guard['audience'] ?? '') === 'test') {
                Gate::authorize('configure-communications');
            }
            if ($d->confirmed_at) {
                return;
            }CommunityPublishing::checkVersion($d, $version);
            if ($d->status !== 'pending' || ! $d->payload) {
                CommunityPublishing::fail('delivery', 'This preview cannot be confirmed.');
            }$settings = app(CommunicationSettings::class)->values();
            if (empty($settings['enabled']) || app(DeliveryTransport::class)->readiness()) {
                CommunityPublishing::fail('delivery', 'Approve routing and configure the live-delivery environment before queueing. Safe preview sends no email.');
            }if (! app(DeliveryRunner::class)->contextValid($d)) {
                CommunityPublishing::fail('delivery', 'The recipient, consent or business state changed. Create a fresh preview.');
            }$d->update(['confirmed_at' => now(), 'confirmed_by' => auth()->id(), 'version' => $d->version + 1]);
            AuditEvent::record('communications.manual_confirmed', $d);
            DB::afterCommit(fn () => $this->kick($id));
        }, 3);
    }

    public function retry(int $id, int $version, bool $risk = false): void
    {
        Gate::authorize('manage-communications');
        DB::transaction(function () use ($id, $version, $risk) {
            $d = $this->lock($id);
            CommunityPublishing::checkVersion($d, $version);
            if ($d->status !== 'failed' || ! in_array($d->error_category, ['transient', 'configuration', 'ambiguous'], true) || ! $d->payload || $d->expires_at->isPast() || $d->attempts >= config('communications.max_attempts')) {
                CommunityPublishing::fail('delivery', 'This delivery cannot be retried.');
            }if ($d->error_category === 'ambiguous') {
                Gate::authorize('configure-communications');
                if (! $risk) {
                    CommunityPublishing::fail('risk', 'Verify provider non-acceptance and acknowledge duplicate risk first.');
                }
            }if (app(DeliveryTransport::class)->readiness()) {
                CommunityPublishing::fail('delivery', 'Delivery remains blocked by environment or transport configuration.');
            }$d->update(['status' => 'pending', 'next_attempt_at' => null, 'error_category' => null, 'version' => $d->version + 1]);
            AuditEvent::record('communications.retry_requested', $d, ['ambiguous_risk_acknowledged' => $risk]);
            DB::afterCommit(fn () => $this->kick($id));
        }, 3);
    }

    public function cancel(int $id, int $version): void
    {
        Gate::authorize('manage-communications');
        DB::transaction(function () use ($id, $version) {
            $d = $this->lock($id);
            CommunityPublishing::checkVersion($d, $version);
            if (! in_array($d->status, ['pending', 'queued', 'failed'], true)) {
                CommunityPublishing::fail('delivery', 'An attempting or accepted message cannot be cancelled safely.');
            }$d->update(['status' => 'cancelled', 'error_category' => 'operator_cancelled', 'version' => $d->version + 1]);
            AuditEvent::record('communications.cancelled', $d);
        }, 3);
    }

    public function redact(int $id, int $version): void
    {
        Gate::authorize('configure-communications');
        DB::transaction(function () use ($id, $version) {
            $d = $this->lock($id);
            CommunityPublishing::checkVersion($d, $version);
            if (! in_array($d->status, ['accepted', 'failed', 'cancelled'], true)) {
                CommunityPublishing::fail('delivery', 'Cancel an unsent message before redacting its snapshot.');
            }
            CommunicationDelivery::whereKey($id)->update(['payload' => null, 'version' => $d->version + 1]);
            AuditEvent::record('communications.snapshot_redacted', $d);
        }, 3);
    }

    public function preview(Enquiry $enquiry, string $key, string $nonce): CommunicationDelivery
    {
        Gate::authorize('manage-communications');
        $spec = config('communication-templates')[$key] ?? null;
        if (! $spec || $spec['staff']) {
            CommunityPublishing::fail('template', 'Choose an approved customer template.');
        }

        return DB::transaction(function () use ($enquiry, $key, $nonce) {
            if (DB::connection()->getDriverName() === 'sqlite') {
                DB::table('enquiries')->where('id', $enquiry->id)->update(['communication_version' => DB::raw('communication_version')]);
            }
            $enquiry = Enquiry::lockForUpdate()->findOrFail($enquiry->id);
            $guard = app(WorkflowCommunications::class)->guard($enquiry, $key);
            $event = CommunicationEvent::firstOrCreate(['key' => 'manual:'.auth()->id().':'.$enquiry->id.':'.$nonce], ['kind' => 'manual', 'enquiry_id' => $enquiry->id, 'actor_id' => auth()->id(), 'data' => []]);
            $delivery = $this->create($event, $key, $enquiry->email, app(MessageContext::class)->forEnquiry($enquiry), $guard, false);
            if (! $delivery) {
                CommunityPublishing::fail('template', 'Approve and activate that template first.');
            }

            return $delivery->refresh();
        }, 3);
    }
}
