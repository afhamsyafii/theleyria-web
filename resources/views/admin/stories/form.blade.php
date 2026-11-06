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
<h2 class="mt-8">Editorial blocks</h2>
<p>Arrange your story with controlled text and photography. Every block uses schema version 1. Photographs retain their aspect ratios.</p>
<div class="admin-actions">
<label>New block type<select x-model="newType">
<template x-for="(label,type) in types" :key="type">
<option :value="type" x-text="label">
</option>
</template>
</select>
</label>
<button class="admin-button secondary" type="button" @click="add()" :disabled="blocks.length>=50">Add block</button>
<a target="_blank" rel="noopener" href="{{ route('admin.media.index') }}">Upload / approve media ↗</a>
</div>
<input type="hidden" name="blocks" :value="serialize()">
<ol class="story-builder">
<template x-for="(block,index) in blocks" :key="block._key">
<li class="story-block-editor" draggable="false" @dragover.prevent @drop.prevent.stop="dropBlock(index,$event)">
<h3 x-text="(index+1)+'. '+(types[block.type]||'Unsupported block')">
</h3>
<div class="admin-actions">
<button type="button" draggable="true" class="story-drag-handle" @dragstart.stop="startBlock(index,$event)" @dragend="dragIndex=null" :aria-label="'Drag block '+(index+1)">Drag block</button>
<button type="button" @click="move(index,index-1)" :disabled="index===0" :aria-label="'Move block '+(index+1)+' up'">Up</button>
<button type="button" @click="move(index,index+1)" :disabled="index===blocks.length-1" :aria-label="'Move block '+(index+1)+' down'">Down</button>
<button type="button" @click="duplicate(index)" :disabled="blocks.length>=50">Duplicate block</button>
<button type="button" @click="blocks.splice(index,1);dirty=true">Remove block</button>
</div>
<template x-if="['text','image_text'].includes(block.type)">
<div class="admin-form">
<label>Block heading<input x-model="block.data.heading" maxlength="255">
</label>
<label>Subheading<input x-model="block.data.subheading" maxlength="500">
</label>
<label>Paragraphs<textarea x-model="block.data.text" rows="5" maxlength="12000">
</textarea>
</label>
<label>Optional quote<textarea x-model="block.data.quote" rows="2" maxlength="2000">
</textarea>
</label>
<label>Text alignment<select x-model="block.data.alignment">
<option value="left">Left</option>
<option value="center">Centre</option>
</select>
</label>
</div>
</template>
<template x-if="['image','pair','triple','image_text','gallery'].includes(block.type)">
<div>
<button class="admin-button secondary" type="button" @click="pick('images',index)">Choose block photographs</button>
<ol class="story-image-editor">
<template x-for="(image,imageIndex) in block.data.images" :key="image.media_id">
<li draggable="false" @dragover.prevent @drop.prevent.stop="dropImage(index,imageIndex,$event)">
<img :src="media[image.media_id]?.thumbnail" :alt="media[image.media_id]?.alt_text || 'Selected photograph'">
<label>Photograph caption<textarea x-model="image.caption" maxlength="1000" rows="2">
</textarea>
</label>
<div class="admin-actions">
<button type="button" draggable="true" class="story-drag-handle" @dragstart.stop="startImage(index,imageIndex,$event)" @dragend="imageDrag=null">Drag photograph</button>
<button type="button" @click="moveImage(index,imageIndex,imageIndex-1)" :disabled="imageIndex===0">Image up</button>
<button type="button" @click="moveImage(index,imageIndex,imageIndex+1)" :disabled="imageIndex===block.data.images.length-1">Image down</button>
<button type="button" @click="block.data.images.splice(imageIndex,1);dirty=true">Remove photograph</button>
</div>
</li>
</template>
</ol>
</div>
</template>
<template x-if="block.type==='pair'">
<label>Composition<select x-model="block.data.layout">
<option value="balanced">Balanced</option>
<option value="asymmetric">Asymmetric</option>
</select>
</label>
</template>
<template x-if="block.type==='image_text'">
<div class="admin-form">
<label>Image position<select x-model="block.data.layout">
<option value="image_left">Image left</option>
<option value="image_right">Image right</option>
</select>
</label>
<label>CTA label<input x-model="block.data.cta_label" maxlength="80">
</label>
<label>CTA destination<select x-model="block.data.cta_path">
<option value="">No CTA</option>
<option value="/contact">Contact</option>
<option value="/portfolio">Portfolio</option>
<option value="/stories">Stories</option>
<option value="/services">Services</option>
<option value="/packages">Packages</option>
<option value="/experience">Experience</option>
</select>
</label>
</div>
</template>
<template x-if="block.type==='video'">
<div class="admin-form">
<label>YouTube / Vimeo URL<input x-model="block.data.video_url" maxlength="500" type="url">
</label>
<label>Film caption<input x-model="block.data.caption" maxlength="1000">
</label>
<button type="button" class="admin-button secondary" @click="pick('poster',index)">Choose film poster</button>
<template x-if="block.data.poster_id">
<div>
<img class="portfolio-selected" :src="media[block.data.poster_id]?.thumbnail" :alt="media[block.data.poster_id]?.alt_text">
<button type="button" @click="block.data.poster_id=null;dirty=true">Remove poster</button>
</div>
</template>
</div>
</template>
<template x-if="block.type==='quote'">
<div class="admin-form">
<label>Story highlight<textarea x-model="block.data.quote" maxlength="2000" rows="4">
</textarea>
</label>
<label>Attribution (optional)<input x-model="block.data.attribution" maxlength="255">
</label>
</div>
</template>
<template x-if="block.type==='divider'">
<label>Divider spacing<select x-model="block.data.spacing">
<option value="compact">Compact</option>
<option value="normal">Normal</option>
<option value="generous">Generous</option>
</select>
</label>
</template>
</li>
</template>
</ol>
<p x-show="!blocks.length">No blocks yet. Add a text section or photograph to begin.</p>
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
