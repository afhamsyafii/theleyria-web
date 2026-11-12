<x-admin.layout :title="'Website Content · '.$spec['label']">
<a href="{{ route('admin.website-content.index') }}">← All website content and legal pages</a>
<p class="mt-6">Only these registered content slots are editable. Empty fields use the approved fallback. Layout, fonts, classes, animation, form behaviour and component order are fixed. Only registered photograph slots can be selected through Media Library.</p>
@if($spec['legal'])<p class="admin-notice">Use owner-approved legal wording. No legal terms are generated or published automatically. Published legal pages may be revised or reverted; they have no ordinary hide toggle.</p>@endif
<form class="admin-card admin-form mt-8" method="post" action="{{ route('admin.website-content.store',$page) }}" x-data="unsavedMediaForm" @input="dirty=true" @submit="dirty=false">
@csrf
<input type="hidden" name="version" value="{{ is_scalar(old('version',$page->version))?old('version',$page->version):$page->version }}">
<fieldset class="admin-form" @disabled($page->revisions->contains(fn($r)=>$r->schema_version!==1))>
@php($previousGroup=null)
@foreach($spec['fields'] as $key=>$field)
@php($group=$field['group']??preg_replace('/_(p|h[123]|em|span|a)_\d+$/','',$key))
@if($group!==$previousGroup)<h2 class="mt-8">{{ ucfirst(str_replace('_',' ',$group)) }}</h2>@php($previousGroup=$group)@endif
@php($value=old('values.'.$key,$data[$key]??$field['fallback']??''))
@if($field['type']==='sections')
@php($sections=is_array($value)?$value:(is_string($value)?json_decode($value,true):[]))
<div class="admin-form" x-data="{sections:{{ Illuminate\Support\Js::from(is_array($sections)&&array_is_list($sections)?$sections:[]) }} }">
<h2>Legal sections</h2><p>Headings and controlled Markdown paragraphs/lists/emphasis/internal links. No HTML, external links or script snippets.</p><input type="hidden" name="values[sections]" :value="JSON.stringify(sections)"><template x-for="(section,index) in sections" :key="index"><div class="admin-card admin-form"><label>Section heading<input x-model="section.heading" maxlength="255"></label><label>Section text<textarea x-model="section.text" maxlength="12000" rows="7"></textarea></label><button type="button" @click="sections.splice(index,1);dirty=true">Remove section</button><button type="button" :disabled="index===0" @click="sections.splice(index-1,0,sections.splice(index,1)[0]);dirty=true">Move section up</button></div></template><button class="admin-button secondary" type="button" @click="sections.push({heading:'',text:''});dirty=true" :disabled="sections.length>=30">Add legal section</button></div>
@elseif($field['type']==='asset')
@php($pickerId=$key==='social_image_id'?'page-social':'page-'.$key)
@php($label=$key==='social_image_id'?'Page social image':$field['label'])
<div role="group" aria-labelledby="label-{{ $pickerId }}" x-data="{selected:{{ Illuminate\Support\Js::from(is_scalar($value)?$value:'') }},image:{{ Illuminate\Support\Js::from(($assets[$key]??null)?->pickerData()) }} }" @media-selected.window="if($event.detail.picker==={{ Illuminate\Support\Js::from($pickerId) }}){selected=$event.detail.items[0]?.id||'';image=$event.detail.items[0]||null;dirty=true}">
<p id="label-{{ $pickerId }}" class="font-medium">{{ $label }}</p><input type="hidden" name="values[{{ $key }}]" :value="selected">
<button id="choose-{{ $pickerId }}" class="admin-button secondary" type="button" @click="document.getElementById({{ Illuminate\Support\Js::from($pickerId) }}).showModal()">{{ $key==='social_image_id'?'Choose page social image':'Choose '.$label }}</button>
<template x-if="image"><img class="portfolio-selected" :src="image.thumbnail" :alt="image.alt_text"></template>
<button type="button" @click="selected='';image=null;dirty=true">{{ $key==='social_image_id'?'Remove page social image':'Remove '.$label }}</button>
<a href="{{ route('admin.media.index') }}" target="_blank" rel="noopener">Upload photographs or edit alternative text in Media Library</a>
</div>
@elseif($field['type']==='path')
<label for="page-{{ $key }}">{{ $field['label'] }}</label><select id="page-{{ $key }}" name="values[{{ $key }}]">@foreach(App\Services\SiteContent::PATHS as $path)<option @selected($value===$path)>{{ $path }}</option>@endforeach</select>
@else
<label for="page-{{ $key }}">{{ $field['label'] }}</label><textarea id="page-{{ $key }}" name="values[{{ $key }}]" maxlength="{{ $field['max']??1000 }}" rows="{{ mb_strlen(is_scalar($value)?(string)$value:'')>150?4:2 }}">{{ is_scalar($value)?$value:'' }}</textarea>
@if($field['type']==='canonical')<small>Only {{ $spec['path']??'this component has no standalone URL' }} is accepted; dynamic content canonical URLs stay with their existing CMS.</small>@endif
@endif
@endforeach
@if($spec['legal'])<label for="effective_date">Effective date (MYT)</label><input id="effective_date" name="effective_date" type="date" value="{{ is_scalar(old('effective_date',$draft?->effective_date?->format('Y-m-d')))?old('effective_date',$draft?->effective_date?->format('Y-m-d')):'' }}">@endif
<button class="admin-button">Save page draft</button>
</fieldset>
</form>
@foreach($spec['fields'] as $key=>$field)
@if($field['type']==='asset')<x-admin.media-picker :id="$key==='social_image_id'?'page-social':'page-'.$key" :approved-only="true" />@endif
@endforeach
<section class="mt-8"><h2>Revision history</h2>
@forelse($page->revisions as $revision)<article class="admin-card mt-6"><h3>Revision {{ $revision->number }} {{ $page->published_revision_id===$revision->id?'· Published':'' }}</h3><p>{{ $revision->approved_at?'Previously approved':'Private draft' }} · {{ $revision->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</p><a href="{{ route('admin.website-content.preview',[$page,$revision]) }}" target="_blank" rel="noopener">Preview revision privately</a>
@can('publish-site-content')<form class="admin-form mt-6" method="post" action="{{ route('admin.website-content.publish',$page) }}">@csrf<input type="hidden" name="revision" value="{{ $revision->id }}"><input type="hidden" name="version" value="{{ $page->version }}"><label class="portfolio-check"><input type="checkbox" name="approved" value="1" required>I approve this revision, its wording, permissions and public assets.</label><button class="admin-button secondary">{{ $revision->approved_at?'Publish / revert to this revision':'Approve and publish revision' }}</button></form>@endcan
</article>
@empty<p class="admin-card mt-6">No saved revisions. Original page copy remains the fallback; legal documents remain unpublished.</p>@endforelse
</section>
@if(!$spec['legal']&&$page->published_revision_id)
@can('publish-site-content')<form method="post" class="mt-8" action="{{ route('admin.website-content.reset',$page) }}">@csrf<input type="hidden" name="version" value="{{ $page->version }}"><button class="admin-button secondary">Restore original fallback</button></form>@endcan
@endif
<details class="admin-card mt-8"><summary>Page audit history</summary>@foreach($history as $event)<p class="admin-row">{{ $event->action }} · {{ $event->actor?->name??'Former staff' }} · {{ $event->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</p>@endforeach</details>
</x-admin.layout>
