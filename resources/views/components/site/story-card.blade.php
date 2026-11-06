@props(['story'])
<article class="gallery-frame collection-card story-card">
<a href="{{ route('stories.show',$story->slug) }}">
<img class="gallery-photo" src="{{ $story->cover->editorialUrl('medium') }}" srcset="{{ $story->cover->editorialSrcset() }}" sizes="(max-width:640px) 100vw, (max-width:1024px) 50vw, 33vw" width="{{ $story->cover->width }}" height="{{ $story->cover->height }}" alt="{{ $story->cover->alt_text }}" loading="lazy">
<p class="eyebrow mt-5">{{ $story->category->name }} @if($story->featured) · Featured @endif</p>
<h2 class="mt-4 text-3xl">{{ $story->title }}</h2>
</a>
<p class="editorial-copy mt-4">{{ $story->excerpt }}</p>@if($story->show_venue)<p class="editorial-copy mt-3">{{ $story->venue }}</p>@endif @if($story->show_location)<p class="eyebrow mt-3">{{ $story->location }}</p>@endif</article>
