<x-admin.layout title="Prepare customer message">
<div class="communication-admin">
@include('admin.communications.nav')
<section class="admin-card"><h2>{{ App\Services\Communications\MessageContext::reference($enquiry->id) }}</h2><p>{{ $enquiry->full_name }} · {{ $enquiry->email }}</p>
<p>Choose an approved transactional template. Booking confirmation requires an actual confirmed calendar booking. A message never changes the calendar or creates a quotation.</p>
<form class="admin-form" method="post" action="{{ route('admin.communications.preview',$enquiry) }}">@csrf
<input type="hidden" name="nonce" value="{{ old('nonce',(string)Illuminate\Support\Str::uuid()) }}">
<label for="template">Approved customer template</label><select id="template" name="template" required><option value="">Choose a template</option>@foreach($templates as $template)<option value="{{ $template->key }}">{{ $template->name }}</option>@endforeach</select>
<button class="admin-button">Create message preview</button></form>
@if($templates->isEmpty())<p>No approved customer templates are active.</p>@endif
</section>
</div>
</x-admin.layout>
