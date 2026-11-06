@php
$title=$story->safeMetadata($story->seo_title?:$story->title);
$description=$story->safeMetadata($story->seo_description?:($story->excerpt?:'Wedding storytelling by TheLeyria.'));
$image=$story->socialImage?:$story->cover;
$media=$story->attachments->mapWithKeys(fn($attachment)=>[$attachment->media_asset_id=>$attachment->media]);
$schema=['@context'=>'https://schema.org','@type'=>'BlogPosting','headline'=>$title,'description'=>$description,'url'=>route('stories.show',$story->slug),'mainEntityOfPage'=>route('stories.show',$story->slug),'author'=>['@type'=>$story->author_display&&$story->author_display!=='TheLeyria'?'Person':'Organization','name'=>$story->safeMetadata($story->author_display?:'TheLeyria')],'datePublished'=>$story->published_at?->toAtomString(),'dateModified'=>$story->updated_at->toAtomString(),'image'=>$image?->editorialUrl('large')];
@endphp
<x-site.layout :title="$title" :description="$description" :canonical="route('stories.show',$story->slug)" :social-image="$image?->editorialUrl('large',$preview)" :noindex="$preview" :structured-data="$preview?null:$schema">
@if($preview)<p class="collection-preview" role="status">Private story preview · Not a publication link. <a class="underline" href="{{ route('admin.stories.edit',$story) }}">Return to story editor</a>
</p>@endif
<article>
<section class="page-hero bg-ink text-ivory">
<div class="editorial-wrap">
<nav aria-label="Breadcrumb" class="text-ivory-70 text-sm">
<a href="{{ route('stories') }}">Wedding Stories</a> / {{ $story->title }}</nav>
<p class="eyebrow text-ivory-70 mt-8">{{ $story->category?->name }}</p>
<h1>{{ $story->title }}</h1>@if($story->subtitle)<p class="hero-intro">{{ $story->subtitle }}</p>@endif <p class="text-ivory-70 mt-6">@if($story->show_couple){{ $story->couple_names }}@endif @if($story->show_venue) · {{ $story->venue }}@endif @if($story->show_location) · {{ $story->location }}@endif @if($story->show_date&&$story->event_date) · {{ $story->event_date->format('d F Y') }}@endif</p>
</div>
</section>
@if($story->cover)<figure class="collection-cover bg-ink">
<img src="{{ $story->cover->editorialUrl('large',$preview) }}" srcset="{{ $story->cover->editorialSrcset($preview) }}" sizes="100vw" width="{{ $story->cover->width }}" height="{{ $story->cover->height }}" alt="{{ $story->cover->alt_text }}" fetchpriority="high">
</figure>@endif
<section class="editorial-wrap section-space" x-data="portfolioGallery">
<div class="editorial-copy mx-auto mb-16">@foreach(preg_split('/\R\s*\R/',$story->introduction??'') as $paragraph)<p class="mb-6 whitespace-pre-line">{{ $paragraph }}</p>@endforeach</div>
<div class="story-blocks">@php($index=0) @foreach($story->blocks as $block)<x-site.story-block :block="$block" :media="$media" :preview="$preview" :start="$index" />@php($index+=count($block->data['images']??[])) @endforeach</div>@if($story->video_url)<div class="mt-16">
<x-site.story-film :url="$story->video_url" :poster="$story->cover" :preview="$preview" />
</div>@endif<x-site.portfolio-lightbox />
</section>
</article>
@if($portfolio)<section class="editorial-wrap section-space">
<p class="eyebrow mb-8">Explore the full collection</p>
<div class="gallery-grid">
<x-site.portfolio-card :collection="$portfolio" />
</div>
</section>@endif
@if(!$preview)<nav class="editorial-wrap pb-16 flex flex-wrap gap-8 justify-between" aria-label="Adjacent wedding stories">@if($previous)<a class="link-underline" href="{{ route('stories.show',$previous->slug) }}">← {{ $previous->title }}</a>@endif @if($next)<a class="link-underline" href="{{ route('stories.show',$next->slug) }}">{{ $next->title }} →</a>@endif</nav>@if($related->isNotEmpty())<section class="editorial-wrap section-space">
<p class="eyebrow mb-10">More wedding stories</p>
<div class="gallery-grid">@foreach($related as $relatedStory)<x-site.story-card :story="$relatedStory" />@endforeach</div>
</section>@endif @endif
@if(!$preview)
<x-site.testimonials :items="$testimonials??collect()" />
@endif
<x-site.cta />
</x-site.layout>
