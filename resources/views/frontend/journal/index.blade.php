<x-site.layout :title="app(App\Services\SiteContent::class)->text('journal', 'seo_title')" :description="app(App\Services\SiteContent::class)->text('journal', 'seo_description')" :canonical="route('journal',request()->only(['category','search','page']))">
<x-site.hero :eyebrow="app(App\Services\SiteContent::class)->text('journal', 'hero_eyebrow')" :title="app(App\Services\SiteContent::class)->text('journal', 'hero_title')" :intro="app(App\Services\SiteContent::class)->text('journal', 'hero_intro')" />
<section class="editorial-wrap section-space">
<form method="get" action="{{ route('journal') }}" class="journal-search mb-10" role="search"><label for="journal-search">Search the Journal</label><div class="flex flex-wrap gap-4 mt-3"><input id="journal-search" name="search" type="search" maxlength="200" value="{{ request('search') }}" placeholder="Photography, planning, inspiration…"><label class="sr-only" for="journal-category">Category</label><select id="journal-category" name="category"><option value="">All categories</option>
@foreach($categories as $category)<option value="{{ $category->slug }}" @selected(request('category')===$category->slug)>{{ $category->name }}</option>@endforeach
</select><button class="editorial-button">Search</button></div></form>
<nav class="flex flex-wrap gap-3 mb-12" aria-label="Journal categories"><a class="gallery-filter" href="{{ route('journal',request()->only('search')) }}" @if(!request('category')) aria-current="page" @endif>All articles</a>
@foreach($categories as $category)<a class="gallery-filter" href="{{ route('journal',[...request()->only('search'),'category'=>$category->slug]) }}" @if(request('category')===$category->slug) aria-current="page" @endif>{{ $category->name }}</a>@endforeach
</nav>
@if($articles->isNotEmpty())
@if($articles->currentPage()===1 && $articles->first()->featured)
<p class="eyebrow mb-8">Featured perspective</p><x-site.journal-card :article="$articles->first()" :featured="true" />
@if($articles->count()>1)<h2 class="editorial-heading mt-16 mb-10">From the Journal</h2>@endif
@endif
<div class="gallery-grid">
@foreach($articles as $article)
@if(!($loop->first && $articles->currentPage()===1 && $article->featured))<x-site.journal-card :article="$article" />@endif
@endforeach
</div>
@else
<div class="editorial-copy"><h2 class="editorial-heading">A little space.<br><em>For inspiration.</em></h2><p class="mt-6">{{ request()->filled('search')||request()->filled('category')?'No published articles match these selections. Try another search or browse all articles.':'Our first Journal articles will appear here after editorial review and approval.' }}</p><a class="link-underline inline-block mt-8" href="{{ route('journal') }}">Browse all articles</a></div>
@endif
<div class="mt-12">{{ $articles->links() }}</div>
<div class="mt-16 flex flex-wrap gap-8"><a class="link-underline" href="{{ route('services') }}">Explore our approach</a><a class="link-underline" href="{{ route('portfolio') }}">View the portfolio</a></div>
</section><x-site.cta />
</x-site.layout>
