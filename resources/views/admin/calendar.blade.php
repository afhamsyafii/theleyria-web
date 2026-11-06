<x-admin.layout title="Availability calendar">
<form method="get" class="admin-filters">
<div>
<label for="month">View month</label>
<input type="month" name="month" id="month" value="{{ $month->format('Y-m') }}">
</div>
<button class="admin-button">View calendar</button>
<a href="{{ route('admin.calendar', ['month' => $month->subMonth()->format('Y-m')]) }}">Previous month</a>
<a href="{{ route('admin.calendar', ['month' => $month->addMonth()->format('Y-m')]) }}">Next month</a>
</form>
<div class="admin-actions">
<a class="admin-button" href="{{ route('admin.calendar.create') }}">Manage a date</a>
<p>{{ $month->year }}: {{ $confirmed }} / {{ $capacity }} confirmed weddings</p>
</div>
<p class="mb-6">Unmarked dates have not been reviewed. Available and tentative dates do not guarantee a booking.</p>
<div class="admin-calendar" aria-label="{{ $month->format('F Y') }}">@for($day = $month->startOfMonth(); $day->month === $month->month; $day = $day->addDay()) @php($entry = $entries->get($day->format('Y-m-d')))<a class="calendar-day {{ $entry ? 'state-'.$entry->status : '' }}" href="{{ $entry ? route('admin.calendar.edit', $entry) : route('admin.calendar.create', ['date' => $day->format('Y-m-d')]) }}">
<time datetime="{{ $day->format('Y-m-d') }}">{{ $day->format('D d M') }}</time>
<strong>{{ $entry ? ucfirst($entry->status) : 'Not reviewed' }}</strong>@if($entry?->enquiry)<small>#{{ $entry->enquiry_id }} · {{ $entry->enquiry->full_name }}</small>@endif</a>@endfor</div>@can('manage-capacity')<section class="admin-card mt-8">
<h2>Annual wedding capacity</h2>
<p>Applies to confirmed weddings in each calendar year. Existing confirmed weddings cannot exceed a reduced limit.</p>
<form method="post" action="{{ route('admin.capacity') }}" class="admin-filters">@csrf @method('patch')<div>
<label for="annual_capacity">Weddings per year</label>
<input id="annual_capacity" name="annual_capacity" type="number" min="1" max="1000" value="{{ old('annual_capacity', $capacity) }}" required>
</div>
<button class="admin-button">Save capacity</button>
</form>
</section>@endcan</x-admin.layout>
