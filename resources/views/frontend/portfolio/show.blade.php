@php
$title=$collection->seo_title ?: $collection->title;
$description=$collection->seo_description ?: ($collection->description ?: 'A wedding photography collection by TheLeyria.');
$image=$collection->socialImage ?: $collection->cover;
@endphp
<x-site.layout :title="$title" :description="$description" :canonical="route('portfolio.show',$collection->slug)" :social-image="$image?->portfolioUrl('large',$preview)" :noindex="$preview" :structured-data="$preview ? null : ['@context'=>'https://schema.org','@type'=>'ImageGallery','name'=>$collection->title,'description'=>$description,'url'=>route('portfolio.show',$collection->slug)]">
@if($preview)<p class="collection-preview" role="status">Private preview · Not a public publication link. <a class="underline" href="{{ route('admin.portfolio.edit',$collection) }}">Return to editor</a>
</p>@endif
<section class="page-hero bg-ink text-ivory">
<div class="editorial-wrap">
<nav aria-label="Breadcrumb" class="text-ivory-70 text-sm">
<a href="{{ route('portfolio') }}">Portfolio</a> / {{ $collection->title }}</nav>
<p class="eyebrow text-ivory-70 mt-8">{{ $collection->category?->name }}</p>
<h1>{{ $collection->title }}</h1>
<p class="hero-intro">{{ $collection->description }}</p>
<p class="text-ivory-70 mt-6">@if($collection->show_location){{ $collection->location }}@endif @if($collection->show_venue) · {{ $collection->venue }}@endif @if($collection->show_date && $collection->event_date) · {{ $collection->event_date->format('d F Y') }}@endif</p>
</div>
</section>
@if($collection->cover)<figure class="collection-cover bg-ink">
<img src="{{ $collection->cover->portfolioUrl('large',$preview) }}" srcset="{{ $collection->cover->portfolioSrcset($preview) }}" sizes="100vw" width="{{ $collection->cover->width }}" height="{{ $collection->cover->height }}" alt="{{ $collection->cover->alt_text }}" fetchpriority="high">
</figure>@endif
<section class="editorial-wrap section-space" x-data="portfolioGallery">
<div class="editorial-copy mx-auto mb-16">@foreach(preg_split('/\R\s*\R/', $collection->introduction??'') as $paragraph)<p class="mb-6 whitespace-pre-line">{{ $paragraph }}</p>@endforeach</div>
<div class="collection-gallery">@foreach($collection->images as $item)<figure class="collection-frame emphasis-{{ $item->emphasis }}">
<button type="button" class="block w-full overflow-hidden" @click="open({{ $loop->index }},$el)" aria-label="Enlarge photograph: {{ $item->media->alt_text }}">
<img class="gallery-photo" src="{{ $item->media->portfolioUrl('large',$preview) }}" srcset="{{ $item->media->portfolioSrcset($preview) }}" data-full="{{ $item->media->portfolioUrl('full',$preview) }}" sizes="(max-width: 768px) 100vw, {{ $item->emphasis==='wide' ? '100vw' : '50vw' }}" width="{{ $item->media->width }}" height="{{ $item->media->height }}" alt="{{ $item->media->alt_text }}" loading="lazy">
</button>@if($item->caption)<figcaption class="editorial-copy mt-4">{{ $item->caption }}</figcaption>@endif</figure>@endforeach</div>
<x-site.portfolio-lightbox />
</section>
@if(!$preview)<nav class="editorial-wrap pb-16 flex flex-wrap gap-8 justify-between" aria-label="Adjacent collections">@if($previous)<a class="link-underline" href="{{ route('portfolio.show',$previous->slug) }}">← {{ $previous->title }}</a>@endif @if($next)<a class="link-underline" href="{{ route('portfolio.show',$next->slug) }}">{{ $next->title }} →</a>@endif</nav>@if($related->isNotEmpty())<section class="editorial-wrap section-space">
<p class="eyebrow mb-10">More stories to explore</p>
<div class="gallery-grid">@foreach($related as $relatedCollection)<x-site.portfolio-card :collection="$relatedCollection" />@endforeach</div>
</section>@endif @endif
@if(isset($relatedStories)&&$relatedStories->isNotEmpty())<section class="editorial-wrap section-space"><p class="eyebrow mb-10">The story behind the collection</p><div class="gallery-grid">@foreach($relatedStories as $relatedStory)<x-site.story-card :story="$relatedStory" />@endforeach</div></section>@endif
@if(!$preview)
<x-site.testimonials :items="$testimonials??collect()" />
@endif
<x-site.cta />
</x-site.layout>
