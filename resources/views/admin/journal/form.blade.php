<x-admin.layout :title="$article->exists ? 'Edit Journal Article' : 'Add Journal Article'">
@php($canEdit=Gate::allows('publish-journal')||$article->status==='draft')
<nav aria-label="Breadcrumb"><a href="{{ route('admin.journal.index') }}">All Journal articles</a> / {{ $article->exists?$article->title:'New draft' }}</nav>
@if(!$canEdit)<p class="admin-notice">Editors prepare drafts. Ask an Admin to unpublish this article before editing.</p>@endif
@if($article->exists)<p class="admin-actions"><a class="admin-button secondary" href="{{ route('admin.journal.preview',$article) }}" target="_blank" rel="noopener">Preview article privately</a></p><p>Article #{{ $article->id }} · Version {{ $article->version }}<br>Canonical URL: {{ $article->publicUrl() }}</p>@endif
<div x-data="journalEditor({blocks:{{ Illuminate\Support\Js::from($blocks) }},media:{{ Illuminate\Support\Js::from($media) }},cover:{{ Illuminate\Support\Js::from($cover) }},social:{{ Illuminate\Support\Js::from($social) }},relations:{{ Illuminate\Support\Js::from($relations) }},choices:{{ Illuminate\Support\Js::from($choices) }} })" @media-selected.window="receive($event.detail)">
<p class="admin-errors" x-show="!supported">Unsupported future block data is preserved. Upgrade the editor before saving.</p>
<form class="admin-card admin-form mt-8" method="post" action="{{ $article->exists?route('admin.journal.update',$article):route('admin.journal.store') }}" @input="dirty=true" @submit="dirty=false">
@csrf
@if($article->exists) @method('put') @endif
<input type="hidden" name="version" value="{{ old('version',$article->version) }}">
<fieldset class="admin-form" @disabled(!$canEdit) :disabled="!supported || {{ $canEdit?'false':'true' }}">
@foreach(['title'=>'Article title','slug'=>'Slug (generated if blank)','subtitle'=>'Subtitle','excerpt'=>'Excerpt','public_author'=>'Public author name','author_bio'=>'Author biography','seo_title'=>'SEO title','seo_description'=>'SEO description','target_reader'=>'Target reader (private)','editorial_summary'=>'Editorial summary (private)','suggested_links'=>'Suggested internal links (private)'] as $field=>$label)
<x-admin.content-field :item="$article" :field="$field" :label="$label" :type="in_array($field,['excerpt','author_bio','seo_description','editorial_summary','suggested_links'])?'textarea':'text'" :required="$field==='title'" />
@endforeach
<x-admin.content-field :item="$article" field="display_order" label="Display order" type="number" min="0" max="100000" required />
<label for="category_id">Journal category</label><select id="category_id" name="category_id"><option value="">Choose a category</option>
@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id',$article->category_id)==$category->id)>{{ $category->name }} {{ $category->active?'':'(inactive)' }}</option>@endforeach
</select>
<label class="portfolio-check"><input type="checkbox" name="featured" value="1" @checked(old('featured',$article->featured))>Featured article</label>
<input type="hidden" name="cover_id" :value="cover||''"><input type="hidden" name="social_image_id" :value="social||''">
<div class="admin-columns">
@foreach(['cover'=>'cover','social'=>'social image'] as $key=>$label)
<div><button class="admin-button secondary" type="button" @click="pick('{{ $key }}')">Choose article {{ $label }}</button><template x-if="{{ $key }}"><div><img class="portfolio-selected" :src="media[{{ $key }}]?.thumbnail" :alt="media[{{ $key }}]?.alt_text||'Selected photo'"><button type="button" @click="{{ $key }}=null;dirty=true">Remove {{ $label }}</button></div></template></div>
@endforeach
</div>
<x-admin.editorial-blocks :journal="true" />
<h2 class="mt-8">Related content</h2><label for="related-content">Published services, packages, portfolios, stories and articles</label><select id="related-content" multiple size="6" x-model="relationValues">
@foreach($choices as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
</select><p>Select up to 20. Hold Ctrl/Command to select multiple. Withdrawn or deleted targets disappear publicly; you may retain or remove existing unavailable selections.</p><input type="hidden" name="relations" :value="serializeRelations()">
<h2 class="mt-8">Review &amp; publication</h2>
<label for="status">Article publication status</label><select id="status" name="status">
@foreach(Gate::allows('publish-journal')?['draft','scheduled','published','archived']:['draft'] as $status)<option @selected(old('status',$article->status)===$status)>{{ $status }}</option>@endforeach
</select>
<x-admin.content-field :item="$article" field="published_at" label="Publish at (MYT)" type="datetime-local" />
@can('publish-journal')
<label for="review_status">Content review status (private)</label><select id="review_status" name="review_status">
@foreach(['not_reviewed'=>'Not reviewed','in_review'=>'In review','approved'=>'Approved'] as $value=>$label)<option value="{{ $value }}" @selected(old('review_status',$article->review_status)===$value)>{{ $label }}</option>@endforeach
</select>
<label class="portfolio-check"><input type="checkbox" name="author_approved" value="1" @checked(old('author_approved',$article->author_approved))>Approve the public author name and biography</label>
<label class="portfolio-check"><input type="checkbox" name="content_approved" value="1" @checked(old('content_approved',$article->content_approved))>I confirm client permission and approve all public copy, imagery, attribution and links.</label>
@else
<input type="hidden" name="review_status" value="not_reviewed"><p>Editing a draft clears content and author approval. An Admin must review before publication.</p>
@endcan
<p>Reading time is calculated at 200 words per minute. Staff identities and editorial guidance remain private. Canonical URL follows the current slug.</p>
<button class="admin-button" type="submit">Save article</button>
</fieldset></form>
<x-admin.media-picker id="journal-media-picker" :approved-only="true" />
</div>
@if($article->exists)
<details class="admin-card mt-8"><summary>Article audit history</summary>
@foreach($history as $event)<p class="admin-row">{{ str_replace(['.','_'],' ',$event->action) }} · {{ $event->actor?->name??'Former staff / server' }} · {{ $event->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</p>@endforeach
</details>
@can('publish-journal')<form class="mt-8" method="post" action="{{ route('admin.journal.destroy',$article) }}" onsubmit="return confirm('Delete this article? Its photographs remain in the Media library.')">@csrf @method('delete')<input type="hidden" name="version" value="{{ $article->version }}"><button class="admin-button secondary">Delete article</button></form>@endcan
@endif
</x-admin.layout>
