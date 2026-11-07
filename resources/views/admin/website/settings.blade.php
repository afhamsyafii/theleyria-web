<x-admin.layout title="Website Settings">
<nav class="admin-actions" aria-label="Settings groups">
@foreach($groups as $tab)<a href="{{ route('admin.website-settings.index',['group'=>$tab]) }}" @if($group===$tab) aria-current="page" @endif>{{ ucfirst($tab) }}</a>@endforeach
</nav>
<p class="mt-6">Blank optional contact fields hide those details after approval; other blank fields restore legacy fallback copy. Confirm real public details before saving; existing placeholder phone/hours are not verified business information. These settings do not change enquiry recipients, pricing, bookings, fonts or layouts.</p>
<form class="admin-card admin-form mt-8" method="post" action="{{ route('admin.website-settings.update',$group) }}" x-data="unsavedMediaForm" @input="dirty=true" @submit="dirty=false">
@csrf @method('put')
<input type="hidden" name="version" value="{{ is_scalar(old('version',$settings->version))?old('version',$settings->version):$settings->version }}">
@foreach($fields as $key=>$spec)
@php($value=old('values.'.$key,$settings->data[$key]??''))
@php($value=is_scalar($value)?$value:'')
@if(str_ends_with($key,'_id')&&in_array($key,App\Services\SiteAssets::BRAND_SLOTS))
<div x-data="{selected:{{ Illuminate\Support\Js::from($value) }},image:{{ Illuminate\Support\Js::from($assets->get($value)) }}}" @media-selected.window="if($event.detail.picker==='setting-{{ $key }}'){selected=$event.detail.items[0]?.id||'';image=$event.detail.items[0]||null;dirty=true}">
<label>{{ $spec['label'] }}</label><input type="hidden" name="values[{{ $key }}]" :value="selected"><button class="admin-button secondary" type="button" @click="document.getElementById('setting-{{ $key }}').showModal()">Choose {{ strtolower($spec['label']) }}</button><template x-if="image"><img class="portfolio-selected" :src="image.thumbnail" :alt="image.alt_text"></template><button type="button" @click="selected='';image=null;dirty=true">Remove {{ strtolower($spec['label']) }}</button>
</div>
@elseif(($spec['type']??'')==='checkbox')
<label class="portfolio-check"><input type="checkbox" name="values[{{ $key }}]" value="1" @checked($value)>{{ $spec['label'] }}</label>
@elseif(in_array($key,['description','address','hours','whatsapp_text'],true))
<label for="setting-{{ $key }}">{{ $spec['label'] }}</label><textarea id="setting-{{ $key }}" name="values[{{ $key }}]" maxlength="2000" rows="4">{{ $value }}</textarea>
@if(isset($spec['fallback']))<small>Current fallback: {{ $spec['fallback'] }}</small>@endif
@else
<label for="setting-{{ $key }}">{{ $spec['label'] }}</label><input id="setting-{{ $key }}" name="values[{{ $key }}]" value="{{ $value }}" type="text" maxlength="2000">
@if(isset($spec['fallback']))<small>Current fallback: {{ $spec['fallback'] }}</small>@endif
@endif
@endforeach
@if($group==='integrations')<p>IDs and verification tokens are public identifiers, not credentials. No script snippets are accepted. Analytics requires published Privacy and Cookie policies and visitor opt-in; environment-only credentials and email delivery remain outside this screen.</p>@endif
<label class="portfolio-check"><input type="checkbox" name="approved" value="1" required>I approve these public values and, for selected assets, confirm permission for their public brand use.</label>
<button class="admin-button">Save settings</button>
</form>
@if($group==='branding')
@foreach(App\Services\SiteAssets::BRAND_SLOTS as $slot)<x-admin.media-picker :id="'setting-'.$slot" :approved-only="true" />@endforeach
@endif
<details class="admin-card mt-8"><summary>Settings audit history</summary>@foreach($history as $event)<p class="admin-row">{{ $event->action }} · {{ $event->changes['group']??'' }} · {{ $event->actor?->name??'Former staff' }} · {{ $event->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</p>@endforeach</details>
</x-admin.layout>
