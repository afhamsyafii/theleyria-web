@props(['collection'])
<article class="gallery-frame collection-card">
<a href="{{ route('portfolio.show',$collection->slug) }}">
<img class="gallery-photo" src="{{ $collection->cover->portfolioUrl('medium') }}" srcset="{{ $collection->cover->portfolioSrcset() }}" sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw" width="{{ $collection->cover->width }}" height="{{ $collection->cover->height }}" alt="{{ $collection->cover->alt_text }}" loading="lazy">
<p class="eyebrow mt-5">{{ $collection->category->name }} @if($collection->featured) · Featured @endif</p>
<h2 class="mt-4 text-3xl">{{ $collection->title }}</h2>
</a>
<p class="editorial-copy mt-4">{{ $collection->description }}</p>
</article>
