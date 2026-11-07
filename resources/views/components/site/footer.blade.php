<footer class="bg-ink text-ivory">
<div class="editorial-wrap section-space">
    <div class="grid gap-12 md:grid-cols-2">
<div>
<p class="font-display text-3xl uppercase tracking-widest">{{ app(App\Services\SiteContent::class)->setting('business_name','The') }} <em>{{ ((app(App\Services\SiteContent::class)->values()['business_name']??'')==='')?'Leyria':'' }}</em>
</p>
<p class="mt-5 max-w-sm text-ivory-70">{{ app(App\Services\SiteContent::class)->setting('tagline','Wedding photography & cinematic films.') }}<br>{{ app(App\Services\SiteContent::class)->setting('location') }} · {{ app(App\Services\SiteContent::class)->setting('service_areas') }}</p>
</div>
    <nav aria-label="Footer" class="grid grid-cols-2 gap-4">
    @foreach (['about' => 'About', 'portfolio' => 'Portfolio', 'stories' => 'Wedding Stories', 'services' => 'Services', 'packages' => 'Packages', 'experience' => 'Experience', 'journal' => 'Journal', 'faq' => 'FAQ', 'contact' => 'Contact'] as $route => $label)
        <a class="link-underline w-fit" href="{{ route($route) }}">{{ $label }}</a>
    @endforeach
    @foreach(app(App\Services\SiteContent::class)->legalPages() as $legal)<a class="link-underline w-fit" href="{{ url(config('website-content.'.$legal->key.'.path')) }}">{{ config('website-content.'.$legal->key.'.label') }}</a>@endforeach
    </nav>
</div>
<x-site.contact-details :dark="true" />
<x-site.social-links />
<p class="mt-14 border-t border-ivory-20 pt-7 text-xs tracking-widest">© {{ date('Y') }} {{ app(App\Services\SiteContent::class)->setting('copyright') }}</p>
</div>
</footer>
