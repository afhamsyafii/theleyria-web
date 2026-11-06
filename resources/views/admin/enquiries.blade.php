<x-admin.layout title="Wedding enquiries">
<form class="admin-filters" method="get">
<div>
<label for="search">Search name, email or venue</label>
<input id="search" name="search" value="{{ request('search') }}" maxlength="200">
</div>
<div>
<label for="status">Status</label>
<select id="status" name="status">
<option value="">All statuses</option>@foreach(App\Models\Enquiry::STATUSES as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucwords(str_replace('_', ' ', $status)) }}</option>@endforeach</select>
</div>
<button class="admin-button">Filter enquiries</button>
<a href="{{ route('admin.enquiries') }}">Reset</a>
</form>
<div class="admin-actions">
<a class="admin-button secondary" href="{{ route('admin.enquiries.export', request()->only('search', 'status')) }}">Export filtered CSV</a>
<p>Contains personal data. Store exports securely.</p>
</div>
<div class="admin-table-wrap">
<table>
<caption class="sr-only">Wedding enquiries</caption>
<thead>
<tr>
<th>Reference / name</th>
<th>Event date / venue</th>
<th>Status</th>
<th>Assigned to</th>
<th>Follow-up</th>
</tr>
</thead>
<tbody>@forelse($enquiries as $enquiry)<tr>
<td>
<a href="{{ route('admin.enquiries.show', $enquiry) }}">#{{ $enquiry->id }} · {{ $enquiry->full_name }}</a>
<small>{{ $enquiry->email }}</small>
</td>
<td>{{ $enquiry->event_date->format('d M Y') }}<small>{{ $enquiry->venue }}</small>
</td>
<td>{{ ucwords(str_replace('_', ' ', $enquiry->status)) }}</td>
<td>{{ $enquiry->assignee?->name ?? 'Unassigned' }}</td>
<td>{{ $enquiry->follow_up_date?->format('d M Y') ?? 'Not scheduled' }}</td>
</tr>@empty<tr>
<td colspan="5">No enquiries match these filters.</td>
</tr>@endforelse</tbody>
</table>
</div>
<div class="mt-8">{{ $enquiries->links() }}</div>
</x-admin.layout>
