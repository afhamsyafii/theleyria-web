<x-admin.layout :title="$entry->exists ? 'Edit date' : 'Manage a date'">
<a href="{{ route('admin.calendar') }}">← Calendar</a>
<section class="admin-card mt-8">
<form class="admin-form" method="post" action="{{ $entry->exists ? route('admin.calendar.update', $entry) : route('admin.calendar.store') }}">@csrf @if($entry->exists) @method('put') @endif<label for="date">Wedding / event date</label>
<input id="date" name="date" type="date" value="{{ old('date', $entry->date->format('Y-m-d')) }}" required>
<label for="status">Date status</label>
<select id="status" name="status">@foreach(App\Models\CalendarEntry::STATUSES as $status)<option value="{{ $status }}" @selected(old('status', $entry->status) === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
<label for="enquiry_id">Linked enquiry reference (required to confirm)</label>
<input id="enquiry_id" name="enquiry_id" type="number" min="1" value="{{ old('enquiry_id', $entry->enquiry_id ?? request('enquiry_id')) }}" aria-describedby="booking-help">
<p id="booking-help">Find the reference in Wedding enquiries. The event date must match. One entry per date and per linked enquiry. Confirmation counts toward annual capacity and updates the enquiry status.</p>
<label for="notes">Internal booking notes</label>
<textarea id="notes" name="notes" rows="5" maxlength="5000">{{ old('notes', $entry->notes) }}</textarea>
<p>Saving “Confirmed” manually approves this booking. Releasing a confirmed booking changes its enquiry to Contacted. No payment is taken. {{ app(App\Services\Communications\CommunicationSettings::class)->values()['enabled'] ? 'Emails follow explicitly approved communication rules. Review Communications for the actual delivery state.' : 'No customer email is sent.' }}</p>
<button class="admin-button">Save date status</button>
</form>
</section>
</x-admin.layout>
