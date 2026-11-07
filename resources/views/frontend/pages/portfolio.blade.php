<x-site.layout :title="app(App\Services\SiteContent::class)->text('portfolio', 'seo_title')" :description="app(App\Services\SiteContent::class)->text('portfolio', 'seo_description')">
<x-site.hero :eyebrow="app(App\Services\SiteContent::class)->text('portfolio', 'hero_eyebrow')" :title="app(App\Services\SiteContent::class)->text('portfolio', 'hero_title')" :intro="app(App\Services\SiteContent::class)->text('portfolio', 'hero_intro')" />
<section class="editorial-wrap section-space">
<nav class="flex flex-wrap gap-3 mb-10" aria-label="Filter collections">
<a class="gallery-filter" href="{{ route('portfolio') }}" @if(!request('category')) aria-current="page" @endif>All collections</a>@foreach($categories as $category)<a class="gallery-filter" href="{{ route('portfolio',['category'=>$category->slug]) }}" @if(request('category')===$category->slug) aria-current="page" @endif>{{ $category->name }}</a>@endforeach</nav>
<div class="gallery-grid">@forelse($collections as $collection)<x-site.portfolio-card :collection="$collection" />@empty<div class="editorial-copy">
<h2 class="editorial-heading">Stories in the making.</h2>
<p class="mt-6">No published collections {{ request('category') ? 'match this category' : 'are available yet' }}. Approved photographs and collections will appear here when the studio publishes them.</p>
<a class="link-underline inline-block mt-6" href="{{ route('contact') }}">Talk to us about your celebration</a>
</div>@endforelse</div>
<div class="mt-12">{{ $collections->links() }}</div>
</section>
<x-site.cta />
</x-site.layout>
