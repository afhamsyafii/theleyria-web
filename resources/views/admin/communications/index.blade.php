<x-admin.layout title="Communications">
<div class="communication-admin">
@include('admin.communications.nav')
<p>Private transactional delivery history. Accepted means the transport accepted a message; inbox delivery is not verified.</p>
@if($readiness)<p class="admin-notice">Outbound delivery is blocked by environment or transport configuration. Previews remain available.</p>@endif
<div class="admin-metrics my-8">
@foreach(['pending','queued','attempting','accepted','failed','cancelled'] as $state)
<a class="admin-card" href="{{ route('admin.communications.index',['status'=>$state]) }}">{{ ucfirst($state) }} <strong>{{ $counts[$state] ?? 0 }}</strong></a>
@endforeach
</div>
<form class="admin-filters" method="get">
<label>Search reference or masked recipient<input name="search" value="{{ request('search') }}" maxlength="100"></label>
<label>Delivery state<select name="status"><option value="">All states</option>@foreach(['pending','queued','attempting','accepted','failed','cancelled'] as $state)<option @selected(request('status')===$state)>{{ $state }}</option>@endforeach</select></label>
<label>Message type<select name="kind"><option value="">All types</option>@foreach(config('communication-templates') as $key=>$spec)<option value="{{ $key }}" @selected(request('kind')===$key)>{{ $spec['label'] }}</option>@endforeach</select></label>
<button class="admin-button">Filter deliveries</button>
</form>
<div class="admin-table-wrap mt-8"><table><caption class="sr-only">Private communication deliveries</caption><thead><tr><th>Reference / type</th><th>Recipient</th><th>State</th><th>Attempts</th><th>Created (MYT)</th><th>Action</th></tr></thead><tbody>
@forelse($deliveries as $delivery)
<tr><td>{{ $delivery->enquiry_id ? App\Services\Communications\MessageContext::reference($delivery->enquiry_id) : 'Synthetic test' }}<br>{{ config('communication-templates.'.$delivery->kind.'.label') }}</td><td>{{ $delivery->recipient_mask }}</td><td>{{ $delivery->simulation ? 'Simulated · ' : '' }}{{ $delivery->status === 'accepted' ? 'Accepted by transport' : ucfirst($delivery->status) }}</td><td>{{ $delivery->attempts }}</td><td>{{ $delivery->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }}</td><td><a href="{{ route('admin.communications.show',$delivery) }}">Review #{{ $delivery->id }}</a></td></tr>
@empty<tr><td colspan="6">No matching delivery records.</td></tr>@endforelse
</tbody></table></div>
{{ $deliveries->links() }}
</div>
</x-admin.layout>
