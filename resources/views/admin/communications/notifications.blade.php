<x-admin.layout title="Staff notifications">
<div class="communication-admin">
@include('admin.communications.nav')
<p>Private activity references for your account. Dates and reminder schedules use Malaysia time. In-app notifications never contact customers.</p>
<form class="admin-filters" method="get"><label>Event type<select name="kind"><option value="">All events</option>@foreach(App\Services\Communications\StaffNotifications::KINDS as $kind)<option value="{{ $kind }}" @selected(request('kind')===$kind)>{{ ucwords(str_replace('_',' ',$kind)) }}</option>@endforeach</select></label><label>Read state<select name="state"><option value="">All notifications</option><option value="unread" @selected(request('state')==='unread')>Unread</option><option value="read" @selected(request('state')==='read')>Read</option></select></label><button class="admin-button">Filter notifications</button></form>
<form method="post" class="mt-8" action="{{ route('admin.communications.notifications.all') }}">@csrf @method('patch')<button class="admin-button secondary">Mark all as read</button></form>
@forelse($notifications as $notification)
<article class="admin-card mt-8"><h2>{{ ucwords(str_replace('_',' ',$notification->data['kind'])) }}</h2><p>{{ $notification->read_at?'Read':'Unread' }} · {{ $notification->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</p>
@if($notification->data['enquiry_id'] && App\Models\Enquiry::whereKey($notification->data['enquiry_id'])->exists())<a href="{{ route('admin.enquiries.show',$notification->data['enquiry_id']) }}">Open {{ App\Services\Communications\MessageContext::reference($notification->data['enquiry_id']) }}</a>@else<p>The related record is no longer available.</p>@endif
<form method="post" class="mt-4" action="{{ route('admin.communications.notification',$notification->id) }}">@csrf @method('patch')<input type="hidden" name="state" value="{{ $notification->read_at?'unread':'read' }}"><button class="admin-button secondary">Mark {{ $notification->read_at?'unread':'read' }}</button></form></article>
@empty<p class="mt-8">No matching notifications.</p>@endforelse
{{ $notifications->links() }}
<section class="admin-card mt-8"><h2>Your notification preferences</h2><p>In-app defaults on; email defaults off. Staff email preferences apply to assigned follow-up reminders and also require Super Admin routing approval.</p>
<form class="admin-form" method="post" action="{{ route('admin.communications.preferences') }}">@csrf @method('put')<input type="hidden" name="version" value="{{ $preference->version }}">
@foreach(App\Services\Communications\StaffNotifications::KINDS as $kind)
<fieldset><legend>{{ ucwords(str_replace('_',' ',$kind)) }}</legend>
@foreach(in_array($kind,['followup_upcoming','followup_overdue'])?['in_app','email']:['in_app'] as $channel)
<input type="hidden" name="preferences[{{ $kind }}][{{ $channel }}]" value="0"><label><input type="checkbox" name="preferences[{{ $kind }}][{{ $channel }}]" value="1" @checked($preference->data[$kind][$channel]??($channel==='in_app'))> {{ $channel==='email'?'Staff email':'In app' }} · {{ str_replace('_',' ',$kind) }}</label>
@endforeach
</fieldset>
@endforeach
<button class="admin-button">Save notification preferences</button></form></section>
</div>
</x-admin.layout>
