<x-admin.layout title="Media library">
<p>Private photographs for future portfolio collections and wedding stories. Masters and previews are visible only to authorised staff.</p>
<div class="admin-actions">
<button type="button" class="admin-button secondary" onclick="document.getElementById('media-picker').showModal()">Choose reusable images</button>
<x-admin.media-picker />
</div>
<section class="admin-card" x-data="mediaUpload">
<h2>Upload photographs</h2>
<form method="post" enctype="multipart/form-data" action="{{ route('admin.media.upload') }}" @submit.prevent="upload($el)">@csrf
<div class="media-drop" @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dragging = false; choose($event.dataTransfer.files)" :class="{'is-dragging': dragging}">
<label for="images">Drop photographs here or choose files</label>
<input x-ref="files" id="images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple @change="choose($event.target.files)">
</div>
<p class="mt-3 text-sm">Up to 8 JPEG, PNG or WebP images · 20 MB each · 24 megapixels. Original masters stay private. GIF, SVG and animated WebP are not supported.</p>
<ul class="upload-previews">
<template x-for="(file, index) in files" :key="index">
<li>
<img :src="file.url" alt="Local upload preview">
<span x-text="file.name">
</span>
</li>
</template>
</ul>
<progress x-show="busy" :value="progress" max="100" aria-label="Upload progress" class="w-full mt-4">
</progress>
<p role="status" x-text="message" class="mt-4">
</p>
<button type="submit" class="admin-button mt-4" :disabled="busy || !files.length" x-text="busy ? (progress === 100 ? 'Processing photographs…' : 'Uploading…') : 'Upload privately'">Upload privately</button>
</form>
</section>
<form method="get" class="admin-filters">
<div>
<label for="search">Search photographs</label>
<input id="search" name="search" value="{{ request('search') }}" maxlength="200">
</div>
<div>
<label for="type">File type</label>
<select id="type" name="type">
<option value="">All types</option>@foreach(['image/jpeg' => 'JPEG', 'image/png' => 'PNG', 'image/webp' => 'WebP'] as $value => $label)<option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>@endforeach</select>
</div>
<div>
<label for="filter">Metadata / usage</label>
<select id="filter" name="filter">
<option value="">All images</option>@foreach(['approved' => 'Client approved', 'needs-alt' => 'Needs alt text', 'unused' => 'Unreferenced'] as $value => $label)<option value="{{ $value }}" @selected(request('filter') === $value)>{{ $label }}</option>@endforeach</select>
</div>
<div>
<label for="view">View</label>
<select id="view" name="view">
<option value="grid" @selected(request('view') !== 'list')>Grid</option>
<option value="list" @selected(request('view') === 'list')>List</option>
</select>
</div>
<button class="admin-button">Filter images</button>
<a href="{{ route('admin.media.index') }}">Reset</a>
</form>
<form method="post" action="{{ route('admin.media.destroy') }}" x-data="{ selected: [] }" @submit="if (!selected.length || !confirm('Permanently erase the selected masters and derivatives? Referenced images cannot be deleted.')) $event.preventDefault()">@csrf @method('delete')
@can('delete-media')<div class="admin-actions">
<button class="admin-button secondary" :disabled="!selected.length">Delete selected images</button>
<span x-text="selected.length + ' selected'">
</span>
</div>@endcan
<div class="media-library {{ request('view') === 'list' ? 'media-list' : '' }}">@forelse($media as $image)<article class="admin-card media-card">
<a href="{{ route('admin.media.show', $image) }}">
<img src="{{ $image->variantUrl() }}" alt="{{ $image->alt_text ?: 'Metadata preview for '.$image->title }}" loading="lazy" width="{{ $image->variants['thumb']['width'] }}" height="{{ $image->variants['thumb']['height'] }}">
<h2>{{ $image->title }}</h2>
</a>
<p>{{ $image->width }} × {{ $image->height }} · {{ number_format($image->byte_size / 1048576, 2) }} MB</p>
<p>{{ $image->alt_text ? 'Alt text ready' : 'Needs alt text' }} · {{ $image->client_approved ? 'Client approved' : 'Approval not recorded' }}<br>{{ $image->references_count }} reference(s)</p>@can('delete-media')<label>
<input type="checkbox" name="ids[]" value="{{ $image->id }}" x-model="selected"> Select {{ $image->title }}</label>@endcan</article>@empty<p class="admin-card">No images match. Upload a photograph to start your library.</p>@endforelse</div>
</form>
<div class="mt-8">{{ $media->links() }}</div>
</x-admin.layout>
