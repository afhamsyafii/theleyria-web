@php
$title=$article->seo_title?:$article->title;
$description=$article->seo_description?:($article->excerpt?:'From TheLeyria Journal.');
$image=$article->socialImage?:$article->cover;
$media=$article->attachments->mapWithKeys(fn($attachment)=>[$attachment->media_asset_id=>$attachment->media]);
$schema=['@context'=>'https://schema.org','@type'=>'BlogPosting','headline'=>$article->title,'description'=>$description,'url'=>$article->publicUrl(),'mainEntityOfPage'=>$article->publicUrl(),'author'=>['@type'=>$article->author_approved&&$article->public_author&&$article->public_author!=='TheLeyria'?'Person':'Organization','name'=>$article->publicAuthor()],'publisher'=>['@type'=>'Organization','name'=>'TheLeyria'],'datePublished'=>$article->published_at?->toAtomString(),'dateModified'=>$article->updated_at->toAtomString(),'image'=>$image?->editorialUrl('large')];
@endphp
<x-site.layout :title="$title" :description="$description" :canonical="$article->publicUrl()" :social-image="$image?->editorialUrl('large',$preview)" :noindex="$preview" :structured-data="$preview?null:$schema" social-type="article">
@if($preview)<p class="collection-preview" role="status">Private article preview · Not a publication link. <a class="underline" href="{{ route('admin.journal.edit',$article) }}">Return to article editor</a></p>@endif
<article>
<section class="page-hero bg-ink text-ivory"><div class="editorial-wrap"><nav aria-label="Breadcrumb" class="text-ivory-70 text-sm"><a href="{{ route('journal') }}">Journal</a> / {{ $article->title }}</nav><p class="eyebrow text-ivory-70 mt-8">{{ $article->category?->name }}</p><h1>{{ $article->title }}</h1>
@if($article->subtitle||$article->excerpt)<p class="hero-intro">{{ $article->subtitle?:$article->excerpt }}</p>@endif
<p class="text-ivory-70 mt-6">{{ $article->publicAuthor() }}
@if($article->published_at) · <time datetime="{{ $article->published_at->toAtomString() }}">{{ $article->published_at->timezone('Asia/Kuala_Lumpur')->format('d F Y') }}</time>@endif
 · {{ $article->reading_minutes }} min read</p></div></section>
@if($article->cover)<figure class="collection-cover bg-ink"><img src="{{ $article->cover->editorialUrl('large',$preview) }}" srcset="{{ $article->cover->editorialSrcset($preview) }}" sizes="100vw" width="{{ $article->cover->width }}" height="{{ $article->cover->height }}" alt="{{ $article->cover->alt_text }}" fetchpriority="high"></figure>@endif
<section class="editorial-wrap section-space" x-data="portfolioGallery"><div class="story-blocks">
@php($index=0)
@foreach($article->blocks as $block)
<x-site.journal-block :block="$block" :media="$media" :relations="$article->contentRelations" :preview="$preview" :start="$index" />
@php($index+=count($block->data['images']??[]))
@endforeach
</div><x-site.portfolio-lightbox /></section>
@if($article->author_approved && $article->public_author && $article->author_bio)<aside class="editorial-wrap pb-16"><div class="editorial-copy"><p class="eyebrow">About {{ $article->publicAuthor() }}</p><p class="mt-6 whitespace-pre-line">{{ $article->author_bio }}</p></div></aside>@endif
</article>
@php($targets=$article->contentRelations->filter(fn($r)=>str_starts_with($r->slot,'related-')&&$r->target()))
@if($targets->isNotEmpty())<section class="editorial-wrap section-space"><p class="eyebrow mb-10">Continue exploring</p><div class="gallery-grid">
@foreach($targets as $relation)
@php($target=$relation->target())
@if(in_array($relation->kind,['service','package']))<x-site.offering-card :offering="$target" />
@elseif($relation->kind==='portfolio')<x-site.portfolio-card :collection="$target" />
@elseif($relation->kind==='story')<x-site.story-card :story="$target" />
@else<x-site.journal-card :article="$target" />@endif
@endforeach
</div></section>@endif
@if(!$preview)
<nav class="editorial-wrap pb-16 flex flex-wrap gap-8 justify-between" aria-label="Adjacent articles">
@if($previous)<a class="link-underline" href="{{ $previous->publicUrl() }}">← {{ $previous->title }}</a>@endif
@if($next)<a class="link-underline" href="{{ $next->publicUrl() }}">{{ $next->title }} →</a>@endif
</nav>
@if($related->isNotEmpty())<section class="editorial-wrap section-space"><p class="eyebrow mb-10">More from the Journal</p><div class="gallery-grid">
@foreach($related as $relatedArticle)<x-site.journal-card :article="$relatedArticle" />@endforeach
</div></section>@endif
@endif
<x-site.cta />
</x-site.layout>
