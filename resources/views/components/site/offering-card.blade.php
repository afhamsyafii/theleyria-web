@props(['offering'])
<article class="offering-card gallery-frame">
<a href="{{ $offering->publicUrl() }}">
<img class="offering-card-photo" src="{{ $offering->cover->editorialUrl('medium') }}" srcset="{{ $offering->cover->editorialSrcset() }}" sizes="(max-width:640px) 100vw, (max-width:1024px) 50vw, 33vw" width="{{ $offering->cover->width }}" height="{{ $offering->cover->height }}" alt="{{ $offering->cover->alt_text }}" loading="lazy">
<p class="eyebrow mt-6">{{ $offering->category?->name }}
@if($offering->featured) · Featured
@endif</p>
<h2 class="mt-4 text-3xl">{{ $offering->name }}</h2>
</a>
@if($offering->kind==='package' && $offering->most_popular)<p class="eyebrow mt-4">Most popular</p>
@endif
<p class="editorial-copy mt-5">{{ $offering->excerpt }}</p>
@if($offering->kind==='package' && $offering->priceLabel())<p class="offering-price mt-6">{{ $offering->priceLabel() }}</p>
@endif
<div class="mt-6 flex flex-wrap gap-6"><a class="link-underline" href="{{ $offering->publicUrl() }}" aria-label="Explore {{ $offering->kind==='package'?'collection':'service' }}: {{ $offering->name }}">Explore {{ $offering->kind==='package'?'collection':'service' }}</a><a class="link-underline" href="{{ route('contact',[$offering->kind.'_id'=>$offering->id]) }}" aria-label="{{ $offering->kind==='package'?'Request quotation':'Enquire' }}: {{ $offering->name }}">{{ $offering->kind==='package'?'Request quotation':'Enquire' }}</a></div>
</article>
