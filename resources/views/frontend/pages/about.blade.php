<x-site.layout :title="app(App\Services\SiteContent::class)->text('about', 'seo_title')" :description="app(App\Services\SiteContent::class)->text('about', 'seo_description')">
<x-site.hero :eyebrow="app(App\Services\SiteContent::class)->text('about', 'hero_eyebrow')" :title="app(App\Services\SiteContent::class)->text('about', 'hero_title')" :intro="app(App\Services\SiteContent::class)->text('about', 'hero_intro')" />
<section class="editorial-wrap section-space editorial-split">
<div>
<p class="eyebrow">{{ app(App\Services\SiteContent::class)->text('about', 'section_1_p_1') }}</p>
<h2 class="editorial-heading mt-6">{{ app(App\Services\SiteContent::class)->text('about', 'section_1_h2_1') }}<br>
<em>{{ app(App\Services\SiteContent::class)->text('about', 'section_1_em_1') }}</em>
</h2>
</div>
<div class="editorial-copy">
<p>{{ app(App\Services\SiteContent::class)->text('about', 'section_1_p_2') }}</p>
<p class="mt-6">{{ app(App\Services\SiteContent::class)->text('about', 'section_1_p_3') }}</p>
</div>
</section>
<section class="bg-sand">
<div class="editorial-wrap section-space">
<p class="eyebrow">{{ app(App\Services\SiteContent::class)->text('about', 'section_2_p_1') }}</p>
<div class="mt-10 grid gap-12 md:grid-cols-3">@foreach ([[app(App\Services\SiteContent::class)->text('about', 'fixed_item_1_title'), app(App\Services\SiteContent::class)->text('about', 'fixed_item_1_description')], [app(App\Services\SiteContent::class)->text('about', 'fixed_item_2_title'), app(App\Services\SiteContent::class)->text('about', 'fixed_item_2_description')], [app(App\Services\SiteContent::class)->text('about', 'fixed_item_3_title'), app(App\Services\SiteContent::class)->text('about', 'fixed_item_3_description')]] as [$heading, $copy])<div class="border-t border-border pt-6">
<h2 class="text-3xl">{{ $heading }}</h2>
<p class="editorial-copy mt-5">{{ $copy }}</p>
</div>@endforeach</div>
</div>
</section>
<section class="editorial-wrap section-space">
    <p class="eyebrow">{{ app(App\Services\SiteContent::class)->text('about', 'section_3_p_1') }}</p>
    <h2 class="editorial-heading mt-6">{{ app(App\Services\SiteContent::class)->text('about', 'section_3_h2_1') }} <em>{{ app(App\Services\SiteContent::class)->text('about', 'section_3_em_1') }}</em>
    </h2>
    <p class="editorial-copy mt-6">{{ app(App\Services\SiteContent::class)->text('about', 'section_3_p_2') }}</p>
    @php($crew=app(App\Services\SiteContent::class)->pageImage('about','crew_image_id'))
    @if($crew)<img class="gallery-photo crew-lineup mt-10" src="{{ $crew->editorialUrl('large', app(App\Services\SiteContent::class)->isPreview()) }}" srcset="{{ $crew->editorialSrcset(app(App\Services\SiteContent::class)->isPreview()) }}" sizes="(min-width:1500px) 1404px, (min-width:1024px) calc(100vw - 96px), (min-width:640px) calc(100vw - 64px), calc(100vw - 40px)" width="{{ $crew->width }}" height="{{ $crew->height }}" alt="{{ $crew->alt_text }}" loading="lazy" decoding="async">@endif

    
</section>
<x-site.testimonials :items="$testimonials" :empty="true" />
<x-site.cta />
</x-site.layout>
