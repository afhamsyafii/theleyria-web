<x-site.layout :title="app(App\Services\SiteContent::class)->text('experience', 'seo_title')" :description="app(App\Services\SiteContent::class)->text('experience', 'seo_description')">
<x-site.hero :eyebrow="app(App\Services\SiteContent::class)->text('experience', 'hero_eyebrow')" :title="app(App\Services\SiteContent::class)->text('experience', 'hero_title')" :intro="app(App\Services\SiteContent::class)->text('experience', 'hero_intro')" />
<section class="editorial-wrap section-space">
<p class="editorial-copy mb-12">{{ app(App\Services\SiteContent::class)->text('experience', 'section_1_p_1') }}</p>
<ol>@foreach([[app(App\Services\SiteContent::class)->text('experience', 'fixed_item_1_title'), app(App\Services\SiteContent::class)->text('experience', 'fixed_item_1_description')], [app(App\Services\SiteContent::class)->text('experience', 'fixed_item_2_title'), app(App\Services\SiteContent::class)->text('experience', 'fixed_item_2_description')], [app(App\Services\SiteContent::class)->text('experience', 'fixed_item_3_title'), app(App\Services\SiteContent::class)->text('experience', 'fixed_item_3_description')], [app(App\Services\SiteContent::class)->text('experience', 'fixed_item_4_title'), app(App\Services\SiteContent::class)->text('experience', 'fixed_item_4_description')], [app(App\Services\SiteContent::class)->text('experience', 'fixed_item_5_title'), app(App\Services\SiteContent::class)->text('experience', 'fixed_item_5_description')], [app(App\Services\SiteContent::class)->text('experience', 'fixed_item_6_title'), app(App\Services\SiteContent::class)->text('experience', 'fixed_item_6_description')], [app(App\Services\SiteContent::class)->text('experience', 'fixed_item_7_title'), app(App\Services\SiteContent::class)->text('experience', 'fixed_item_7_description')], [app(App\Services\SiteContent::class)->text('experience', 'fixed_item_8_title'), app(App\Services\SiteContent::class)->text('experience', 'fixed_item_8_description')]] as [$heading, $copy])<li class="editorial-split border-t border-border py-9">
<h2 class="text-3xl">
<span class="eyebrow mr-6">0{{ $loop->iteration }}</span>{{ $heading }}</h2>
<p class="editorial-copy">{{ $copy }}</p>
</li>@endforeach</ol>
</section>
<x-site.cta />
</x-site.layout>
