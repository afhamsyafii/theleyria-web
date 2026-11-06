<x-admin.layout :title="$media->title">
<nav aria-label="Breadcrumb">
<a href="{{ route('admin.media.index') }}">Media library</a> / Image #{{ $media->id }}</nav>
<div class="admin-columns mt-8">
<section class="admin-card">
<a href="{{ $media->variantUrl('full') }}" target="_blank" rel="noopener">Open full preview (web derivative)</a>
<img class="media-detail-preview mt-4" src="{{ $media->variantUrl('large') }}" srcset="{{ $media->variantSrcset() }}" sizes="(max-width: 767px) 100vw, 50vw" alt="{{ $media->alt_text ?: 'Metadata preview' }}">
<dl class="admin-details mt-6">
<dt>Original filename</dt>
<dd>{{ $media->original_name }}</dd>
<dt>Dimensions</dt>
<dd>{{ $media->width }} × {{ $media->height }} (orientation corrected)</dd>
<dt>Master size / type</dt>
<dd>{{ number_format($media->byte_size / 1048576, 2) }} MB · {{ $media->mime_type }}</dd>
<dt>Uploaded by</dt>
<dd>{{ $media->uploader?->name ?? 'Former staff' }}</dd>
<dt>Uploaded</dt>
<dd>{{ $media->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</dd>
</dl>
<p class="mt-6">The original master is preserved privately. Web previews are re-encoded as WebP without source EXIF metadata; no master download route is exposed.</p>
<h2 class="mt-8">Content references</h2>@forelse($media->references as $reference)<p>{{ ucfirst($reference->owner_type) }} #{{ $reference->owner_id }} · {{ $reference->slot }}</p>@empty<p>No content references. Future CMS modules will register references here.</p>@endforelse</section>
<section class="admin-card">
<h2>Image metadata</h2>
@cannot('edit-media-metadata',$media)<p class="admin-notice">This image is attached to an Admin-approved published or scheduled collection, story, service, package or testimonial. Ask an Admin to change its metadata or withdraw its published owners first.</p>@endcannot
<form method="post" action="{{ route('admin.media.update', $media) }}" class="admin-form" x-data="unsavedMediaForm" @input="dirty = true" @submit="dirty = false">@csrf @method('patch')<fieldset class="admin-form" @disabled(!Gate::allows('edit-media-metadata',$media))>
<label for="title">Image title</label>
<input id="title" name="title" value="{{ old('title', $media->title) }}" maxlength="255" required>
<label for="alt_text">Alternative text</label>
<textarea id="alt_text" name="alt_text" maxlength="500" rows="3" required aria-describedby="alt-help">{{ old('alt_text', $media->alt_text) }}</textarea>
<p id="alt-help">Describe what can be seen without guessing identities or private details.</p>
<label for="caption">Caption (optional)</label>
<textarea id="caption" name="caption" maxlength="2000" rows="4">{{ old('caption', $media->caption) }}</textarea>
<label for="client_approved">Client publication approval</label>
<select id="client_approved" name="client_approved">
<option value="0" @selected(!old('client_approved', $media->client_approved))>Not recorded</option>
<option value="1" @selected(old('client_approved', $media->client_approved))>Approval recorded by staff</option>
</select>
<p>Only record approval after verifying client permission. This does not publish the photograph.</p>
<button class="admin-button">Save image metadata</button>
</fieldset>
</form>@can('delete-media')<form class="mt-8" method="post" action="{{ route('admin.media.destroy') }}" onsubmit="return confirm('Permanently erase this master and all derivatives? Referenced media cannot be deleted.')">@csrf @method('delete')<input type="hidden" name="ids[]" value="{{ $media->id }}">
<button class="admin-button secondary">Delete this image</button>
</form>@endcan</section>
</div>
</x-admin.layout>
