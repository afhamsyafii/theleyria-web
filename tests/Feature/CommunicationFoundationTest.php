<?php

use App\Jobs\DeliverCommunication;
use App\Mail\CommunicationMessage;
use App\Models\CommunicationAttempt;
use App\Models\CommunicationDelivery;
use App\Models\CommunicationEvent;
use App\Models\CommunicationSetting;
use App\Models\EmailTemplate;
use App\Models\EmailTemplateRevision;
use App\Services\Communications\CommunicationSettings;
use App\Services\Communications\DeliveryManager;
use App\Services\Communications\DeliveryRunner;
use App\Services\Communications\DeliveryTransport;
use App\Services\Communications\MessageContext;
use App\Services\Communications\TemplateManager;
use App\Services\Communications\TemplateRenderer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;

function communicationFixture(string $key = 'enquiry_ack', bool $live = true): array
{
    auth()->setUser(businessStaff('super-admin'));
    config(['communications.live_delivery' => $live, 'communications.allow_test_transport' => true, 'communications.mailer' => 'array', 'communications.queue_connection' => 'database']);
    Mail::fake();
    Queue::fake();
    Notification::fake();
    $t = EmailTemplate::where('key', $key)->firstOrFail();
    $spec = config('communication-templates.'.$key);
    $r = app(TemplateManager::class)->save($t->id, $spec['subject'], $spec['body'], 1);
    app(TemplateManager::class)->publish($t->id, $r->id, 2, true, true);
    $values = ['enabled' => true, 'in_app' => false, 'sender_name' => 'Synthetic Studio', 'from_address' => 'studio@example.test', 'reply_to' => 'reply@example.test', 'staff_recipients' => ['staff@example.test'], 'reminder_lead_days' => 1];
    if ($key === 'enquiry_ack') {
        $values['acknowledgements'] = true;
    }if ($key === 'new_enquiry') {
        $values['staff_alerts'] = true;
    }app(CommunicationSettings::class)->save($values, 1, true);
    $enquiry = businessEnquiry();
    $event = CommunicationEvent::create(['key' => 'synthetic:'.Str::uuid(), 'kind' => 'enquiry_received', 'enquiry_id' => $enquiry->id, 'data' => []]);

    return compact('t', 'r', 'enquiry', 'event');
}
function foundationDelivery(array $fixture, bool $automatic = true): CommunicationDelivery
{
    return app(DeliveryManager::class)->create($fixture['event'], $fixture['t']->key, $fixture['enquiry']->email, app(MessageContext::class)->forEnquiry($fixture['enquiry']), ['audience' => 'customer'], $automatic);
}
it('keeps email disabled and unapproved by default without storing provider credentials', function () {
    expect(CommunicationSetting::find(1)->data['enabled'])->toBeFalse()->and(EmailTemplate::where('enabled', true)->count())->toBe(0)->and(EmailTemplateRevision::count())->toBe(0);
    $this->actingAs(businessStaff('super-admin'));
    expect(fn () => app(CommunicationSettings::class)->save(['enabled' => true, 'sender_name' => 'Synthetic', 'from_address' => 'studio@example.test', 'acknowledgements' => true, 'reminder_lead_days' => 1], 1, true))->toThrow(ValidationException::class);
    expect(fn () => app(CommunicationSettings::class)->save(['smtp_password' => 'secret', 'reminder_lead_days' => 1], 1, true))->toThrow(ValidationException::class);
});
it('validates allowlisted template tokens safe formatting and rejects executable or private template inputs', function (string $subject, string $body) {
    expect(fn () => app(TemplateRenderer::class)->validate('enquiry_ack', $subject, $body))->toThrow(ValidationException::class);
})->with([
    ['Safe', '{{internal_notes}}'], ['Safe', '{{customer_email}}'], ['Safe', '{{phpinfo()}}'], ['Safe', '{!! system("bad") !!}'], ['Safe', '<script>bad</script>'], ['Safe', '[Click](https://evil.example)'], ["Safe\r\nBcc: victim@example.test", 'Body'], ['Safe', '@php system("bad"); @endphp'],
]);
it('escapes substituted client content after Markdown rendering and strips subject header controls', function () {
    $result = app(TemplateRenderer::class)->render('enquiry_ack', 'Hello {{customer_name}}', 'Hello **{{customer_name}}**', ['customer_name' => "[Click](https://evil.example)<script>bad</script>\r\nBcc: bad@example.test"]);
    expect($result['html'])->toContain('&lt;script&gt;')->not->toContain('<script>', 'href="https://evil.example"')->and($result['subject'])->not->toContain("\r", "\n");
});
it('creates encrypted immutable snapshots and only queues once per logical event and recipient', function () {
    $f = communicationFixture();
    $d = foundationDelivery($f);
    foundationDelivery($f);
    expect(CommunicationDelivery::count())->toBe(1)->and($d->fresh()->status)->toBe('queued');
    Queue::assertPushed(DeliverCommunication::class, 1);
    Mail::assertNothingSent();
    $raw = DB::table('communication_deliveries')->value('payload');
    expect($raw)->not->toContain($f['enquiry']->email, $f['enquiry']->message);
    $snapshot = $d->payload;
    $next = app(TemplateManager::class)->save($f['t']->id, 'Revised subject', 'Revised body', 3);
    app(TemplateManager::class)->publish($f['t']->id, $next->id, 4, true, true);
    expect($d->fresh()->payload)->toBe($snapshot)->and(fn () => $f['r']->update(['body' => 'Overwrite']))->toThrow(LogicException::class);
});
it('claims and simulates a message once even when identical queued jobs are repeated', function () {
    $f = communicationFixture();
    $d = foundationDelivery($f);
    expect(app(DeliveryRunner::class)->run($d->id))->toBeTrue()->and(app(DeliveryRunner::class)->run($d->id))->toBeFalse();
    $d->refresh();
    expect($d->status)->toBe('accepted')->and($d->simulation)->toBeTrue()->and($d->attempts)->toBe(1)->and(CommunicationAttempt::count())->toBe(1);
    Mail::assertSent(CommunicationMessage::class, 1);
    expect(serialize(new DeliverCommunication($d->id)))->not->toContain($f['enquiry']->email, $f['enquiry']->message);
});
it('does not process provider delivery inside an uncommitted business transaction', function () {
    $f = communicationFixture();
    $d = foundationDelivery($f);
    DB::transaction(function () use ($d) {
        expect(app(DeliveryRunner::class)->run($d->id))->toBeFalse();
        Mail::assertNothingSent();
    });
    expect(app(DeliveryRunner::class)->run($d->id))->toBeTrue();
    Mail::assertSent(CommunicationMessage::class, 1);
});
it('rolls back delivery records and after-commit dispatch on transaction failure', function () {
    $f = communicationFixture();
    try {
        DB::transaction(function () use ($f) {
            foundationDelivery($f);
            Queue::assertNothingPushed();
            throw new RuntimeException('Synthetic rollback');
        });
    } catch (RuntimeException) {
    }expect(CommunicationDelivery::count())->toBe(0);
    Queue::assertNothingPushed();
    Mail::assertNothingSent();
});
it('retries only explicit temporary rejection using bounded backoff without leaking provider errors', function () {
    $f = communicationFixture();
    $d = foundationDelivery($f);
    app()->instance(DeliveryTransport::class, new class extends DeliveryTransport
    {
        public function send(array $snapshot): array
        {
            throw new UnexpectedResponseException('Synthetic smtp-password DO-NOT-LOG', 451);
        }
    });
    app(DeliveryRunner::class)->run($d->id);
    $d->refresh();
    expect($d->status)->toBe('failed')->and($d->error_category)->toBe('transient')->and($d->next_attempt_at)->not->toBeNull()->and(json_encode($d->toArray()))->not->toContain('DO-NOT-LOG', 'smtp-password');
    $this->travel(61)->seconds();
    app()->forgetInstance(DeliveryTransport::class);
    app(DeliveryManager::class)->kick($d->id);
    app(DeliveryRunner::class)->run($d->id);
    expect($d->fresh()->status)->toBe('accepted')->and($d->fresh()->attempts)->toBe(2);
    Mail::assertSent(CommunicationMessage::class, 1);
});
it('does not retry permanent rejection or unknown transport outcomes automatically', function (string $category, int $code) {
    $f = communicationFixture();
    $d = foundationDelivery($f);
    app()->instance(DeliveryTransport::class, new class($code)extends DeliveryTransport
    {
        public function __construct(private int $code) {}

        public function send(array $snapshot): array
        {
            if ($this->code) {
                throw new UnexpectedResponseException('Sensitive provider failure', $this->code);
            }throw new RuntimeException('Timeout after possible acceptance');
        }
    });
    app(DeliveryRunner::class)->run($d->id);
    app(DeliveryManager::class)->kick($d->id);
    expect($d->fresh()->error_category)->toBe($category)->and($d->fresh()->next_attempt_at)->toBeNull()->and($d->fresh()->attempts)->toBe(1);
    Queue::assertPushed(DeliverCommunication::class, 1);
    Mail::assertNothingSent();
})->with([['permanent', 550], ['ambiguous', 0]]);
it('blocks a disabled live-delivery fuse and never treats log transport as acceptance', function () {
    $f = communicationFixture(live: false);
    $d = foundationDelivery($f);
    expect($d->fresh()->status)->toBe('failed')->and($d->fresh()->error_category)->toBe('configuration')->and($d->fresh()->attempts)->toBe(0);
    Queue::assertNothingPushed();
    Mail::assertNothingSent();
    config(['communications.live_delivery' => true, 'communications.mailer' => 'log']);
    expect(app(DeliveryTransport::class)->readiness())->not->toBeNull();
});
it('cancels queued messages when recipient consent configuration or template eligibility changes', function () {
    $f = communicationFixture();
    $d = foundationDelivery($f);
    $f['enquiry']->update(['email' => 'changed@example.test']);
    app(DeliveryRunner::class)->run($d->id);
    expect($d->fresh()->status)->toBe('cancelled')->and($d->fresh()->attempts)->toBe(0);
    Mail::assertNothingSent();
});
it('requires Super Admin provider review acknowledgement for ambiguous retries', function () {
    $f = communicationFixture();
    $d = foundationDelivery($f);
    $token = (string) Str::uuid();
    $d->update(['status' => 'attempting', 'claim_token' => $token, 'attempts' => 1, 'attempted_at' => now()->subMinutes(6)]);
    CommunicationAttempt::create(['communication_delivery_id' => $d->id, 'number' => 1, 'token' => $token, 'status' => 'attempting', 'started_at' => now()->subMinutes(6)]);
    app(DeliveryRunner::class)->recoverStale();
    expect($d->fresh()->error_category)->toBe('ambiguous');
    $version = $d->fresh()->version;
    $this->actingAs(businessStaff());
    expect(fn () => app(DeliveryManager::class)->retry($d->id, $version, true))->toThrow(AuthorizationException::class);
    $this->actingAs(businessStaff('super-admin'));
    expect(fn () => app(DeliveryManager::class)->retry($d->id, $version, false))->toThrow(ValidationException::class);
    app(DeliveryManager::class)->retry($d->id, $version, true);
    expect($d->fresh()->status)->toBe('queued');
    Mail::assertNothingSent();
});

it('uses trusted absolute links and readable plaintext without parsing substituted customer markup', function () {
    config(['app.url' => 'https://studio.example.test']);
    $result = app(TemplateRenderer::class)->render('enquiry_ack', 'Hello', '**Hello {{customer_name}}**. [Ask the studio](/contact)', ['customer_name' => '<private> **literal**']);
    expect($result['html'])->toContain('href="https://studio.example.test/contact"', '&lt;private&gt; **literal**')->and($result['text'])->toContain('Hello <private> **literal**', 'Ask the studio (https://studio.example.test/contact)')->not->toContain('**Hello');
});
