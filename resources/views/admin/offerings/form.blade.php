<x-admin.layout :title="($offering->exists?'Edit ':'Add ').ucfirst($kind)">
@php
$canEdit=Gate::allows('publish-offerings')||$offering->status==='draft';
$schedule=$offering->published_at?->timezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i');
if(session()->hasOldInput('published_at')){try{$schedule=old('published_at')?Carbon\Carbon::parse(old('published_at'),'Asia/Kuala_Lumpur')->timezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i'):'';}catch(Throwable){$schedule='';}}
@endphp
<a href="{{ route('admin.offerings.index',$kind) }}">← All {{ $kind }}s</a>
@if(!$canEdit)<p class="admin-notice">Editors prepare drafts. Ask an Admin to withdraw this content before editing.</p>
@endif
@if($offering->exists)<p class="mt-6"><a class="admin-button secondary" href="{{ route('admin.offerings.preview',[$kind,$offering]) }}" target="_blank" rel="noopener">Preview {{ $kind }} privately</a></p>
@endif
<div x-data="offeringEditor({ gallery: {{ Illuminate\Support\Js::from($gallery) }}, lists: {{ Illuminate\Support\Js::from($lists) }}, media: {{ Illuminate\Support\Js::from($media) }}, cover: {{ Illuminate\Support\Js::from($cover) }} })" @media-selected.window="receive($event.detail)">
<form class="admin-card admin-form mt-8" method="post" action="{{ $offering->exists?route('admin.offerings.update',[$kind,$offering]):route('admin.offerings.store',$kind) }}" @input="dirty=true" @change="dirty=true" @submit="dirty=false">
@csrf
@if($offering->exists) @method('put') @endif
<input type="hidden" name="version" value="{{ is_scalar(old('version',$offering->version))?old('version',$offering->version):$offering->version }}">
<fieldset class="admin-form" @disabled(!$canEdit)>
@foreach(['name'=>ucfirst($kind).' name','slug'=>'Slug (generated if blank)','excerpt'=>'Short description','description'=>'Full description','notes'=>'Optional public notes','seo_title'=>'SEO title','seo_description'=>'SEO description','display_order'=>'Display order'] as $field=>$label)
@php($value=old($field,$offering->$field))
<label for="{{ $field }}">{{ $label }}</label>
@if(in_array($field,['excerpt','description','notes','seo_description']))<textarea id="{{ $field }}" name="{{ $field }}" rows="{{ $field==='description'?6:3 }}">{{ is_scalar($value)?$value:'' }}</textarea>
@else<input id="{{ $field }}" name="{{ $field }}" value="{{ is_scalar($value)?$value:'' }}" type="{{ $field==='display_order'?'number':'text' }}" @required(in_array($field,['name','display_order'])) maxlength="{{ $field==='slug'?180:255 }}">
@endif
@endforeach
<label for="category_id">{{ ucfirst($kind) }} category</label>
<select id="category_id" name="category_id"><option value="">Choose category</option>
@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id',$offering->category_id)==$category->id)>{{ $category->name }}{{ $category->active?'':' (inactive)' }}</option>
@endforeach</select>
<label class="portfolio-check"><input type="checkbox" name="featured" value="1" @checked(old('featured',$offering->featured))>Featured {{ $kind }}</label>
@if($kind==='package')
<label class="portfolio-check"><input type="checkbox" name="most_popular" value="1" @checked(old('most_popular',$offering->most_popular))>Most popular indicator (requires approved business evidence)</label>
<h2>Pricing and coverage</h2>
<label for="price_mode">Pricing visibility</label>
<select id="price_mode" name="price_mode">
@foreach(['exact'=>'Exact price','starting'=>'Starting price','quotation'=>'Request quotation','hidden'=>'Hide price'] as $mode=>$label)<option value="{{ $mode }}" @selected(old('price_mode',$offering->price_mode)===$mode)>{{ $label }}</option>
@endforeach</select>
<label for="base_price">Base price (optional for quotation / hidden)</label><input id="base_price" name="base_price" inputmode="decimal" value="{{ is_scalar(old('base_price',$offering->base_price))?old('base_price',$offering->base_price):'' }}" pattern="[0-9]{1,8}(\.[0-9]{1,2})?" placeholder="0.00">
<label for="currency">Currency</label><select id="currency" name="currency">
@foreach(['MYR','SGD'] as $currency)<option @selected(old('currency',$offering->currency)===$currency)>{{ $currency }}</option>
@endforeach</select>
<p>Enter a separately approved amount for its currency. No conversion or final quotation is calculated. Stored amounts are private in Hide price and Request quotation modes.</p>
@foreach(['coverage_duration'=>'Coverage duration (approved wording)','photographer_count'=>'Photographer count (optional)','cinematographer_count'=>'Cinematographer count (optional)'] as $field=>$label)
<label for="{{ $field }}">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" value="{{ is_scalar(old($field,$offering->$field))?old($field,$offering->$field):'' }}" type="{{ $field==='coverage_duration'?'text':'number' }}" @if($field!=='coverage_duration') min="0" max="100" @endif>
@endforeach
@endif
<h2>Photography</h2>
<input type="hidden" name="cover_id" :value="cover || ''">
<button class="admin-button secondary" type="button" @click="pick('cover')">Choose {{ $kind }} cover</button>
<template x-if="cover"><div><img class="portfolio-selected" :src="media[cover]?.thumbnail" :alt="media[cover]?.alt_text || 'Cover preview'"><button type="button" @click="cover=null;dirty=true">Remove cover</button></div></template>
<button class="admin-button secondary" type="button" @click="pick('gallery')">Add supporting photographs</button>
<input type="hidden" name="gallery" :value="JSON.stringify(gallery)">
<ol class="offering-image-editor story-image-editor">
<template x-for="(image,index) in gallery" :key="image.media_id"><li @dragover.prevent @drop.prevent.stop="drop(index,$event)">
<img :src="media[image.media_id]?.thumbnail" :alt="media[image.media_id]?.alt_text || 'Selected photograph'">
<label>Photograph caption<textarea x-model="image.caption" rows="2" maxlength="1000"></textarea></label>
<div class="admin-actions"><button type="button" draggable="true" class="story-drag-handle" @dragstart.stop="start(index,$event)">Drag photograph</button><button type="button" @click="move(gallery,index,index-1)" :disabled="index===0">Image up</button><button type="button" @click="move(gallery,index,index+1)" :disabled="index===gallery.length-1">Image down</button><button type="button" @click="gallery.splice(index,1);dirty=true">Remove photograph</button></div>
</li></template></ol>
<p x-show="!gallery.length">No supporting photographs selected.</p>
<h2>Structured content</h2>
<p>Use approved descriptions only. Items retain the order below. Up to 40 items per list.</p>
<input type="hidden" name="lists" :value="JSON.stringify(lists)">
@foreach(App\Models\Offering::FEATURE_GROUPS as $group)
<section class="offering-list-editor" data-list="{{ $group }}">
<h3>{{ ucfirst($group) }}</h3>
<ol><template x-for="(item,index) in lists.{{ $group }}" :key="index"><li class="admin-row">
<label>{{ ucfirst($group) }} item<input x-model="lists.{{ $group }}[index]" maxlength="500"></label>
<div class="admin-actions"><button type="button" @click="move(lists.{{ $group }},index,index-1)" :disabled="index===0" aria-label="Move {{ $group }} item up">Up</button><button type="button" @click="move(lists.{{ $group }},index,index+1)" :disabled="index===lists.{{ $group }}.length-1" aria-label="Move {{ $group }} item down">Down</button><button type="button" @click="lists.{{ $group }}.splice(index,1);dirty=true" aria-label="Remove {{ $group }} item">Remove</button></div>
</li></template></ol>
<label>New {{ $group }} item<input x-model="newItems.{{ $group }}" maxlength="500" @keydown.enter.prevent="addItem('{{ $group }}')"></label>
<button class="admin-button secondary" type="button" @click="addItem('{{ $group }}')" :disabled="lists.{{ $group }}.length>=40">Add {{ $group }} item</button>
</section>
@endforeach
<h2>Related content</h2>
<p>Only visible content can be newly selected. Existing withdrawn relationships may be retained, but are hidden publicly.</p>
@foreach(['portfolio_ids'=>['Selected portfolio examples',$portfolios,'portfolios'],'story_ids'=>['Related wedding stories',$stories,'stories'],...($kind==='package'?['service_ids'=>['Related services',$services,'services'],'addon_ids'=>['Optional add-ons',$addons,'addons']]:[])] as $field=>[$label,$options,$relation])
@php($choices=$options->merge($offering->$relation)->unique('id'))
<label for="{{ $field }}">{{ $label }} (multiple selection)</label>
<select id="{{ $field }}" name="{{ $field }}[]" multiple size="4" aria-describedby="relations-help">
@foreach($choices as $choice)<option value="{{ $choice->id }}" @selected(in_array($choice->id,(array)old($field,$offering->$relation->modelKeys())))>{{ $choice->name ?? $choice->title }}{{ $options->contains('id',$choice->id)?'':' (not currently public / active)' }}</option>
@endforeach
</select>
@endforeach
<p id="relations-help">Use Ctrl / Command to choose multiple options, or Shift with arrow keys. Clear selections to remove relationships.</p>
<h2>Publication</h2>
<label for="status">Publication status</label><select id="status" name="status">
@foreach(Gate::allows('publish-offerings')?['draft','scheduled','published','archived']:['draft'] as $status)<option @selected(old('status',$offering->status)===$status)>{{ $status }}</option>
@endforeach</select>
<label for="published_at">Publish at (MYT)</label><input id="published_at" type="datetime-local" name="published_at" value="{{ $schedule }}">
@can('publish-offerings')<label class="portfolio-check"><input type="checkbox" name="content_approved" value="1" @checked(old('content_approved',$offering->content_approved))>I approve the business offering, public copy, prices, inclusions and client imagery permissions.</label>
@else<p>Admin approval is required before publication. Editor draft saves reset approval.</p>
@endcan
<button class="admin-button">Save {{ $kind }}</button>
</fieldset>
</form>
<x-admin.media-picker id="offering-media-picker" :approved-only="true" />
</div>
@if($offering->exists)
<details class="admin-card mt-8"><summary>Content audit history</summary>
@foreach($history as $event)<p class="admin-row">{{ str_replace(['.','_'],' ',$event->action) }} · {{ $event->actor?->name ?? 'Former staff / server' }}<br><small>{{ $event->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</small></p>
@endforeach</details>
@can('publish-offerings')<form method="post" class="mt-8" action="{{ route('admin.offerings.destroy',[$kind,$offering]) }}" onsubmit="return confirm('Delete this content? Photography and historical enquiry snapshots remain.')">
@csrf @method('delete')<input type="hidden" name="version" value="{{ $offering->version }}"><button class="admin-button secondary">Delete {{ $kind }}</button></form>
@endcan
@endif
</x-admin.layout>
