@props(['url','poster'=>null,'caption'=>null,'preview'=>false])
@php($film=App\Services\StoryVideo::parse($url))
@if($film)<figure class="story-film" x-data="{loaded:false}">
<div class="film-frame">@if($poster)<img x-show="!loaded" src="{{ $poster->editorialUrl('large',$preview) }}" alt="{{ $poster->alt_text }}" width="{{ $poster->width }}" height="{{ $poster->height }}" loading="lazy">@endif<template x-if="loaded">
<iframe src="{{ $film['embed'] }}" title="Wedding film on {{ $film['provider'] }}" loading="lazy" allow="fullscreen; picture-in-picture" sandbox="allow-scripts allow-same-origin allow-presentation" referrerpolicy="no-referrer" allowfullscreen>
</iframe>
</template>
<div x-show="!loaded" class="film-consent">
<p>Loading this film connects to {{ $film['provider'] }}. Its privacy policy applies.</p>
<button type="button" class="editorial-button mt-4" @click="loaded=true">Load film from {{ $film['provider'] }}</button>
</div>
</div>@if($caption)<figcaption class="editorial-copy mt-4">{{ $caption }}</figcaption>@endif</figure>@endif
