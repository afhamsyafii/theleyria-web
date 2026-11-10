@props(['article','featured'=>false])
<article class="gallery-frame journal-card {{ $featured?'journal-featured':'' }}">
<a href="{{ $article->publicUrl() }}" aria-label="Read article: {{ $article->title }}"><img class="journal-card-photo" src="{{ $article->cover->editorialUrl('medium') }}" srcset="{{ $article->cover->editorialSrcset() }}" sizes="{{ $featured?'(max-width:768px) 100vw, 65vw':'(max-width:640px) 100vw, (max-width:1024px) 50vw, 33vw' }}" width="{{ $article->cover->width }}" height="{{ $article->cover->height }}" alt="{{ $article->cover->alt_text }}" loading="lazy"></a>
<div class="journal-card-copy"><p class="eyebrow mt-6">{{ $article->category->name }}
@if($article->featured) · Featured @endif
</p><h2 class="mt-4 text-3xl"><a href="{{ $article->publicUrl() }}">{{ $article->title }}</a></h2><p class="editorial-copy mt-5">{{ $article->excerpt }}</p><p class="text-sm mt-6">{{ $article->publicAuthor() }} · <time datetime="{{ $article->published_at->toAtomString() }}">{{ $article->published_at->timezone('Asia/Kuala_Lumpur')->format('d F Y') }}</time> · {{ $article->reading_minutes }} min read</p><a class="link-underline inline-block mt-6" href="{{ $article->publicUrl() }}" aria-label="Read article: {{ $article->title }}">Read article</a></div>
</article>
