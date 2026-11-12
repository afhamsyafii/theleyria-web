<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommunicationDelivery;
use App\Models\CommunicationEvent;
use App\Models\CommunicationSetting;
use App\Models\EmailTemplate;
use App\Models\EmailTemplateRevision;
use App\Models\Enquiry;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Services\Communications\CommunicationSettings;
use App\Services\Communications\DeliveryManager;
use App\Services\Communications\DeliveryTransport;
use App\Services\Communications\MessageContext;
use App\Services\Communications\StaffNotifications;
use App\Services\Communications\TemplateManager;
use App\Services\Communications\TemplateRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CommunicationController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['status' => ['nullable', Rule::in(['pending', 'queued', 'attempting', 'accepted', 'failed', 'cancelled'])], 'kind' => ['nullable', Rule::in(array_keys(config('communication-templates')))], 'search' => 'nullable|string|max:100', 'enquiry' => 'nullable|integer']);
        $query = CommunicationDelivery::query()->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))->when($request->filled('kind'), fn ($q) => $q->where('kind', $request->kind))->when($request->filled('enquiry'), fn ($q) => $q->where('enquiry_id', $request->enquiry))->when($request->filled('search'), function ($q) use ($request) {
            $term = $request->string('search')->toString();
            $id = preg_replace('/^TL-ENQ-0*/i', '', $term);
            $q->where(fn ($q) => $q->where('recipient_mask', 'like', '%'.$term.'%')->orWhere('enquiry_id', ctype_digit($id) ? (int) $id : -1));
        });

        return view('admin.communications.index', ['deliveries' => $query->latest('id')->paginate(20)->withQueryString(), 'counts' => CommunicationDelivery::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'), 'readiness' => app(DeliveryTransport::class)->readiness()]);
    }

    public function show(CommunicationDelivery $delivery)
    {
        return view('admin.communications.delivery', ['delivery' => $delivery->load(['attemptHistory', 'revision.template', 'event']), 'readiness' => app(DeliveryTransport::class)->readiness()]);
    }

    public function body(CommunicationDelivery $delivery)
    {
        abort_unless($delivery->payload, 410);

        return response()->view('emails.communication', ['snapshot' => $delivery->payload])->header('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'self'; sandbox")->header('X-Content-Type-Options', 'nosniff');
    }

    public function compose(Enquiry $enquiry)
    {
        return view('admin.communications.compose', ['enquiry' => $enquiry, 'templates' => EmailTemplate::where('enabled', true)->whereIn('key', array_keys(array_filter(config('communication-templates'), fn ($spec) => ! $spec['staff'])))->whereHas('publishedRevision', fn ($q) => $q->whereNotNull('approved_at')->where('schema_version', 1))->get()]);
    }

    public function preview(Request $request, Enquiry $enquiry)
    {
        $data = $request->validate(['template' => 'required|string|max:50', 'nonce' => 'required|uuid']);
        $delivery = app(DeliveryManager::class)->preview($enquiry, $data['template'], $data['nonce']);

        return to_route('admin.communications.show', $delivery)->with('status', 'Preview saved. Review the exact recipient and message before confirming. No email has been sent.');
    }

    public function confirm(Request $request, CommunicationDelivery $delivery)
    {
        $data = $request->validate(['version' => 'required|integer|min:1', 'confirm_recipient' => 'accepted', 'confirm_message' => 'accepted']);
        if (($delivery->guard['audience'] ?? '') === 'test') {
            Gate::authorize('configure-communications');
        }app(DeliveryManager::class)->confirm($delivery->id, $data['version']);

        return back()->with('status', 'Message confirmed. Review its queue state below; this is not inbox confirmation.');
    }

    public function retry(Request $request, CommunicationDelivery $delivery)
    {
        $data = $request->validate(['version' => 'required|integer|min:1', 'risk' => 'sometimes|accepted']);
        if (($delivery->guard['audience'] ?? '') === 'test') {
            Gate::authorize('configure-communications');
        }app(DeliveryManager::class)->retry($delivery->id, $data['version'], $request->boolean('risk'));

        return back()->with('status', 'Retry requested. Review the delivery state.');
    }

    public function cancel(Request $request, CommunicationDelivery $delivery)
    {
        $data = $request->validate(['version' => 'required|integer|min:1']);
        app(DeliveryManager::class)->cancel($delivery->id, $data['version']);

        return back()->with('status', 'Message cancelled.');
    }

    public function redact(Request $request, CommunicationDelivery $delivery)
    {
        $data = $request->validate(['version' => 'required|integer|min:1', 'confirm_redaction' => 'accepted']);
        app(DeliveryManager::class)->redact($delivery->id, $data['version']);

        return back()->with('status', 'Encrypted message snapshot redacted. Delivery metadata is preserved.');
    }

    public function templates()
    {
        return view('admin.communications.templates', ['templates' => EmailTemplate::with('publishedRevision')->get()]);
    }

    public function template(EmailTemplate $template)
    {
        $template->load('revisions');
        $actor = auth()->user(); // Already refreshed by the session security boundary.
        $ids = $template->revisions->pluck('created_by')->filter()->unique()->reject(fn ($id) => (int) $id === $actor->id);
        $creators = $ids->isEmpty() ? collect() : User::whereIn('id', $ids)->get()->keyBy('id');
        foreach ($template->revisions as $revision) {
            $revision->setRelation('creator', (int) $revision->created_by === $actor->id ? $actor : $creators->get($revision->created_by));
        }

        return view('admin.communications.template', ['template' => $template, 'spec' => config('communication-templates.'.$template->key)]);
    }

    public function saveTemplate(Request $request, EmailTemplate $template)
    {
        $data = $request->validate(['subject' => 'required|string|max:255', 'body' => 'required|string|max:12000', 'version' => 'required|integer|min:1']);
        app(TemplateManager::class)->save($template->id, $data['subject'], $data['body'], $data['version']);

        return back()->with('status', 'Template draft saved. Existing approved messages keep their reviewed snapshot.');
    }

    public function publishTemplate(Request $request, EmailTemplate $template)
    {
        $data = $request->validate(['revision' => 'required|integer', 'version' => 'required|integer|min:1', 'approved' => 'accepted']);
        app(TemplateManager::class)->publish($template->id, $data['revision'], $data['version'], true, true);

        return back()->with('status', 'Template approved and activated. Automatic routing rules remain separate.');
    }

    public function disableTemplate(Request $request, EmailTemplate $template)
    {
        $data = $request->validate(['version' => 'required|integer|min:1']);
        app(TemplateManager::class)->disable($template->id, $data['version']);

        return back()->with('status', 'Template disabled. History is preserved.');
    }

    public function renderTemplate(EmailTemplate $template, EmailTemplateRevision $revision)
    {
        abort_unless($revision->email_template_id === $template->id && $revision->schema_version === 1, 404);
        $context = app(MessageContext::class)->synthetic();
        $render = app(TemplateRenderer::class)->render($template->key, $revision->subject, $revision->body, $context);

        return response()->view('emails.communication', ['snapshot' => [...$render, 'studio_name' => 'TheLeyria · Synthetic preview', 'reference' => 'TL-ENQ-PREVIEW', 'admin_url' => null]])->header('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'self'; sandbox");
    }

    public function settings()
    {
        return view('admin.communications.settings', ['setting' => CommunicationSetting::findOrFail(1), 'readiness' => app(DeliveryTransport::class)->readiness()]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate(['version' => 'required|integer|min:1', 'approved' => 'accepted', 'values' => 'required|array']);
        $values = $data['values'];
        Validator::make($values, ['staff_recipients' => 'nullable|string|max:1500'])->validate();
        $values['staff_recipients'] = array_values(array_filter(array_map('trim', preg_split('/\R/', $values['staff_recipients'] ?? ''))));
        app(CommunicationSettings::class)->save($values, $data['version'], true);

        return back()->with('status', 'Private communication settings saved. Provider secrets remain environment-managed.');
    }

    public function testPreview(Request $request)
    {
        $data = $request->validate(['nonce' => 'required|uuid']);
        $settings = app(CommunicationSettings::class)->values();
        $recipient = $settings['test_recipient'] ?? '';
        abort_unless($recipient, 422);
        $delivery = DB::transaction(function () use ($data, $recipient) {
            $event = CommunicationEvent::firstOrCreate(['key' => 'test:'.auth()->id().':'.$data['nonce']], ['kind' => 'synthetic_test', 'actor_id' => auth()->id(), 'data' => []]);
            $d = app(DeliveryManager::class)->create($event, 'enquiry_ack', $recipient, app(MessageContext::class)->synthetic(), ['audience' => 'test'], false);
            abort_unless($d, 422, 'Approve the acknowledgement template first.');

            return $d;
        });

        return to_route('admin.communications.show', $delivery)->with('status', 'Synthetic test preview only. No email has been sent.');
    }

    public function notifications(Request $request)
    {
        $request->validate(['kind' => ['nullable', Rule::in(StaffNotifications::KINDS)], 'state' => ['nullable', Rule::in(['read', 'unread'])]]);
        $q = app(StaffNotifications::class)->visible($request->user())->when($request->filled('kind'), fn ($q) => $q->where('data->kind', $request->kind))->when($request->state === 'unread', fn ($q) => $q->whereNull('read_at'))->when($request->state === 'read', fn ($q) => $q->whereNotNull('read_at'));

        $notifications = $q->paginate(20)->withQueryString();
        $enquiryIds = Enquiry::whereKey($notifications->pluck('data.enquiry_id')->filter()->unique())->pluck('id')->all();

        return view('admin.communications.notifications', ['notifications' => $notifications, 'enquiryIds' => $enquiryIds, 'preference' => NotificationPreference::firstOrNew(['user_id' => $request->user()->id], ['data' => [], 'version' => 1])]);
    }

    public function notification(Request $request, string $notification)
    {
        $data = $request->validate(['state' => ['required', Rule::in(['read', 'unread'])]]);
        $n = $request->user()->notifications()->findOrFail($notification);
        $n->update(['read_at' => $data['state'] === 'read' ? now() : null]);

        return back()->with('status', 'Notification updated.');
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }

    public function preferences(Request $request)
    {
        $data = $request->validate(['version' => 'required|integer|min:1', 'preferences' => 'required|array']);
        app(StaffNotifications::class)->save($request->user(), $data['preferences'], $data['version']);

        return back()->with('status', 'Notification preferences saved.');
    }
}
