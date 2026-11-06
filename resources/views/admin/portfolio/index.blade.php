<x-admin.layout title="Portfolio collections">
<div class="admin-actions">
<a class="admin-button" href="{{ route('admin.portfolio.create') }}">Add collection</a>@can('publish-portfolio')<a class="admin-button secondary" href="{{ route('admin.portfolio.categories') }}">Manage categories</a>@endcan</div>
<form class="admin-filters" method="get">
<div>
<label for="search">Search collections</label>
<input id="search" name="search" value="{{ request('search') }}">
</div>
<div>
<label for="status">Publication status</label>
<select id="status" name="status">
<option value="">All statuses</option>@foreach(['draft','published','archived'] as $status)<option @selected(request('status')===$status)>{{ $status }}</option>@endforeach</select>
</div>
<button class="admin-button">Filter collections</button>
</form>
<div class="admin-table-wrap">
<table>
<thead>
<tr>
<th>Collection</th>
<th>Category</th>
<th>Status / publication</th>
<th>Order</th>
<th>Actions</th>
</tr>
</thead>
<tbody>@forelse($collections as $collection)<tr>
<td>{{ $collection->title }} @if($collection->featured) · Featured @endif</td>
<td>{{ $collection->category?->name ?? 'Uncategorised' }}</td>
<td>{{ ucfirst($collection->status) }}<small>{{ $collection->published_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</small>
</td>
<td>{{ $collection->display_order }}</td>
<td>
<a href="{{ route('admin.portfolio.edit',$collection) }}">Edit collection</a>
<br>
<a href="{{ route('admin.portfolio.preview',$collection) }}">Private preview</a>
</td>
</tr>@empty<tr>
<td colspan="5">No collections yet. Prepare a draft to begin.</td>
</tr>@endforelse</tbody>
</table>
</div>
<div class="mt-8">{{ $collections->links() }}</div>
</x-admin.layout>
