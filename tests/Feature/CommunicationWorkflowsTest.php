<?php

use App\Jobs\DeliverCommunication;
use App\Mail\CommunicationMessage;
use App\Models\CommunicationDelivery;
use App\Models\CommunicationEvent;
use App\Models\CommunicationSetting;
use App\Models\EmailTemplate;
use App\Models\Enquiry;
use App\Notifications\StaffActivity;
use App\Services\BookingManager;
use App\Services\Communications\CommunicationSettings;
use App\Services\Communications\DeliveryMaintenance;
use App\Services\Communications\DeliveryManager;
use App\Services\Communications\DeliveryRunner;
use App\Services\Communications\StaffNotifications;
use App\Services\Communications\TemplateManager;
use App\Services\Communications\WorkflowCommunications;
use App\Services\OfferingEnquiries;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

function activateCommunication(string $key): void
{
    $t = EmailTemplate::where('key', $key)->firstOrFail();
    $spec = config('communication-templates.'.$key);
    $r = app(TemplateManager::class)->save($t->id, $spec['subject'], $spec['body'], $t->version);
    app(TemplateManager::class)->publish($t->id, $r->id, $t->fresh()->version, true, true);
}
function workflowSettings(array $overrides = []): void
{
    $s = CommunicationSetting::findOrFail(1);
    app(CommunicationSettings::class)->save([...$s->data, ...$overrides], $s->version, true);
}
it('records enquiries and intended email snapshots once while preserving consent and historical offerings', function () {
    $f = communicationFixture();
    activateCommunication('new_enquiry');
    workflowSettings(['in_app' => true, 'staff_alerts' => true]);
    $admin = auth()->user();
    $editor = businessStaff('editor');
    $other = businessStaff();
    $data = validEnquiry();
    unset($data['privacy_consent'],$data['website']);
    $e = app(OfferingEnquiries::class)->create($data);
    app(WorkflowCommunications::class)->received($e);
    expect(CommunicationEvent::where('key', 'enquiry.received:'.$e->id)->count())->toBe(1)->and(CommunicationDelivery::where('enquiry_id', $e->id)->count())->toBe(2)->and($e->consented_at)->not->toBeNull();
    Notification::assertSentTo([$admin, $other], StaffActivity::class);
    Notification::assertNotSentTo($editor, StaffActivity::class);
    Mail::assertNothingSent();
    $staff = CommunicationDelivery::where('enquiry_id', $e->id)->where('kind', 'new_enquiry')->sole();
    expect($staff->payload['html'])->toContain($e->venue, $e->email)->and($staff->payload['admin_url'])->toEndWith('/admin/enquiries/'.$e->id);
});
it('rejects invalid enquiries and rolls back notification delivery records with database failures', function () {
    communicationFixture();
    $count = Enquiry::count();
    $this->post('/contact', ['email' => 'bad'])->assertSessionHasErrors();
    expect(Enquiry::count())->toBe($count);
    try {
        DB::transaction(function () {
            $e = businessEnquiry();
            app(WorkflowCommunications::class)->received($e);
            throw new RuntimeException;
        });
    } catch (RuntimeException) {
    }expect(Enquiry::count())->toBe($count)->and(CommunicationDelivery::count())->toBe(0);
    Queue::assertNothingPushed();
    Mail::assertNothingSent();
});
it('never confirms a booking by email or status and invalidates stale queued confirmations after release', function () {
    $f = communicationFixture('booking_confirmation');
    activateCommunication('booking_release');
    workflowSettings(['booking_confirmations' => true, 'booking_releases' => true]);
    $e = $f['enquiry'];
    expect(fn () => app(DeliveryManager::class)->preview($e, 'booking_confirmation', (string) Str::uuid()))->toThrow(ValidationException::class);
    $entry = app(BookingManager::class)->save(['date' => '2027-06-12', 'status' => 'confirmed', 'enquiry_id' => $e->id]);
    $d = CommunicationDelivery::where('kind', 'booking_confirmation')->sole();
    expect($e->fresh()->status)->toBe('confirmed')->and($d->status)->toBe('queued');
    app(BookingManager::class)->save(['date' => '2027-06-12', 'status' => 'confirmed', 'enquiry_id' => $e->id], $entry->id);
    expect(CommunicationDelivery::count())->toBe(1);
    app(BookingManager::class)->save(['date' => '2027-06-12', 'status' => 'available', 'enquiry_id' => $e->id], $entry->id);
    app(DeliveryRunner::class)->run($d->id);
    expect($d->fresh()->status)->toBe('cancelled')->and(CommunicationDelivery::where('kind', 'booking_release')->count())->toBe(1)->and($e->fresh()->status)->toBe('contacted');
    Mail::assertNothingSent();
});
it('does not send customer email when internal status assignment or follow-up changes', function () {
    $f = communicationFixture();
    workflowSettings(['in_app' => true]);
    $e = $f['enquiry'];
    $staff = auth()->user();
    $this->patch('/admin/enquiries/'.$e->id, ['status' => 'quotation_sent', 'assigned_to' => $staff->id, 'follow_up_date' => '2026-11-08'])->assertSessionHasNoErrors();
    expect(CommunicationDelivery::count())->toBe(0)->and($e->fresh()->communication_version)->toBe(1);
    Notification::assertSentTo($staff, StaffActivity::class, fn ($n) => $n->toDatabase($staff)['kind'] === 'enquiry_assigned');
    Mail::assertNothingSent();
});
it('records deduplicated MYT upcoming and overdue reminders for the assignee and cancels stale generations', function () {
    $f = communicationFixture('staff_reminder');
    workflowSettings(['in_app' => true, 'staff_reminders' => true]);
    $user = auth()->user();
    app(StaffNotifications::class)->save($user, ['followup_upcoming' => ['email' => true, 'in_app' => true], 'followup_overdue' => ['email' => true, 'in_app' => true]], 1);
    $this->travelTo(Carbon::parse('2026-11-07 00:30', 'Asia/Kuala_Lumpur'));
    $e = $f['enquiry'];
    $e->update(['assigned_to' => $user->id, 'follow_up_date' => '2026-11-08']);
    $workflow = app(WorkflowCommunications::class);
    expect($workflow->reminders())->toBe(1)->and($workflow->reminders())->toBe(0);
    $old = CommunicationDelivery::where('kind', 'staff_reminder')->sole();
    expect($old->recipient_user_id)->toBe($user->id);
    $this->patch('/admin/enquiries/'.$e->id, ['status' => 'contacted', 'assigned_to' => $user->id, 'follow_up_date' => '2026-11-06'])->assertSessionHasNoErrors();
    expect($old->fresh()->status)->toBe('cancelled')->and($workflow->reminders())->toBe(1)->and($workflow->reminders())->toBe(0);
    app(DeliveryRunner::class)->run($old->id);
    expect($old->fresh()->attempts)->toBe(0);
    Mail::assertNothingSent();
});
it('stores concise native notifications only for business staff and honours disabled preferences', function () {
    $super = businessStaff('super-admin');
    $admin = businessStaff();
    $editor = businessStaff('editor');
    $e = businessEnquiry();
    app(WorkflowCommunications::class)->received($e);
    $event = CommunicationEvent::sole();
    app(StaffNotifications::class)->record($event, $admin);
    expect($admin->notifications()->count())->toBe(1)->and($super->notifications()->count())->toBe(1)->and($editor->notifications()->count())->toBe(0)->and(json_encode($admin->notifications()->first()->data))->not->toContain($e->full_name, $e->email, $e->message);
    $this->actingAs($admin);
    app(StaffNotifications::class)->save($admin, ['enquiry_received' => ['in_app' => false]], 1);
    app(WorkflowCommunications::class)->received(businessEnquiry());
    expect($admin->notifications()->count())->toBe(1);
});
it('recovers a broker handoff crash without accepting duplicates and expires old snapshots safely', function () {
    $f = communicationFixture();
    $d = foundationDelivery($f);
    $d->update(['updated_at' => now()->subMinutes(6)]);
    expect(app(DeliveryMaintenance::class)->dispatch())->toBe(1);
    app(DeliveryRunner::class)->run($d->id);
    app(DeliveryRunner::class)->run($d->id);
    Mail::assertSent(CommunicationMessage::class, 1);
    $d->update(['updated_at' => now()->subDays(91)]);
    expect(app(DeliveryMaintenance::class)->prune())->toBe(1)->and($d->fresh()->payload)->toBeNull()->and($d->fresh()->status)->toBe('accepted')->and(Enquiry::find($f['enquiry']->id))->not->toBeNull();
});
it('requires fresh manual preview and explicit confirmation with nonce duplicate protection', function () {
    $f = communicationFixture('manual_followup');
    $nonce = (string) Str::uuid();
    $manager = app(DeliveryManager::class);
    $d = $manager->preview($f['enquiry'], 'manual_followup', $nonce);
    $again = $manager->preview($f['enquiry'], 'manual_followup', $nonce);
    expect($again->id)->toBe($d->id)->and($d->confirmed_at)->toBeNull();
    Queue::assertNothingPushed();
    $manager->confirm($d->id, $d->version);
    $manager->confirm($d->id, $d->version);
    Queue::assertPushed(DeliverCommunication::class, 1);
    app(DeliveryRunner::class)->run($d->id);
    Mail::assertSent(CommunicationMessage::class,1);
    expect($f['enquiry']->fresh()->status)->toBe('new');
});
