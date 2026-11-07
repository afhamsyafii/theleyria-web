@props(['icons'=>false])
@php($site=app(App\Services\SiteContent::class))
@php($links=$site->socials())
@if($icons&&!empty($site->values()['whatsapp']))<a href="{{ $site->whatsapp() }}" target="_blank" rel="noopener noreferrer" class="text-ivory-60 transition-colors hover:text-ivory" aria-label="Message {{ $site->setting('business_name') }} on WhatsApp"><i class="fa-brands fa-whatsapp text-lg"></i></a>@endif
@foreach($links as $platform=>$link)
<a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="{{ $icons?'text-ivory-60 transition-colors hover:text-ivory':'link-underline inline-block mr-5 mt-5' }}" aria-label="{{ $site->setting('business_name') }} on {{ ucfirst($platform) }}">
@if($icons)<i class="fa-brands fa-{{ $platform }} text-lg"></i>@else{{ ucfirst($platform) }}@endif
</a>
@endforeach
