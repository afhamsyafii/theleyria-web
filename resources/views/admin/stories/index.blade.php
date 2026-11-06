<x-admin.layout title="Wedding Stories">
<div class="admin-actions">
<a class="admin-button" href="{{ route('admin.stories.create') }}">Add story</a>@can('publish-stories')<a class="admin-button secondary" href="{{ route('admin.stories.categories') }}">Manage story categories</a>@endcan</div>
<form class="admin-filters" method="get">
<div>
<label for="search">Search stories</label>
<input id="search" name="search" value="{{ request('search') }}">
</div>
<div>
<label for="status">Status</label>
<select id="status" name="status">
<option value="">All statuses</option>@foreach(['draft','scheduled','published','archived'] as $state)<option @selected(request('status')===$state)>{{ $state }}</option>@endforeach</select>
</div>
<button class="admin-button">Filter stories</button>
</form>
<div class="admin-table-wrap">
<table>
<thead>
<tr>
<th>Story</th>
<th>Category</th>
<th>Status / date</th>
<th>Order</th>
<th>Actions</th>
</tr>
</thead>
<tbody>@forelse($stories as $story)<tr>
<td>{{ $story->title }} @if($story->featured) · Featured @endif</td>
<td>{{ $story->category?->name ?? 'Uncategorised' }}</td>
<td>{{ ucfirst($story->status) }}<small>{{ $story->published_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</small>
</td>
<td>{{ $story->display_order }}</td>
<td>
<a href="{{ route('admin.stories.edit',$story) }}">Edit story</a>
<br>
<a href="{{ route('admin.stories.preview',$story) }}">Private story preview</a>
</td>
</tr>@empty<tr>
<td colspan="5">No stories yet. Begin with a private draft.</td>
</tr>@endforelse</tbody>
</table>
</div>
<div class="mt-8">{{ $stories->links() }}</div>
</x-admin.layout>