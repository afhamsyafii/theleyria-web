<x-site.layout :title="app(App\Services\SiteContent::class)->text('faq', 'seo_title')" :description="app(App\Services\SiteContent::class)->text('faq', 'seo_description')" :canonical="route('faq')">
<x-site.hero :eyebrow="app(App\Services\SiteContent::class)->text('faq', 'hero_eyebrow')" :title="app(App\Services\SiteContent::class)->text('faq', 'hero_title')" :intro="app(App\Services\SiteContent::class)->text('faq', 'hero_intro')" />
<section class="editorial-wrap section-space" x-data="faqSearch({ search: {{ Illuminate\Support\Js::from($search) }}, category: {{ Illuminate\Support\Js::from($category) }}, total: {{ $faqs->total() }}, url: {{ Illuminate\Support\Js::from(route('faq')) }} })">
<form method="get" action="{{ route('faq') }}" @submit.prevent="load()">
<label for="faq-search" class="eyebrow">Find an answer</label>
<input id="faq-search" name="q" class="editorial-input mt-4 mb-6" type="search" placeholder="Search questions, answers or categories" maxlength="200" x-model="search" @input.debounce.250ms="load()" value="{{ $search }}" aria-controls="faq-results">
<input name="category" type="hidden" value="{{ $category }}" :value="category"><button class="editorial-button mb-10" type="submit">Search questions</button>
</form>
<nav class="flex flex-wrap gap-3 mb-10" aria-label="FAQ categories">
<a class="gallery-filter" href="{{ route('faq',['q'=>$search]) }}" @click.prevent="category='';load()" :aria-current="category===''?'page':null">All questions</a>
@foreach($categories as $group)
<a class="gallery-filter" href="{{ route('faq',['category'=>$group->slug,'q'=>$search]) }}" @click.prevent="category={{ Illuminate\Support\Js::from($group->slug) }};load()" :aria-current="category==={{ Illuminate\Support\Js::from($group->slug) }}?'page':null">{{ $group->name }}</a>
@endforeach
</nav>
<p x-cloak x-show="loading" role="status" class="editorial-copy mb-6">Loading answers…</p>
<p x-cloak x-show="failed" role="alert" class="editorial-copy mb-6">Answers could not be refreshed. <a class="underline" :href="'{{ route('faq') }}?'+new URLSearchParams({q:search,category}).toString()">Open the search results</a> to try again.</p>
<div id="faq-results" x-ref="results" @click="paginate($event)" :aria-busy="loading.toString()">
@include('frontend.community.faq-results')
</div>
<p class="editorial-copy mt-8" role="status" aria-live="polite" x-cloak x-show="!loading && total>0" x-text="total+' published '+(total===1?'answer':'answers')"></p>
</section>
<x-site.cta />
</x-site.layout>
