<x-admin.layout title="Studio overview">
<div class="admin-metrics">@foreach($counts as $label => $count)<div class="admin-card">
<p>{{ $label }}</p>
<strong>{{ $count }}</strong>
</div>@endforeach<div class="admin-card">
<p>Portfolio collections</p>
<span>CMS planned in Phase 3B</span>
</div>
<div class="admin-card">
<p>Published wedding stories</p>
<span>CMS planned in Phase 3B</span>
</div>
</div>
@can('manage-business')<div class="admin-actions">
<a class="admin-button" href="{{ route('admin.enquiries') }}">Review enquiries</a>
<a class="admin-button secondary" href="{{ route('admin.calendar.create') }}">Manage a date</a>
</div>
<div class="admin-columns">
<section class="admin-card">
<h2>Upcoming weddings</h2>@forelse($upcoming as $entry)<p class="admin-row">
<a href="{{ route('admin.enquiries.show', $entry->enquiry_id) }}">{{ $entry->date->format('d M Y') }} · {{ $entry->enquiry?->full_name }}</a>
</p>@empty<p>No upcoming confirmed weddings.</p>@endforelse</section>
<section class="admin-card">
<h2>Recent activity</h2>@forelse($activity as $event)<p class="admin-row">{{ str_replace(['.', '_'], ' ', $event->action) }}<br>
<small>{{ $event->actor?->name ?? 'Server console' }} · {{ $event->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</small>
</p>@empty<p>No administrative activity yet.</p>@endforelse</section>
</div>@else<p class="admin-card">You have Editor access. You can upload, describe and select photographs in the Media library. Portfolio and story publishing tools are next. Private enquiries and bookings are restricted to Admin and Super Admin.</p>@endcan</x-admin.layout>
