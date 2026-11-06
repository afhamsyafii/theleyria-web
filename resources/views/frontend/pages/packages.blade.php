<x-site.layout title="Wedding Packages" description="A personal quotation for a celebration that is uniquely yours.">
<x-site.hero eyebrow="The collections" title="Considered around you." intro="A personal quotation for a celebration that is uniquely yours." />
<section class="editorial-wrap section-space editorial-split">
<div>
<p class="eyebrow">A personal collection</p>
<h2 class="editorial-heading mt-6">The right coverage.<br>
<em>The room to be present.</em>
</h2>
<p class="editorial-copy mt-6">Tell us about your day, whether you are considering photography, film, or both. We will discuss the shape of your celebration before preparing a quotation.</p>
</div>
<div class="border-t border-border pt-8">
<p class="eyebrow">Request quotation</p>
<h2 class="mt-5 text-3xl">Your collection, in detail</h2>
<p class="editorial-copy mt-5">Your written proposal will confirm:</p>
<ul class="editorial-copy mt-6 space-y-4">@foreach(['Coverage duration and event locations', 'Photographer and cinematographer team', 'Edited photographs, films and delivery format', 'Travel arrangements and optional additions', 'Payment, delivery and booking terms'] as $item)<li class="border-b border-border pb-4">{{ $item }}</li>@endforeach</ul>
<p class="editorial-copy mt-6">Published collection prices and inclusions are being finalised. No fixed package is offered on this page.</p>
<a class="editorial-button mt-8" href="{{ route('contact') }}">Request your quotation</a>
</div>
</section>
<x-site.cta />
</x-site.layout>
