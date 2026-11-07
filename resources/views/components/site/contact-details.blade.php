@props(['dark'=>false])
@php($site=app(App\Services\SiteContent::class))
@php($values=$site->values())
@if(collect($values)->only(['registered_name','email','secondary_email','phone','whatsapp','address','hours','maps_url'])->filter()->isNotEmpty())
<address class="editorial-copy not-italic mt-8 {{ $dark?'site-contact-dark':'' }}">
@foreach(['registered_name','address','hours'] as $field)@if(!empty($values[$field]))<p class="mt-3 whitespace-pre-line">{{ $values[$field] }}</p>@endif @endforeach
@foreach(['email','secondary_email'] as $field)@if(!empty($values[$field]))<p class="mt-3"><a class="link-underline" href="mailto:{{ $values[$field] }}">{{ $values[$field] }}</a></p>@endif @endforeach
@if(!empty($values['phone']))<p class="mt-3"><a class="link-underline" href="tel:{{ preg_replace('/[^+0-9]/','',$values['phone']) }}">{{ $values['phone'] }}</a></p>@endif
@if(!empty($values['whatsapp']))<p class="mt-3"><a class="link-underline" href="{{ $site->whatsapp() }}">WhatsApp {{ $site->setting('business_name') }}</a></p>@endif
@if(!empty($values['maps_url']))<p class="mt-3"><a class="link-underline" href="{{ $values['maps_url'] }}" target="_blank" rel="noopener noreferrer">Find the studio on Google Maps</a></p>@endif
</address>
@endif
