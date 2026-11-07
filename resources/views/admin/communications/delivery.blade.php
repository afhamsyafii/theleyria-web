<x-admin.layout :title="'Delivery #'.$delivery->id">
<div class="communication-admin">
@include('admin.communications.nav')
<div class="admin-columns">
<section class="admin-card">
<h2>{{ $delivery->revision?->template?->name }}</h2>
<p>{{ $delivery->simulation ? 'Simulated only · no external email sent. ' : '' }}{{ $delivery->status==='accepted' ? 'Accepted by transport. Inbox delivery is unverified.' : ucfirst($delivery->status) }}</p>
<p>Recipient: {{ $delivery->recipient_mask }} · Attempts: {{ $delivery->attempts }}</p>
<p>Trigger: {{ str_replace('_',' ',$delivery->event?->kind ?? 'Historical event') }} · {{ $delivery->event?->actor_id ? 'Authorised staff #'.$delivery->event->actor_id : 'Business workflow / scheduler' }}</p>
<p>Created {{ $delivery->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT. Expires {{ $delivery->expires_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT.</p>
@if($delivery->accepted_at)<p>Accepted {{ $delivery->accepted_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT.</p>@endif
@if($delivery->enquiry_id)<a href="{{ route('admin.enquiries.show',$delivery->enquiry_id) }}">Open authorised enquiry</a>@endif
@if($delivery->error_category)<p class="admin-notice">Safe error category: {{ str_replace('_',' ',$delivery->error_category) }}. Provider diagnostics and credentials are never displayed.</p>@endif
@if($delivery->next_attempt_at)<p>Next automatic retry {{ $delivery->next_attempt_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i:s') }} MYT.</p>@endif
@if($delivery->status==='pending' && !$delivery->confirmed_at && $delivery->payload)
<form method="post" action="{{ route('admin.communications.confirm',$delivery) }}" class="admin-form mt-8">@csrf
<input type="hidden" name="version" value="{{ $delivery->version }}">
<p>Exact recipient: <strong>{{ $delivery->payload['recipient'] }}</strong></p>
<label><input type="checkbox" name="confirm_recipient" value="1" required> I verified the recipient and transactional purpose.</label>
<label><input type="checkbox" name="confirm_message" value="1" required> I reviewed the complete message and authorise queueing it.</label>
@if($readiness)<p>Queueing remains blocked until environment and transport configuration are ready.</p>@endif
<button class="admin-button">Confirm and queue message</button>
</form>
@endif
@if($delivery->status==='failed' && in_array($delivery->error_category,['transient','configuration','ambiguous']) && $delivery->attempts<config('communications.max_attempts') && $delivery->payload && $delivery->expires_at->isFuture())
@if($delivery->error_category!=='ambiguous' || auth()->user()->can('configure-communications'))
<form method="post" action="{{ route('admin.communications.retry',$delivery) }}" class="admin-form mt-8">@csrf<input type="hidden" name="version" value="{{ $delivery->version }}">
@if($delivery->error_category==='ambiguous')<p>The previous attempt may already have been accepted. Consult the provider before retrying.</p><label><input type="checkbox" name="risk" value="1" required> I checked provider non-acceptance and acknowledge duplicate delivery risk.</label>@endif
<button class="admin-button">Request safe retry</button></form>
@endif
@endif
@if(in_array($delivery->status,['pending','queued','failed']))
<form method="post" action="{{ route('admin.communications.cancel',$delivery) }}" class="mt-8">@csrf<input type="hidden" name="version" value="{{ $delivery->version }}"><button class="admin-button secondary">Cancel message</button></form>
@endif
@can('configure-communications')
@if($delivery->payload && in_array($delivery->status,['accepted','failed','cancelled']))
<form class="admin-form mt-8" method="post" action="{{ route('admin.communications.redact',$delivery) }}">@csrf<input type="hidden" name="version" value="{{ $delivery->version }}"><label><input type="checkbox" name="confirm_redaction" value="1" required> Permanently redact this encrypted message snapshot; retry will be unavailable.</label><button class="admin-button secondary">Redact message snapshot</button></form>
@endif
@endcan
<h3 class="mt-8">Attempt history</h3>
@forelse($delivery->attemptHistory as $attempt)<p>Attempt {{ $attempt->number }} · {{ $attempt->status }} · {{ $attempt->error_category ?: 'No error recorded' }}<br><small>{{ $attempt->started_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i:s') }} MYT</small></p>@empty<p>No provider attempt yet.</p>@endforelse
</section>
<section class="admin-card"><h2>Reviewed message snapshot</h2>
@if($delivery->payload)
<p>Subject: {{ $delivery->payload['subject'] }}</p>
<iframe title="Exact email preview" sandbox="" referrerpolicy="no-referrer" src="{{ route('admin.communications.body',$delivery) }}" class="communication-preview"></iframe>
<details class="mt-8"><summary>Plaintext alternative</summary><p class="admin-message">{{ $delivery->payload['text'] }}</p></details>
@else<p>The encrypted snapshot is unavailable or was redacted under the retention policy. Delivery metadata is preserved.</p>@endif
</section>
</div>
</div>
</x-admin.layout>
