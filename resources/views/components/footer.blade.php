<footer class="bg-ink text-white">
    <div class="mx-auto max-w-[1400px] px-5 py-16 sm:px-8 sm:py-20 lg:px-12">
        <div class="grid gap-12 md:grid-cols-[1.4fr_1fr_1fr]">
            <div>
                <p class="font-display text-2xl tracking-[0.16em] uppercase">
                    {{ app(App\Services\SiteContent::class)->setting('business_name','The') }} <span class="italic">{{ ((app(App\Services\SiteContent::class)->values()['business_name']??'')==='')?'Leyria':'' }}</span>
                </p>
                <p class="mt-5 max-w-sm text-sm leading-relaxed text-white/60">
                    {{ app(App\Services\SiteContent::class)->setting('description', 'Your Story, beautifully remembered. Wedding photography and film for couples in Klunag, Johor and accross Malaysia.') }}
                </p>
                <div class="mt-7 flex items-center gap-5">
                    <x-site.social-links :icons="true" />
                </div>
            </div>

            <div class="Footer navigation">
                <p class="eyebrow text-ivory-50">Explore</p>
                <ul class="mt-6 space-y-3">
                    <li><a href="/portfolio" class="link-underline text-sm text-ivory-70 transition-colors hover:text-ivory">Portfolio</a></li>
                    <li><a href="/services" class="link-underline text-sm text-ivory-70 transition-colors hover:text-ivory">Services</a></li>
                    <li><a href="/about" class="link-underline text-sm text-ivory-70 transition-colors hover:text-ivory">About</a></li>
                    <li><a href="/stories" class="link-underline text-sm text-ivory-70 transition-colors hover:text-ivory">Stories</a></li>
                    <li><a href="/faq" class="link-underline text-sm text-ivory-70 transition-colors hover:text-ivory">FAQ</a></li>
                    <li><a href="/contact" class="link-underline text-sm text-ivory-70 transition-colors hover:text-ivory">Contact</a></li>
                </ul>
            </div>

            <div>
                <p class="eyebrow text-ivory-50">Studio</p>
                <ul class="mt-6 space-y-3 text-sm text-ivory-70">
                    @if(app(App\Services\SiteContent::class)->setting('address'))<li>
                        {{ app(App\Services\SiteContent::class)->setting('address') }}
                    </li>@endif
                    @if(app(App\Services\SiteContent::class)->setting('hours'))<li>{{ app(App\Services\SiteContent::class)->setting('hours') }} </li>@endif
                    @if(app(App\Services\SiteContent::class)->setting('email'))<li>
                        <a href="mailto:{{ app(App\Services\SiteContent::class)->setting('email') }}" class="link-underline">
                            {{ app(App\Services\SiteContent::class)->setting('email') }}
                        </a>
                    </li>@endif
                    @if(app(App\Services\SiteContent::class)->setting('phone'))<li class="text-ivory-50">{{ app(App\Services\SiteContent::class)->setting('phone') }}</li>@endif
                </ul>
            </div>
        </div>
        @foreach(app(App\Services\SiteContent::class)->legalPages() as $legal)<a class="link-underline text-sm text-ivory-70 mr-6" href="{{ url(config('website-content.'.$legal->key.'.path')) }}">{{ config('website-content.'.$legal->key.'.label') }}</a>@endforeach
        <div class="mt-14 flex flex-col gap-3 border-t border-ivory-20 pt-7 text-[0.7rem] tracking-[0.14em] uppercase text-ivory-50 sm:flex-row sm:items-center sm:justify-between">
            <p>
                © <script>document.write(new Date().getFullYear())</script> {{ app(App\Services\SiteContent::class)->setting('copyright') }}
            </p>
            <p>{{ app(App\Services\SiteContent::class)->setting('service_areas','Serving Kluang · Johor · Malaysia') }}</p>
        </div>
    </div>
</footer>