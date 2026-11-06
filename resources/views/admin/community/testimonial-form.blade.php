<x-admin.layout :title="$item->exists?'Edit Testimonial':'Add Testimonial'">
@php($canEdit=Gate::allows('publish-community')||$item->status==='draft')
<a href="{{ route('admin.testimonials.index') }}">← All testimonials</a>
@if(!$canEdit)<p class="admin-notice">Editors prepare drafts. Ask an Admin to withdraw this testimonial before editing.</p>
@endif
@if($item->exists)<p class="mt-6"><a class="admin-button secondary" href="{{ route('admin.testimonials.preview',$item) }}" target="_blank" rel="noopener">Preview testimonial privately</a></p>
@endif
<div x-data="communityForm({ media: {{ Illuminate\Support\Js::from($media) }}, client: {{ Illuminate\Support\Js::from(filter_var(old('client_photo_id',$item->client_photo_id),FILTER_VALIDATE_INT)?:null) }}, cover: {{ Illuminate\Support\Js::from(filter_var(old('cover_id',$item->cover_id),FILTER_VALIDATE_INT)?:null) }} })" @media-selected.window="receive($event.detail)">
<form method="post" class="admin-card admin-form mt-8" action="{{ $item->exists?route('admin.testimonials.update',$item):route('admin.testimonials.store') }}" @input="dirty=true" @change="dirty=true" @submit="dirty=false">
@csrf
@if($item->exists) @method('put') @endif
<input name="version" type="hidden" value="{{ is_scalar(old('version',$item->version))?old('version',$item->version):$item->version }}">
<fieldset class="admin-form" @disabled(!$canEdit)>
<x-admin.content-field :item="$item" field="client_name" label="Client display name (private unless enabled)" :required="true" :max="255" />
<x-admin.content-field :item="$item" field="partner_name" label="Partner display name (optional, private unless enabled)" :max="255" />
<x-admin.content-field :item="$item" field="title" label="Review title" :required="true" :max="255" />
<x-admin.content-field :item="$item" field="review" label="Authentic review text" type="textarea" :required="true" :max="8000" :rows="6" />
<x-admin.content-field :item="$item" field="rating" label="Genuine client rating (optional)" type="number" :min="1" :max="5" />
<x-admin.content-field :item="$item" field="event_type" label="Event type (optional)" :max="255" />
<x-admin.content-field :item="$item" field="event_date" label="Event date (optional)" type="date" />
<x-admin.content-field :item="$item" field="location" label="Location (optional)" :max="255" />
<h2>Public privacy choices</h2><p>Personal details and photographs default private. Review the review text, title and image alt text too: these switches control the structured fields.</p>
@foreach(['show_client_name'=>'Show client name','show_partner_name'=>'Show partner name','show_event_type'=>'Show event type','show_event_date'=>'Show event date','show_location'=>'Show location','show_client_photo'=>'Show client photograph','show_cover_photo'=>'Show cover photograph'] as $field=>$label)
<label class="portfolio-check"><input type="checkbox" name="{{ $field }}" value="1" @checked(old($field,$item->$field))>{{ $label }}</label>
@endforeach
<h2>Optional photography</h2>
@foreach(['client'=>'Client photograph','cover'=>'Cover photograph'] as $slot=>$label)
<input type="hidden" name="{{ $slot==='client'?'client_photo_id':'cover_id' }}" :value="{{ $slot }} || ''">
<button class="admin-button secondary" type="button" @click="pick('{{ $slot }}')">Choose {{ strtolower($label) }}</button>
<template x-if="{{ $slot }}"><div><img class="portfolio-selected" :src="media[{{ $slot }}]?.thumbnail" :alt="media[{{ $slot }}]?.alt_text || 'Selected photograph'"><button type="button" @click="{{ $slot }}=null;dirty=true">Remove {{ strtolower($label) }}</button></div></template>
@endforeach
<h2>Related public content</h2>
@foreach(['portfolio_collection_id'=>['Related portfolio',$portfolios,'portfolio'],'wedding_story_id'=>['Related wedding story',$stories,'story'],'service_id'=>['Related service',$services,'service'],'package_id'=>['Related package',$packages,'package']] as $field=>[$label,$options,$relation])
@php($choices=$item->$relation?$options->push($item->$relation)->unique('id'):$options)
<label for="{{ $field }}">{{ $label }}</label><select id="{{ $field }}" name="{{ $field }}"><option value="">No related content</option>
@foreach($choices as $choice)<option value="{{ $choice->id }}" @selected(old($field,$item->$field)==$choice->id)>{{ $choice->title??$choice->name }}</option>
@endforeach
</select>
@endforeach
<h2>Private consent evidence</h2><p>No enquiry or booking supplies publication permission automatically. Only an Admin can record or change consent. Withdrawing recorded consent also withdraws a published testimonial.</p>
@can('publish-community')
<label for="consent_status">Consent / permission status</label><select id="consent_status" name="consent_status">
@foreach(['not_recorded'=>'Not recorded','granted'=>'Granted','withdrawn'=>'Withdrawn'] as $value=>$label)<option value="{{ $value }}" @selected(old('consent_status',$item->consent_status)===$value)>{{ $label }}</option>
@endforeach
</select>
<x-admin.content-field :item="$item" field="consent_recorded_at" label="Consent recorded at (MYT, private)" type="datetime-local" />
<x-admin.content-field :item="$item" field="consent_reference" label="Consent source / reference (private)" :max="1000" />
@else
<input name="consent_status" type="hidden" value="{{ $item->consent_status??'not_recorded' }}"><p>Consent status: {{ str_replace('_',' ',$item->consent_status??'not_recorded') }}. Ask an Admin to record permission.</p>
@endcan
<x-admin.content-field :item="$item" field="internal_notes" label="Internal notes (private)" type="textarea" :max="4000" />
<x-admin.community-publication :item="$item" kind="testimonials" />
<button class="admin-button">Save testimonial</button>
</fieldset>
</form>
<x-admin.media-picker id="testimonial-media-picker" :approved-only="true" />
</div>
<x-admin.community-history :item="$item" :history="$history" kind="testimonials" />
</x-admin.layout>
