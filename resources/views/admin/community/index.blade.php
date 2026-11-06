<x-admin.layout :title="$kind==='faqs'?'FAQs':'Testimonials'">
<div class="admin-actions"><a class="admin-button" href="{{ route('admin.'.$kind.'.create') }}">Add {{ $kind==='faqs'?'FAQ':'testimonial' }}</a>
@if($kind==='faqs')
@can('publish-community')<a href="{{ route('admin.faq-categories.index') }}">Manage FAQ categories</a>
@endcan
@endif
</div>
<form method="get" class="admin-filters">
<label>Search content<input name="search" value="{{ request('search') }}" maxlength="200"></label>
<label>Status<select name="status"><option value="">All statuses</option>
@foreach(App\Services\CommunityPublishing::STATUSES as $status)<option value="{{ $status }}" @selected(request('status')===$status)>{{ ucfirst($status) }}</option>
@endforeach
</select></label>
@if($kind==='faqs')<label>Category<select name="category"><option value="">All categories</option>
@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category')==$category->id)>{{ $category->name }}</option>
@endforeach
</select></label>
@endif
<label>Sort<select name="sort">
@foreach(['order'=>'Display order','newest'=>'Newest first','title'=>'Title / question'] as $value=>$label)<option value="{{ $value }}" @selected(request('sort','order')===$value)>{{ $label }}</option>
@endforeach
</select></label><button class="admin-button">Filter content</button>
</form>
<div x-data="contentOrder({{ Illuminate\Support\Js::from($records) }})">
<form method="post" action="{{ route('admin.'.$kind.'.order') }}" @submit="dirty=false">
@csrf
<input name="records" type="hidden" :value="serialize()"><input name="start" type="hidden" value="{{ ($items->currentPage()-1)*20 }}">
<div class="admin-table-wrap"><table><thead><tr><th>Content</th><th>Status</th><th>Order</th><th>Actions</th>
@can('publish-community')
@if($canReorder)<th>Reorder</th>
@endif
@endcan
</tr></thead><tbody>
<template x-for="(record,index) in records" :key="record.id"><tr @dragover.prevent @drop.prevent="drop(index,$event)">
<td><span x-text="record.title"></span><small x-text="record.category"></small></td><td><span class="content-status" x-text="record.status"></span></td><td x-text="record.order"></td><td><a :href="record.edit">Edit content</a><br><a :href="record.preview">Private preview</a></td>
@can('publish-community')
@if($canReorder)<td><div class="admin-actions"><button type="button" class="story-drag-handle" draggable="true" @dragstart="start(index,$event)">Drag content</button><button type="button" @click="move(index,index-1)" :disabled="index===0" :aria-label="'Move '+record.title+' up'">Up</button><button type="button" @click="move(index,index+1)" :disabled="index===records.length-1" :aria-label="'Move '+record.title+' down'">Down</button></div></td>
@endif
@endcan
</tr></template>
@if($items->isEmpty())<tr><td colspan="5">No content matches this view. Start with a reviewed draft.</td></tr>
@endif
</tbody></table></div>
@can('publish-community')
@if($canReorder && $items->isNotEmpty())<p class="mt-6">Order this page with drag handles or Up/Down, then save. Featured public content appears first. Edit Display order for a specific global position.</p><button class="admin-button mt-6" :disabled="!dirty">Save display order</button>
@else<p class="mt-6">Use the unfiltered Display order view to reorder records.</p>
@endif
@endcan
</form>
</div>
<div class="mt-8">{{ $items->links() }}</div>
</x-admin.layout>
