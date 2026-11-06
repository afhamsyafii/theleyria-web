<x-admin.layout :title="$collection->exists ? 'Edit portfolio collection' : 'Add portfolio collection'">
<nav aria-label="Breadcrumb">
<a href="{{ route('admin.portfolio.index') }}">Portfolio</a> / {{ $collection->exists ? $collection->title : 'New draft' }}</nav>
@php
$schedule=$collection->published_at?->timezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i');
if (session()->hasOldInput('published_at')) {
    try { $schedule=old('published_at') ? Carbon\Carbon::parse(old('published_at'),'UTC')->timezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i') : ''; }
    catch (Throwable) { $schedule=''; }
}
@endphp
@php($canEdit = Gate::allows('publish-portfolio') || $collection->status === 'draft')
@if($collection->exists && $collection->status==='published' && !App\Models\PortfolioCollection::visible()->whereKey($collection->id)->exists())<p class="admin-notice">This collection is marked Published but is currently withheld. Check its scheduled time, active category, and approval/alt text on every attached photograph.</p>@endif
@if(!$canEdit)<p class="admin-notice">Editors can arrange drafts only. An Admin must unpublish this collection before you can change it.</p>@endif
@if($collection->exists)<div class="admin-actions">
<a class="admin-button secondary" target="_blank" rel="noopener" href="{{ route('admin.portfolio.preview',$collection) }}">Preview privately</a>
</div>@endif
<div x-data="portfolioEditor({ gallery: {{ Illuminate\Support\Js::from($gallery) }}, cover: {{ Illuminate\Support\Js::from($collection->cover?->pickerData()) }}, social: {{ Illuminate\Support\Js::from($collection->socialImage?->pickerData()) }} })" @media-selected.window="receive($event.detail)">
<form class="admin-form admin-card mt-8" method="post" action="{{ $collection->exists ? route('admin.portfolio.update',$collection) : route('admin.portfolio.store') }}" @input="dirty = true" @submit="dirty = false">@csrf @if($collection->exists) @method('put') @endif<input type="hidden" name="version" value="{{ old('version',$collection->version) }}">
<fieldset @disabled(!$canEdit) class="admin-form">
@foreach(['title'=>'Collection title','slug'=>'Slug (generated if blank)','description'=>'Short description','introduction'=>'Editorial introduction','location'=>'Location','venue'=>'Venue','event_date'=>'Event date (optional)','seo_title'=>'SEO title','seo_description'=>'SEO description','display_order'=>'Display order'] as $field=>$label)
<label for="{{ $field }}">{{ $label }}</label>@if(in_array($field,['description','introduction','seo_description']))<textarea id="{{ $field }}" name="{{ $field }}" rows="{{ $field==='introduction' ? 6 : 3 }}">{{ old($field,$collection->$field) }}</textarea>@else<input id="{{ $field }}" name="{{ $field }}" value="{{ old($field,$field==='event_date' ? $collection->event_date?->format('Y-m-d') : $collection->$field) }}" type="{{ $field==='event_date' ? 'date' : ($field==='display_order' ? 'number' : 'text') }}" @required(in_array($field,['title','display_order']))>@endif @endforeach
<label for="category_id">Category</label>
<select id="category_id" name="category_id">
<option value="">Choose a category</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id',$collection->category_id)==$category->id)>{{ $category->name }} {{ $category->active ? '' : '(inactive)' }}</option>@endforeach</select>
<div class="admin-actions">@foreach(['show_location'=>'Show location publicly','show_venue'=>'Show venue publicly','show_date'=>'Show wedding date publicly','featured'=>'Featured collection'] as $field=>$label)<label class="portfolio-check">
<input type="checkbox" name="{{ $field }}" value="1" @checked(old($field,$collection->$field))>{{ $label }}</label>@endforeach</div>
<h2>Cover and social image</h2>
<input type="hidden" name="cover_id" :value="cover?.id || ''">
<input type="hidden" name="social_image_id" :value="social?.id || ''">
<div class="admin-columns">
<div>
<button type="button" class="admin-button secondary" @click="open('portfolio-cover')">Choose cover</button>
<template x-if="cover">
<div>
<img class="portfolio-selected" :src="cover.thumbnail" :alt="cover.alt_text">
<p x-text="cover.title">
</p>
<button type="button" @click="cover=null; dirty=true">Remove cover</button>
</div>
</template>
</div>
<div>
<button type="button" class="admin-button secondary" @click="open('portfolio-social')">Choose social image</button>
<template x-if="social">
<div>
<img class="portfolio-selected" :src="social.thumbnail" :alt="social.alt_text">
<p x-text="social.title">
</p>
<button type="button" @click="social=null; dirty=true">Remove social image</button>
</div>
</template>
</div>
</div>
<h2 class="mt-8">Gallery sequence</h2>
<p>Use approved photographs with alternative text. Drag to reorder or use the keyboard-accessible Up/Down controls. Add captions without HTML. Images keep their original aspect ratios.</p>
<div class="admin-actions">
<button type="button" class="admin-button secondary" @click="open('portfolio-gallery')">Add gallery images</button>
<a target="_blank" rel="noopener" href="{{ route('admin.media.index') }}">Upload / approve photographs in Media library ↗</a>
</div>
<input type="hidden" name="gallery" :value="JSON.stringify(gallery.map(item=>({media_id:item.media_id,caption:item.caption,emphasis:item.emphasis})))">
<ol class="portfolio-builder">
<template x-for="(item,index) in gallery" :key="item.media_id">
<li draggable="true" @dragstart.stop="dragIndex=index; $event.dataTransfer.effectAllowed='move'; $event.dataTransfer.setData('text/plain',String(index))" @dragover.prevent @drop.prevent.stop="move(dragIndex,index); dragIndex=null" @dragend="dragIndex=null">
<img :src="item.thumbnail" :alt="item.title" draggable="false">
<div>
<p x-text="(index+1)+'. '+item.title">
</p>
<label>Image caption<textarea x-model="item.caption" rows="2" maxlength="1000" @input="dirty=true">
</textarea>
</label>
<label>Image layout<select x-model="item.emphasis" @change="dirty=true">
<option value="standard">Standard</option>
<option value="wide">Full width</option>
<option value="pair">Image pair</option>
</select>
</label>
<div class="admin-actions">
<button type="button" @click="move(index,index-1)" :disabled="index===0" :aria-label="'Move '+item.title+' up'">Up</button>
<button type="button" @click="move(index,index+1)" :disabled="index===gallery.length-1" :aria-label="'Move '+item.title+' down'">Down</button>
<button type="button" @click="gallery.splice(index,1);dirty=true" :aria-label="'Remove '+item.title">Remove</button>
</div>
</div>
</li>
</template>
</ol>
<p x-show="!gallery.length">No gallery photographs selected.</p>
<label for="status">Publication status</label>
<select id="status" name="status">@foreach(Gate::allows('publish-portfolio') ? ['draft','published','archived'] : ['draft'] as $status)<option value="{{ $status }}" @selected(old('status',$collection->status)===$status)>{{ ucfirst($status) }}</option>@endforeach</select>
<label for="published_at">Publish at (MYT, optional; blank publishes now)</label>
<input id="published_at" name="published_at" type="datetime-local" value="{{ $schedule }}">
<p>Only Admin/Super Admin can publish. Future publication dates remain private until due. Unpublishing or revoking a photograph's approval withdraws public access on the next request.</p>
<button class="admin-button">Save collection</button>
</fieldset>
</form>
<x-admin.media-picker id="portfolio-cover" :approved-only="true" />
<x-admin.media-picker id="portfolio-social" :approved-only="true" />
<x-admin.media-picker id="portfolio-gallery" :approved-only="true" />
</div>
@if($collection->exists)@can('publish-portfolio')<form class="mt-8" method="post" action="{{ route('admin.portfolio.destroy',$collection) }}" onsubmit="return confirm('Delete this collection? Its public URLs will stop working. Photographs remain in the library.')">@csrf @method('delete')<input type="hidden" name="version" value="{{ $collection->version }}">
<button class="admin-button secondary">Delete collection</button>
</form>@endcan @endif
@if($collection->exists)<details class="admin-card mt-8"><summary class="cursor-pointer">Collection audit history</summary>@forelse($history as $event)<p class="admin-row">{{ str_replace(['.','_'],' ',$event->action) }} · {{ $event->actor?->name ?? 'Former staff / server' }}<br><small>{{ $event->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</small>@if(isset($event->changes['after']))<br>{{ $event->changes['before'] ?? 'New' }} → {{ $event->changes['after'] }}@endif</p>@empty<p class="mt-4">No recorded changes yet.</p>@endforelse</details>@endif
</x-admin.layout>
