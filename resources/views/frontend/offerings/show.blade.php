
@php
$title=$offering->seo_title?:$offering->name;
$description=$offering->seo_description?:($offering->excerpt?:'Photography and cinematic storytelling by TheLeyria.');
$schema=['@context'=>'https://schema.org','@type'=>'Service','name'=>$offering->name,'serviceType'=>$offering->category?->name,'description'=>$description,'url'=>$offering->publicUrl(),'image'=>$offering->cover?->editorialUrl('large'),'provider'=>['@type'=>'Organization','name'=>'TheLeyria']];
if($offering->kind==='package' && $offering->price_mode==='exact' && $offering->base_price!==null) $schema['offers']=['@type'=>'Offer','price'=>$offering->base_price,'priceCurrency'=>$offering->currency,'url'=>$offering->publicUrl()];
@endphp
<x-site.layout :title="$title" :description="$description" :canonical="$offering->publicUrl()" :social-image="$offering->cover?->editorialUrl('large',$preview)" :noindex="$preview" :structured-data="$preview?null:$schema">
@if($preview)<p class="collection-preview" role="status">Private {{ $offering->kind }} preview · Saved version only. <a class="underline" href="{{ route('admin.offerings.edit',[$offering->kind,$offering]) }}">Return to editor</a></p>
@endif
<article>
<section class="page-hero bg-ink text-ivory"><div class="editorial-wrap">
<nav aria-label="Breadcrumb" class="text-ivory-70 text-sm"><a href="{{ route($offering->kind.'s') }}">{{ $offering->kind==='package'?'Wedding Packages':'Services' }}</a> / {{ $offering->name }}</nav>
<p class="eyebrow mt-8 text-ivory-70">{{ $offering->category?->name }}
@if($offering->featured) · Featured
@endif</p>
<h1>{{ $offering->name }}</h1><p class="hero-intro">{{ $offering->excerpt }}</p>
</div></section>
@if($offering->cover)<figure class="collection-cover bg-ink"><img src="{{ $offering->cover->editorialUrl('large',$preview) }}" srcset="{{ $offering->cover->editorialSrcset($preview) }}" sizes="100vw" width="{{ $offering->cover->width }}" height="{{ $offering->cover->height }}" alt="{{ $offering->cover->alt_text }}" fetchpriority="high"></figure>
@endif
<section class="editorial-wrap section-space editorial-split">
<div><p class="eyebrow">A personal approach</p><h2 class="editorial-heading mt-6">The details.<br><em>The feeling.</em></h2>
@if($offering->kind==='package')
@if($offering->most_popular)<p class="eyebrow mt-8">Most popular</p>
@endif
@if($offering->priceLabel())<p class="offering-price mt-8">{{ $offering->priceLabel() }}</p>
@endif
<dl class="offering-details mt-8">
@if($offering->coverage_duration)<dt>Coverage</dt><dd>{{ $offering->coverage_duration }}</dd>
@endif
@if($offering->photographer_count!==null)<dt>Photographers</dt><dd>{{ $offering->photographer_count }}</dd>
@endif
@if($offering->cinematographer_count!==null)<dt>Cinematographers</dt><dd>{{ $offering->cinematographer_count }}</dd>
@endif
</dl>
@endif
@if(!$preview)<a class="editorial-button mt-10" href="{{ route('contact',[$offering->kind.'_id'=>$offering->id]) }}">{{ $offering->kind==='package'?'Request quotation':'Enquire about this service' }}</a>
@endif
</div>
<div class="editorial-copy">
@foreach(preg_split('/\R\s*\R/',$offering->description??'') as $paragraph)<p class="mb-6 whitespace-pre-line">{{ $paragraph }}</p>
@endforeach
@foreach(['features'=>'Key features','inclusions'=>"What’s included",'deliverables'=>'Deliverables','exclusions'=>'Exclusions'] as $group=>$heading)
@if($offering->items($group)->isNotEmpty())<h2 class="text-3xl mt-10 mb-6">{{ $heading }}</h2><ul class="space-y-4">
@foreach($offering->items($group) as $label)<li class="border-b border-border pb-4">{{ $label }}</li>
@endforeach</ul>
@endif
@endforeach
@if($offering->notes)<h2 class="text-3xl mt-10 mb-6">A note from the studio</h2><p class="whitespace-pre-line">{{ $offering->notes }}</p>
@endif
<p class="mt-10">Your enquiry does not reserve a date. Coverage, optional additions and final terms are confirmed personally in writing.</p>
</div></section>
@if($offering->images->isNotEmpty())<section class="editorial-wrap section-space" x-data="portfolioGallery" aria-label="Supporting photography"><div class="collection-gallery">
@foreach($offering->images as $image)<x-site.story-image :image="$image->media" :caption="$image->caption" :preview="$preview" :index="$loop->index" />
@endforeach
</div><x-site.portfolio-lightbox /></section>
@endif
@if($offering->kind==='package' && $addons->isNotEmpty())<section class="editorial-wrap section-space"><p class="eyebrow">Consider your day</p><h2 class="editorial-heading mt-6">Optional additions.</h2><p class="editorial-copy mt-6">Discuss these additions with the studio. Each currency amount is independent; no total is calculated here.</p><div class="offering-addons mt-12">
@foreach($addons as $addon)<article class="border-t border-border py-8"><h3 class="text-3xl">{{ $addon->name }}</h3><p class="editorial-copy mt-4 whitespace-pre-line">{{ $addon->description }}</p>
@if($addon->priceLabel())<p class="offering-price mt-5">{{ $addon->priceLabel() }}</p>
@endif</article>
@endforeach
</div></section>
@endif
</article>
@if(!$preview)
@foreach(['services'=>$services,'packages'=>$packages] as $relation=>$relatedItems)
@if($relatedItems->isNotEmpty())<section class="editorial-wrap section-space"><h2 class="editorial-heading mb-12">{{ $relation==='services'?'Related services.':'Considered collections.' }}</h2><div class="gallery-grid">
@foreach($relatedItems as $item)<x-site.offering-card :offering="$item" />
@endforeach</div></section>
@endif
@endforeach
@if($portfolios->isNotEmpty())<section class="editorial-wrap section-space"><p class="eyebrow mb-12">Selected portfolio examples</p><div class="gallery-grid">
@foreach($portfolios as $collection)<x-site.portfolio-card :collection="$collection" />
@endforeach</div></section>
@endif
@if($stories->isNotEmpty())<section class="editorial-wrap section-space"><p class="eyebrow mb-12">Related wedding stories</p><div class="gallery-grid">
@foreach($stories as $story)<x-site.story-card :story="$story" />
@endforeach</div></section>
@endif
<p class="editorial-wrap pb-12"><a class="link-underline" href="{{ route('faq') }}">Questions before you enquire</a></p>
<x-site.related-faqs :faqs="$faqs" />
<x-site.testimonials :items="$testimonials" />
<x-site.cta />
@endif
</x-site.layout>
