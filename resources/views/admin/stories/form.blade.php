<x-admin.layout :title="$story->exists ? 'Edit Wedding Story' : 'Add Wedding Story'">
@php
$canEdit=Gate::allows('publish-stories')||$story->status==='draft';
$schedule=$story->published_at?->timezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i');
if(session()->hasOldInput('published_at')){try{$schedule=old('published_at')?Carbon\Carbon::parse(old('published_at'),'UTC')->timezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i'):'';}catch(Throwable){$schedule='';}}
@endphp
<nav aria-label="Breadcrumb">
<a href="{{ route('admin.stories.index') }}">Wedding Stories</a> / {{ $story->exists ? $story->title : 'New draft' }}</nav>
@if(!$canEdit)<p class="admin-notice">Editors prepare drafts. Ask an Admin to unpublish this story before editing.</p>@endif
@if($story->exists)<div class="admin-actions">
<a class="admin-button secondary" href="{{ route('admin.stories.preview',$story) }}" target="_blank" rel="noopener">Preview story privately</a>
</div>@endif
<div x-data="storyEditor({ blocks: {{ Illuminate\Support\Js::from($blocks) }}, media: {{ Illuminate\Support\Js::from($media) }}, cover: {{ Illuminate\Support\Js::from($cover) }}, social: {{ Illuminate\Support\Js::from($social) }} })" @media-selected.window="receive($event.detail)">
<p class="admin-errors" x-show="!supported">This saved story has a newer or unsupported block version. Its content is preserved; upgrade the editor before changing it.</p>
<form class="admin-card admin-form mt-8" method="post" action="{{ $story->exists ? route('admin.stories.update',$story) : route('admin.stories.store') }}" @input="dirty=true" @submit="dirty=false">@csrf @if($story->exists) @method('put') @endif<input type="hidden" name="version" value="{{ old('version',$story->version) }}">
<fieldset class="admin-form" @disabled(!$canEdit) :disabled="!supported || {{ $canEdit ? 'false':'true' }}">
@foreach(['title'=>'Story title','slug'=>'Story slug (generated if blank)','subtitle'=>'Subtitle','excerpt'=>'Short excerpt','introduction'=>'Introduction','couple_names'=>'Couple display names (private by default)','venue'=>'Wedding venue (private by default)','location'=>'Wedding location (private by default)','event_date'=>'Wedding date (private by default)','author_display'=>'Public author name (defaults to TheLeyria)','seo_title'=>'SEO title','seo_description'=>'SEO description','video_url'=>'Optional story film URL','display_order'=>'Display order'] as $field=>$label)<label for="{{ $field }}">{{ $label }}</label>@if(in_array($field,['excerpt','introduction','seo_description']))<textarea id="{{ $field }}" name="{{ $field }}" rows="{{ $field==='introduction'?5:3 }}">{{ old($field,$story->$field) }}</textarea>@else<input id="{{ $field }}" name="{{ $field }}" value="{{ old($field,$field==='event_date'?$story->event_date?->format('Y-m-d'):$story->$field) }}" type="{{ $field==='event_date'?'date':($field==='display_order'?'number':'text') }}" @required(in_array($field,['title','display_order']))>@endif @endforeach
<label for="category_id">Story category</label>
<select id="category_id" name="category_id">
<option value="">Choose a category</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id',$story->category_id)==$category->id)>{{ $category->name }} {{ $category->active?'':'(inactive)' }}</option>@endforeach</select>
<label for="portfolio_collection_id">Related published portfolio</label>
<select id="portfolio_collection_id" name="portfolio_collection_id">
<option value="">No related portfolio</option>@if($story->portfolio_collection_id&&!$portfolios->contains('id',$story->portfolio_collection_id))<option value="{{ $story->portfolio_collection_id }}" selected>Existing association (not currently public)</option>@endif @foreach($portfolios as $portfolio)<option value="{{ $portfolio->id }}" @selected(old('portfolio_collection_id',$story->portfolio_collection_id)==$portfolio->id)>{{ $portfolio->title }}</option>@endforeach</select>
<div class="admin-actions">@foreach(['show_couple'=>'Show couple names','show_venue'=>'Show venue','show_location'=>'Show location','show_date'=>'Show wedding date','featured'=>'Featured story'] as $field=>$label)<label class="portfolio-check">
<input type="checkbox" name="{{ $field }}" value="1" @checked(old($field,$story->$field))>{{ $label }}</label>@endforeach</div>
<p>These switches control structured details. Review all public titles, excerpts, captions and blocks for personal information before approval.</p>
<input type="hidden" name="cover_id" :value="cover || ''">
<input type="hidden" name="social_image_id" :value="social || ''">
<div class="admin-columns">
<div>
<button class="admin-button secondary" type="button" @click="pick('cover')">Choose story cover</button>
<template x-if="cover">
<div>
<img class="portfolio-selected" :src="media[cover]?.thumbnail" :alt="media[cover]?.alt_text || 'Cover preview'">
<button type="button" @click="cover=null;dirty=true">Remove cover</button>
</div>
</template>
</div>
<div>
<button class="admin-button secondary" type="button" @click="pick('social')">Choose story social image</button>
<template x-if="social">
<div>
<img class="portfolio-selected" :src="media[social]?.thumbnail" :alt="media[social]?.alt_text || 'Social preview'">
<button type="button" @click="social=null;dirty=true">Remove social image</button>
</div>
</template>
</div>
</div>
<x-admin.editorial-blocks />
<label for="status">Story publication status</label>
<select id="status" name="status">@foreach(Gate::allows('publish-stories')?['draft','scheduled','published','archived']:['draft'] as $status)<option @selected(old('status',$story->status)===$status)>{{ $status }}</option>@endforeach</select>
<label for="published_at">Publish at (MYT)</label>
<input type="datetime-local" id="published_at" name="published_at" value="{{ $schedule }}">
@can('publish-stories')<label class="portfolio-check">
<input type="checkbox" name="content_approved" value="1" @checked(old('content_approved',$story->content_approved))>I confirm client permission and approve this story's public copy, privacy choices and photographs.</label>@else<p>Admin approval is required before publication. Editing a draft resets its content approval.</p>@endcan
<button class="admin-button" type="submit">Save story</button>
</fieldset>
</form>
<x-admin.media-picker id="story-media-picker" :approved-only="true" />
</div>
@if($story->exists)<details class="admin-card mt-8">
<summary>Story audit history</summary>@foreach($history as $event)<p class="admin-row">{{ str_replace(['.','_'],' ',$event->action) }} · {{ $event->actor?->name ?? 'Former staff / server' }}<br>
<small>{{ $event->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</small>@if(isset($event->changes['after']))<br>{{ $event->changes['before']??'New' }} → {{ $event->changes['after'] }}@endif</p>@endforeach</details>@can('publish-stories')<form method="post" class="mt-8" action="{{ route('admin.stories.destroy',$story) }}" onsubmit="return confirm('Delete this story? Its photographs remain in the Media library.')">@csrf @method('delete')<input type="hidden" name="version" value="{{ $story->version }}">
<button class="admin-button secondary">Delete story</button>
</form>@endcan @endif
</x-admin.layout>
