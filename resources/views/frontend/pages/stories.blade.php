<x-site.layout :title="app(App\Services\SiteContent::class)->text('stories', 'seo_title')" :description="app(App\Services\SiteContent::class)->text('stories', 'seo_description')">
<x-site.hero :eyebrow="app(App\Services\SiteContent::class)->text('stories', 'hero_eyebrow')" :title="app(App\Services\SiteContent::class)->text('stories', 'hero_title')" :intro="app(App\Services\SiteContent::class)->text('stories', 'hero_intro')" />
<section class="editorial-wrap section-space">
<nav class="flex flex-wrap gap-3 mb-10" aria-label="Filter wedding stories">
<a class="gallery-filter" href="{{ route('stories') }}" @if(!request('category')) aria-current="page" @endif>All stories</a>@foreach($categories as $category)<a class="gallery-filter" href="{{ route('stories',['category'=>$category->slug]) }}" @if(request('category')===$category->slug) aria-current="page" @endif>{{ $category->name }}</a>@endforeach</nav>
<div class="gallery-grid">@forelse($stories as $story)<x-site.story-card :story="$story" />@empty<div class="editorial-copy">
<h2 class="editorial-heading">Every celebration.<br>
<em>Its own rhythm.</em>
</h2>
<p class="mt-6">There are no published stories {{ request('category')?'in this category':'yet' }}. Our first wedding stories will appear here when client permission and editorial approval are complete.</p>
<a class="editorial-button mt-8" href="{{ route('portfolio') }}">Explore the portfolio</a>
</div>@endforelse</div>
<div class="mt-12">{{ $stories->links() }}</div>
</section>
<x-site.cta />
</x-site.layout>
