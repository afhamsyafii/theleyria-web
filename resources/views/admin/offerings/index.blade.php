<x-admin.layout :title="$kind==='service'?'Services':'Wedding Packages'">
<div class="admin-actions">
<a class="admin-button" href="{{ route('admin.offerings.create',$kind) }}">Add {{ $kind }}</a>
@can('publish-offerings')<a href="{{ route('admin.offering-categories.index',$kind) }}">Manage categories</a>
@endcan
</div>
<form class="admin-filters" method="get">
<label>Search {{ $kind }}s<input name="search" value="{{ request('search') }}" maxlength="200"></label>
<label>Status<select name="status"><option value="">All statuses</option>
@foreach(['draft','scheduled','published','archived'] as $status)<option @selected(request('status')===$status)>{{ $status }}</option>
@endforeach</select></label>
<button class="admin-button">Filter content</button>
</form>
<div class="admin-table-wrap"><table>
<thead><tr><th>Name</th><th>Category</th><th>Status / MYT</th><th>Order</th><th>Actions</th></tr></thead>
<tbody>
@forelse($offerings as $item)<tr><td>{{ $item->name }}</td><td>{{ $item->category?->name ?? 'Uncategorised' }}</td><td>{{ ucfirst($item->status) }}<small>{{ $item->published_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }}</small></td><td>{{ $item->display_order }}</td><td><a href="{{ route('admin.offerings.edit',[$kind,$item]) }}">Edit {{ $kind }}</a><br><a href="{{ route('admin.offerings.preview',[$kind,$item]) }}">Private preview</a></td></tr>
@empty<tr><td colspan="5">No {{ $kind }}s yet. Begin with an approved draft.</td></tr>
@endforelse
</tbody></table></div>
<div class="mt-8">{{ $offerings->links() }}</div>
</x-admin.layout>
