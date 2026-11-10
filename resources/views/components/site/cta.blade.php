<section class="bg-sand">
<div class="editorial-wrap section-space text-center">
    <p class="eyebrow">{{ app(App\Services\SiteContent::class)->text('shared', 'section_1_p_1') }}</p>
    <h2 class="editorial-heading mt-6">{{ app(App\Services\SiteContent::class)->text('shared', 'section_1_h2_1') }} <em>{{ app(App\Services\SiteContent::class)->text('shared', 'section_1_em_1') }}</em>
</h2>
    <p class="editorial-copy mx-auto mt-6">{{ app(App\Services\SiteContent::class)->text('shared', 'section_1_p_2') }}</p>
    <a class="editorial-button mt-9" {{ app(App\Services\SiteContent::class)->internalLinkAttributes(app(App\Services\SiteContent::class)->text('shared','cta_path')) }}>{{ app(App\Services\SiteContent::class)->text('shared', 'section_1_a_1') }}</a>
</div>
</section>
