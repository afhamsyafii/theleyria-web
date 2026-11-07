@php($tracking=app(App\Services\SiteContent::class)->analytics())
@if($tracking)
<div class="site-consent" x-data="trackingConsent({{ Illuminate\Support\Js::from($tracking) }})">
<button type="button" class="site-consent-button" @click="open=!open" :aria-expanded="open.toString()">Privacy choices</button>
<section x-cloak x-show="open" class="site-consent-panel" aria-label="Analytics privacy choices"><h2>Analytics is optional.</h2><p>We use essential storage to remember your choice. Optional analytics loads only after you allow it. <a href="/cookie-policy">Cookie Policy</a> · <a href="/privacy-policy">Privacy Policy</a></p><div class="flex flex-wrap gap-4 mt-5"><button type="button" class="site-consent-button" @click="choose(false)">Use essential only</button><button type="button" class="site-consent-button" @click="choose(true)">Allow analytics</button></div></section>
</div>
@endif
