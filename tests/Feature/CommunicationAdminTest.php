<?php

use App\Models\CommunicationDelivery;
use App\Models\CommunicationSetting;
use App\Models\User;
use App\Services\Communications\DeliveryRunner;
use App\Services\Communications\WorkflowCommunications;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

it('protects every communication screen and business action from guests ordinary accounts and Editors', function () {
    $f = communicationFixture();
    $d = foundationDelivery($f);
    $urls = ['/admin/communications', '/admin/communications/notifications', '/admin/communications/settings', '/admin/communications/deliveries/'.$d->id, '/admin/communications/deliveries/'.$d->id.'/body', '/admin/communications/enquiries/'.$f['enquiry']->id.'/compose'];
    auth()->forgetGuards();
    $this->app['auth']->forgetGuards();
    foreach ($urls as $url) {
        $this->get($url)->assertRedirect('/login');
    }$this->actingAs(User::factory()->create());
    foreach ($urls as $url) {
        $this->get($url)->assertForbidden();
    }$this->actingAs(businessStaff('editor'));
    foreach ($urls as $url) {
        $this->get($url)->assertForbidden();
    }foreach (['confirm', 'cancel', 'retry'] as $action) {
        $this->post('/admin/communications/deliveries/'.$d->id.'/'.$action, ['version' => 1])->assertForbidden();
    }$this->get('/admin/communications/templates')->assertOk()->assertDontSee($f['enquiry']->email);
    $this->get('/admin/communications/templates/'.$f['t']->id)->assertOk()->assertDontSee('Approve and activate');
    $this->post('/admin/communications/templates/'.$f['t']->id.'/approve', ['version' => 3, 'revision' => $f['r']->id, 'approved' => 1])->assertForbidden();
    Mail::assertNothingSent();
});
it('renders delivery tables previews filters settings and synthetic drafts privately without sending', function () {
    $f = communicationFixture();
    $d = foundationDelivery($f);
    foreach (['/admin/communications', '/admin/communications?status=queued&kind=enquiry_ack&search=TL-ENQ-000001', '/admin/communications/deliveries/'.$d->id, '/admin/communications/templates', '/admin/communications/templates/'.$f['t']->id, '/admin/communications/settings', '/admin/communications/notifications', '/admin/communications/enquiries/'.$f['enquiry']->id.'/compose'] as $url) {
        $response = $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        expect($response->headers->get('Cache-Control'))->toContain('no-store');
    }
    $this->get('/admin/communications/deliveries/'.$d->id.'/body')->assertOk()->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'self'; sandbox");
    $this->get('/admin/communications/templates/'.$f['t']->id.'/render/'.$f['r']->id)->assertOk()->assertSee('Synthetic Preview Customer')->assertDontSee($f['enquiry']->full_name);
    $this->actingAs(businessStaff())->get('/admin/communications/settings')->assertForbidden();
    Mail::assertNothingSent();
});
it('supports own notification reads unread filters and all-read without exposing other accounts', function () {
    $admin = businessStaff();
    $other = businessStaff();
    app(WorkflowCommunications::class)->received(businessEnquiry());
    $n = $admin->notifications()->sole();
    $foreign = $other->notifications()->sole();
    $this->actingAs($admin)->get('/admin/communications/notifications?kind=enquiry_received&state=unread')->assertOk()->assertSee('Open TL-ENQ-000001');
    $this->patch('/admin/communications/notifications/'.$foreign->id, ['state' => 'read'])->assertNotFound();
    $this->patch('/admin/communications/notifications/'.$n->id, ['state' => 'read'])->assertSessionHasNoErrors();
    expect($n->fresh()->read_at)->not->toBeNull();
    $this->patch('/admin/communications/notifications/'.$n->id, ['state' => 'unread'])->assertSessionHasNoErrors();
    expect($n->fresh()->read_at)->toBeNull();
    $this->patch('/admin/communications/notifications/all')->assertSessionHasNoErrors();
    expect($admin->unreadNotifications()->count())->toBe(0)->and($other->unreadNotifications()->count())->toBe(1);
});
it('requires explicit manual confirmation rejects stale controls and preserves accepted history', function () {
    $f = communicationFixture('manual_followup');
    $url = '/admin/communications/enquiries/'.$f['enquiry']->id.'/preview';
    $data = ['template' => 'manual_followup', 'nonce' => (string) Str::uuid()];
    $this->post($url, $data)->assertRedirect();
    $this->post($url, $data)->assertRedirect();
    $d = CommunicationDelivery::sole();
    Queue::assertNothingPushed();
    $base = '/admin/communications/deliveries/'.$d->id;
    $this->post($base.'/confirm', ['version' => $d->version])->assertSessionHasErrors(['confirm_recipient', 'confirm_message']);
    $this->post($base.'/confirm', ['version' => $d->version + 1, 'confirm_recipient' => 1, 'confirm_message' => 1])->assertSessionHasErrors('version');
    $this->post($base.'/confirm', ['version' => $d->version, 'confirm_recipient' => 1, 'confirm_message' => 1])->assertSessionHasNoErrors();
    app(DeliveryRunner::class)->run($d->id);
    $d->refresh();
    $this->post($base.'/retry', ['version' => $d->version])->assertSessionHasErrors('delivery');
    $this->post($base.'/cancel', ['version' => $d->version])->assertSessionHasErrors('delivery');
    expect($d->fresh()->status)->toBe('accepted');
});
it('rejects hidden routing secrets header injection and stale approved template updates', function () {
    $f = communicationFixture();
    $this->put('/admin/communications/settings', ['version' => 2, 'approved' => 1, 'values' => ['smtp_password' => 'DO-NOT-STORE', 'reminder_lead_days' => 1]])->assertSessionHasErrors('values');
    $this->put('/admin/communications/settings', ['version' => 2, 'approved' => 1, 'values' => ['from_address' => "studio@example.test\r\nBcc:bad@example.test", 'reminder_lead_days' => 1]])->assertSessionHasErrors('values.from_address');
    expect(json_encode(CommunicationSetting::find(1)->data))->not->toContain('DO-NOT-STORE');
    $this->post('/admin/communications/templates/'.$f['t']->id, ['version' => 1, 'subject' => 'Stale', 'body' => 'Stale'])->assertSessionHasErrors('version');
    $this->post('/admin/communications/templates/'.$f['t']->id, ['version' => 3, 'subject' => 'Unsafe', 'body' => '{{customer_message}}'])->assertSessionHasErrors();
    Mail::assertNothingSent();
});

it('restricts early snapshot redaction to Super Admin and retains immutable delivery metadata', function () {
    $f = communicationFixture();
    $d = foundationDelivery($f);
    app(DeliveryRunner::class)->run($d->id);
    $url = '/admin/communications/deliveries/'.$d->id.'/redact';
    $version = $d->fresh()->version;
    $this->actingAs(businessStaff())->post($url, ['version' => $version, 'confirm_redaction' => 1])->assertForbidden();
    $this->actingAs(businessStaff('super-admin'))->post($url, ['version' => $version, 'confirm_redaction' => 1])->assertSessionHasNoErrors();
    expect($d->fresh()->payload)->toBeNull()->and($d->fresh()->status)->toBe('accepted')->and($d->fresh()->attempts)->toBe(1);
    $this->get('/admin/communications/deliveries/'.$d->id.'/body')->assertGone();
});
