<x-admin.layout :title="'Enquiry #'.$enquiry->id">
<a href="{{ route('admin.enquiries') }}">← All enquiries</a>
<div class="admin-actions mt-8"><a href="{{ route('admin.communications.compose',$enquiry) }}">Send message · preview first</a><a href="{{ route('admin.communications.index',['enquiry'=>$enquiry->id]) }}">Communication history</a></div>
@if($enquiry->follow_up_date && $enquiry->follow_up_date->lt(today('Asia/Kuala_Lumpur')))<p class="admin-notice">Follow-up overdue since {{ $enquiry->follow_up_date->format('d M Y') }} MYT.</p>@endif
<div class="admin-columns mt-8">
<section class="admin-card">
<h2>{{ $enquiry->full_name }}</h2>
<dl class="admin-details">@foreach(['email' => 'Email', 'phone' => 'Phone / WhatsApp', 'partner_name' => 'Partner', 'event_type' => 'Event type', 'venue' => 'Venue', 'service' => 'Interested service', 'preferred_package' => 'Preferred package', 'budget' => 'Budget', 'referral' => 'Referral'] as $field => $label)<dt>{{ $label }}</dt>
<dd>{{ $enquiry->$field ?: 'Not supplied' }}</dd>@endforeach<dt>Event date</dt>
<dd>{{ $enquiry->event_date->format('d M Y') }}</dd>
<dt>Consent recorded</dt>
<dd>{{ $enquiry->consented_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</dd>
</dl>
@if($enquiry->offering_snapshot)
<h3>Selected offerings at enquiry</h3>
<dl class="admin-details">
@foreach(['service','package'] as $kind)
@if(isset($enquiry->offering_snapshot[$kind]))
<dt>{{ ucfirst($kind) }} snapshot</dt>
<dd>{{ $enquiry->offering_snapshot[$kind]['name'] }}
@if($kind==='package')<br>{{ $enquiry->offering_snapshot[$kind]['displayed_price'] ?? 'Price not displayed' }}@endif
</dd>
@endif
@endforeach
</dl>
<p>The names and displayed price above were captured at submission. Later edits do not rewrite this history.</p>
@endif
<h3>Customer’s message</h3>
<p class="admin-message">{{ $enquiry->message }}</p>
<a class="admin-button secondary" href="{{ $enquiry->booking ? route('admin.calendar.edit', $enquiry->booking) : route('admin.calendar.create', ['date' => $enquiry->event_date->format('Y-m-d'), 'enquiry_id' => $enquiry->id]) }}">{{ $enquiry->booking ? 'Review calendar entry' : 'Plan this date' }}</a>
</section>
<section class="admin-card">
<h2>Manage this enquiry</h2>
<form method="post" action="{{ route('admin.enquiries.update', $enquiry) }}" class="admin-form">@csrf @method('patch')<label for="status">Status</label>
<select name="status" id="status" aria-describedby="status-help">@foreach(App\Models\Enquiry::STATUSES as $status)<option value="{{ $status }}" @selected(old('status', $enquiry->status) === $status)>{{ ucwords(str_replace('_', ' ', $status)) }}</option>@endforeach</select>
<p id="status-help">Confirm or release bookings through the calendar. Changing this status alone cannot confirm a date.</p>
<label for="assigned_to">Assigned administrator</label>
<select id="assigned_to" name="assigned_to">
<option value="">Unassigned</option>@foreach($staff as $person)<option value="{{ $person->id }}" @selected((string)old('assigned_to', $enquiry->assigned_to) === (string)$person->id)>{{ $person->name }}{{ $person->managesBusiness()?'':' (Unavailable · historical assignment)' }}</option>@endforeach</select>
<label for="follow_up_date">Follow-up date</label>
<input id="follow_up_date" name="follow_up_date" type="date" value="{{ old('follow_up_date', $enquiry->follow_up_date?->format('Y-m-d')) }}">
<label for="note">Add internal note (optional)</label>
<textarea id="note" name="note" rows="5" maxlength="5000">{{ old('note') }}</textarea>
<p>Internal notes are never shown to customers.</p>
<button class="admin-button">Save enquiry</button>
</form>
</section>
</div>
<div class="admin-columns mt-8">
<section class="admin-card">
<h2>Internal notes</h2>@forelse($enquiry->notes->sortByDesc('id') as $note)<article class="admin-row">
<p class="admin-message">{{ $note->body }}</p>
<small>{{ $note->author?->name ?? 'Former staff' }} · {{ $note->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</small>
</article>@empty<p>No notes yet.</p>@endforelse</section>
<section class="admin-card">
<h2>Activity timeline</h2>@forelse($activity as $event)<p class="admin-row">{{ str_replace(['.', '_'], ' ', $event->action) }}<br>
<small>{{ $event->actor?->name ?? 'Server console' }} · {{ $event->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</small>@if(isset($event->changes['after']['status']))<br>Status: {{ str_replace('_', ' ', $event->changes['after']['status']) }}@endif</p>@empty<p>No administrative updates yet.</p>@endforelse</section>
</div>
</x-admin.layout>
