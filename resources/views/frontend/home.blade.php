<x-front-layout>
    @php($homeLinks=app(App\Services\SiteContent::class))
    <x-header />
    <main>
        
        <section class="relative isolate flex min-h-[100svh] flex-col justify-end overflow-hidden bg-ink">
            <div class="absolute inset-0 -z-20">
                <x-site.home-image src="https://images.unsplash.com/photo-1519741497674-611481863552" alt="" class="h-full w-full object-cover object-center"  sizes="max(100vw, 150svh)" :hero="true" />
            </div>
            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-black/80 via-black/30 to-black/10"></div>
            <div class="absolute inset-x-0 bottom-0 -z-10 h-1/2 bg-gradient-to-t from-black/40 to-transparent" ></div>

            <div class="relative mx-auto w-full max-w-[1500px] px-5 pb-14 sm:px-8 sm:pb-20 lg:px-12 lg:pb-24">
                <div class="max-w-3xl">
                    <p class="fade-up text-[10px] font-[300] uppercase tracking-[0.3em] text-ivory-70 sm:tracking-[0.34em]">
                        {{ app(App\Services\SiteContent::class)->text('home', 'hero_p_1') }} {{ app(App\Services\SiteContent::class)->text('home', 'hero_p_2') }} {{ app(App\Services\SiteContent::class)->text('home', 'hero_p_3') }}
                    </p>
                    <h1 
                    class="fade-up fade-up-1 mt-6 font-display text-[2.5rem] font-normal leading-[1.04] tracking-[-0.02em] text-ivory sm:mt-7 sm:text-6xl lg:text-[4.75rem]">
                        {{ app(App\Services\SiteContent::class)->text('home', 'hero_h1_1') }} <br> <span class="italic">{{ app(App\Services\SiteContent::class)->text('home', 'hero_span_1') }}</span> {{ app(App\Services\SiteContent::class)->text('home', 'hero_h1_2') }}
                    </h1>
                    <p class="fade-up fade-up-2 mt-7 max-w-xl text-sm font-[300] leading-7 text-ivory-70 sm:mt-8 sm:text-[0.975rem]">
                        {{ app(App\Services\SiteContent::class)->text('home', 'hero_p_4') }}
                    </p>
                    <div class="fade-up fade-up-3 mt-11 flex flex-col gap-3 sm:flex-row">
                        <a {{ $homeLinks->internalLinkAttributes($homeLinks->text('home', 'cta_1_path')) }} class="inline-flex h-12 items-center justify-center bg-white px-8 text-[11px] font-normal uppercase tracking-[0.22em] text-black transition-all duration-500 ease-out hover:bg-[#e8dfd2] focus:outline-none focus:ring-2 focus:ring-white/50 sm:px-9">
                            {{ app(App\Services\SiteContent::class)->text('home', 'hero_a_1') }}
                        </a>
                        <a {{ $homeLinks->internalLinkAttributes($homeLinks->text('home', 'cta_2_path')) }} class="inline-flex h-12 items-center justify-center border border-ivory-50 bg-ivory-10 px-8 text-[11px] font-normal uppercase tracking-[0.22em] text-white backdrop-blur-sm transition-all duration-500 ease-out hover:border-white hover:bg-white hover:text-black focus:outline-none focus:ring-2 focus:ring-white/50 sm:px-9">
                            {{ app(App\Services\SiteContent::class)->text('home', 'hero_a_2') }}
                        </a>
                    </div>
                </div>

                <div class="mt-14 hidden items-end justify-between border-t border-white/15 pt-6 lg:flex">
                    <p class="max-w-xs text-[10px] font-normal uppercase leading-relaxed tracking-[0.16em] text-ivory-50">
                        {{ app(App\Services\SiteContent::class)->text('home', 'hero_p_5') }}
                    </p>
                    <a {{ $homeLinks->whatsappLinkAttributes() }} target="_blank" rel="noopener noreferrer" class="link-underline text-[10px] tracking-[0.2em] uppercase text-ivory-70 hover:text-ivory transition-colors">
                        {{ app(App\Services\SiteContent::class)->text('home', 'hero_a_3') }}
                    </a>
                </div>
            </div>

            <span
                aria-hidden="true"
                class="pointer-events-none absolute bottom-6 left-1/2 hidden h-14 w-px -translate-x-1/2 bg-gradient-to-b from-white/0 via-white/40 to-white/0 lg:block"
            ></span>
        </section>

        <section class="border-b border-gray-200 bg-ivory">
            <div class="mx-auto grid max-w-[1500px] gap-8 px-5 py-14 sm:grid-cols-3 sm:px-8 lg:px-12">
                <div class="text-center sm:text-left">
                    <p class="text-[0.6875rem] font-[400] uppercase tracking-[0.2em] text-gray-500">
                        {{ app(App\Services\SiteContent::class)->text('home', 'at_a_glance_p_1') }}
                    </p>
                    <p class="mt-3 font-display text-xl text-ink">
                        {{ app(App\Services\SiteContent::class)->text('home', 'at_a_glance_p_2') }}
                    </p>
                </div>

                <div class="text-center sm:text-left">
                    <p class="text-[0.6875rem] font-[400] uppercase tracking-[0.2em] text-gray-500">
                        {{ app(App\Services\SiteContent::class)->text('home', 'at_a_glance_p_3') }}
                    </p>
                    <p class="mt-3 font-display text-xl text-ink">
                        {{ app(App\Services\SiteContent::class)->text('home', 'at_a_glance_p_4') }} &amp; {{ app(App\Services\SiteContent::class)->text('home', 'at_a_glance_p_5') }}
                    </p>
                </div>

                <div class="text-center sm:text-left">
                    <p class="text-[0.6875rem] font-[400] uppercase tracking-[0.2em] text-gray-500">
                        {{ app(App\Services\SiteContent::class)->text('home', 'at_a_glance_p_6') }}
                    </p>
                    <p class="mt-3 font-display text-xl text-ink">
                        {{ app(App\Services\SiteContent::class)->text('home', 'at_a_glance_p_7') }}
                    </p>
                </div>
            </div>
        </section>

        <section class="bg-sand">
            <div class="mx-auto max-w-[1500px] px-5 py-20 sm:px-8 sm:py-28 lg:px-12 lg:py-32">
                <div class="grid items-center gap-14 lg:grid-cols-[1.05fr_1fr] lg:gap-20">
                    <div class="relative ">
                        <div class="group relative aspect-[4/5] overflow-hidden bg-gray-200">
                            <x-site.home-image
                                src="https://images.unsplash.com/photo-1519741497674-611481863552"
                                alt="Wedding photography by TheLeyria"
                                class="h-full w-full object-cover transition-transform duration-1000 ease-out group-hover:scale-[1.03]"
                             sizes="(min-width: 1500px) 1214px, (min-width: 1024px) calc((100vw - 176px) * 0.9604), (min-width: 640px) calc((100vw - 64px) * 1.875), calc((100vw - 40px) * 1.875)" />
                        </div>
                        <div class="group absolute -bottom-10 -right-4 hidden aspect-square w-44 overflow-hidden border-8 border-[#e9e1d5] bg-gray-200 lg:block xl:w-56">
                            <x-site.home-image
                                src="https://images.unsplash.com/photo-1519741497674-611481863552"
                                alt=""
                                class="h-full w-full object-cover transition-transform duration-1000 ease-out group-hover:scale-[1.05]"
                             sizes="(min-width: 1280px) 312px, 240px" />
                        </div>
                    </div>
                    <div>
                        <div class="" data-aos="fade-up" data-aos-duration="1000">
                            <p class="text-[10px] font-normal uppercase tracking-[0.28em] text-[#4d3e27] sm:text-[11px]">
                                {{ app(App\Services\SiteContent::class)->text('home', 'philosophy_p_1') }}
                            </p>
                            <h2 class="mt-5 font-display text-[2.1rem] font-normal leading-[1.12] text-[#1f1f1f] sm:mt-6 sm:text-4xl lg:text-[3rem]">
                                {{ app(App\Services\SiteContent::class)->text('home', 'philosophy_h2_1') }}<br>{{ app(App\Services\SiteContent::class)->text('home', 'philosophy_h2_2') }}<span class="italic">{{ app(App\Services\SiteContent::class)->text('home', 'philosophy_span_1') }}</span>{{ app(App\Services\SiteContent::class)->text('home', 'philosophy_h2_3') }}
                            </h2>
                            <p class="mt-6 max-w-xl text-sm leading-7 text-gray-600 sm:mt-7 sm:text-[0.975rem]">
                                {{ app(App\Services\SiteContent::class)->text('home', 'philosophy_p_2') }}
                            </p>
                        </div>
                        <dl class="mt-10 space-y-7 border-t border-[#cfc5b7] pt-8 sm:mt-12 sm:space-y-8 sm:pt-10">
                            <div data-aos="fade-up" data-aos-duration="1000" class=" grid gap-2 sm:grid-cols-[9rem_1fr] sm:gap-6">
                                <dt class="text-[10px] font-normal uppercase tracking-[0.24em] text-[#1f1f1f] sm:text-[0.68rem]">
                                    Candid
                                </dt>
                                <dd class="text-sm leading-7 text-gray-600">
                                    No shot lists performed for the camera. We stay at
                                    the edge of the room and photograph what actually
                                    happens.
                                </dd>
                            </div>
                            <div data-aos="fade-up" data-aos-duration="1000" class=" grid gap-2 sm:grid-cols-[9rem_1fr] sm:gap-6">
                                <dt class="text-[10px] font-normal uppercase tracking-[0.24em] text-[#1f1f1f] sm:text-[0.68rem]">
                                    Emotional
                                </dt>
                                <dd class="text-sm leading-7 text-gray-600">
                                    A mother's hand, a brother's laugh, the pause before
                                    the akad. These are the frames couples return to
                                    years later.
                                </dd>
                            </div>
                            <div data-aos="fade-up" data-aos-duration="1000" class=" grid gap-2 sm:grid-cols-[9rem_1fr] sm:gap-6">
                                <dt class="text-[10px] font-normal uppercase tracking-[0.24em] text-[#1f1f1f] sm:text-[0.68rem]">
                                    Intimate
                                </dt>
                                <dd class="text-sm leading-7 text-gray-600">
                                    Small rooms, natural light, one lens. We work quietly
                                    enough that you forget we're there.
                                </dd>
                            </div>
                        </dl>
                        <div data-aos="fade-up" data-aos-duration="1000" class=" mt-10 sm:mt-12">
                            <a href="{{ url('/about') }}" class="inline-flex h-12 items-center justify-center border border-[#4d3e27]/50 bg-transparent px-8 text-[10px] font-normal uppercase tracking-[0.2em] text-[#4d3e27] transition-all duration-500 hover:border-[#4d3e27] hover:bg-[#4d3e27] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#4d3e27]/30 sm:px-9">
                                {{ app(App\Services\SiteContent::class)->text('home', 'philosophy_a_1') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @if($homepage['featured'])
        <section class="relative overflow-hidden bg-[#1f1f1f] text-white">
            <div class="mx-auto max-w-[1500px] px-5 py-20 sm:px-8 sm:py-28 lg:px-12 lg:py-32">
                <div
                    data-aos="fade-up"
                    data-aos-duration="900"
                    data-aos-once="true"
                    class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-[10px] uppercase tracking-[0.32em] text-white/50 sm:text-[0.65rem]">
                            {{ $homeLinks->text('home', 'featured_story_label') }}
                        </p>
                        <p class="mt-4 font-display text-xl italic text-white/70 sm:mt-5">
                            {{ $homepage['featured']['couple'] }}
                        </p>
                    </div>
                    <p class="text-[10px] uppercase tracking-[0.24em] text-white/45 sm:text-[0.65rem]">
                        {{ $homepage['featured']['details'] }}
                    </p>
                </div>

                <div class="mt-10 grid items-end gap-8 sm:mt-12 lg:mt-16 lg:grid-cols-12 lg:gap-0">            
                    <div
                        data-aos="fade-up"
                        data-aos-duration="1000"
                        data-aos-once="true"
                        class="lg:col-span-8">
                        <div class="group relative aspect-[4/5] overflow-hidden bg-[#292929] sm:aspect-[16/10]">
                            <x-site.home-cms-image :image="$homepage['featured']['image']"
                                class="h-full w-full scale-[1.06] object-cover transition-transform duration-[1200ms] ease-out group-hover:scale-[1.09]" sizes="(min-width: 1500px) 992px, (min-width: 1024px) calc((100vw - 96px) * 0.707), (min-width: 640px) calc((100vw - 64px) * 1.06), calc((100vw - 40px) * 1.9875)" />
                        </div>
                    </div>
                    <div
                        data-aos="fade-up"
                        data-aos-delay="120"
                        data-aos-duration="1000"
                        data-aos-once="true"
                        class="relative z-10 lg:col-span-4 lg:-ml-24 lg:pb-14 xl:-ml-32">
                        <div class="bg-[#1f1f1f] px-0 lg:px-10 lg:py-10">
                            <h2 class="font-display text-[2.2rem] font-normal leading-[1.08] text-white sm:text-[2.9rem] lg:text-[3rem]">
                                {{ $homepage['featured']['title'] }}
                            </h2>
                            <p class="mt-6 max-w-md text-sm leading-[1.9] text-white/70 sm:mt-7 sm:text-[0.975rem]">
                                {{ $homepage['featured']['excerpt'] }}
                            </p>

                                <p class="mt-7 text-[9px] uppercase tracking-[0.24em] text-white/45 sm:mt-8 sm:text-[0.62rem]">
                                    {{ $homepage['featured']['category'] }}
                                </p>

                                <a href="{{ $homepage['featured']['url'] }}" data-home-content="featured-story" class="group relative mt-8 inline-block text-[10px] uppercase tracking-[0.26em] text-white sm:mt-9 sm:text-[0.68rem]">
                                    {{ $homeLinks->text('home', 'featured_story_cta') }}
                                    <span class="absolute -bottom-2 left-0 h-px w-full origin-left scale-x-100 bg-white transition-transform duration-500 group-hover:scale-x-0"></span>
                                </a>
                        </div>
                    </div>
                </div>

                    @if($homepage['featured']['secondary'])
                    <div
                        data-aos="fade-up"
                        data-aos-delay="80"
                        data-aos-duration="1000"
                        data-aos-once="true"
                        class="mt-10 grid items-center gap-8 lg:mt-14 lg:grid-cols-12 lg:gap-12">
                        <div class="lg:col-span-5 lg:col-start-2">
                            <div class="group relative aspect-[3/2] overflow-hidden bg-[#292929]">
                                <x-site.home-cms-image :image="$homepage['featured']['secondary']"
                                class="h-full w-full object-cover transition-transform duration-[1200ms] ease-out group-hover:scale-[1.04]" sizes="(min-width: 1500px) 557px, (min-width: 1024px) calc((100vw - 96px) * 0.4), (min-width: 640px) calc(100vw - 64px), calc(100vw - 40px)" />
                            </div>
                        </div>
                        <p class="font-display text-xl italic leading-[1.6] text-white/60 lg:col-span-4">
                            {{ $homeLinks->text('home', 'featured_story_quote') }}
                        </p>
                    </div>
                    @endif
            </div>
        </section>


        @endif

        <section class="bg-ivory">
            <div class="mx-auto max-w-[1500px] px-5 py-20 sm:px-8 sm:py-28 lg:px-12 lg:py-32">
                <div
                    data-aos="fade-up"
                    data-aos-duration="900"
                    data-aos-once="true"
                    class="max-w-2xl">
                    <p class="text-[10px] font-normal uppercase tracking-[0.28em] text-gray-500 sm:text-[11px]">
                        {{ app(App\Services\SiteContent::class)->text('home', 'selected_work_p_1') }}
                    </p>
                    <h2 class="mt-5 font-display text-[2.1rem] font-normal leading-[1.12] tracking-[-0.01em] text-[#1f1f1f] sm:mt-6 sm:text-4xl lg:text-[3rem]">
                        {{ app(App\Services\SiteContent::class)->text('home', 'selected_work_h2_1') }}
                        <span class="italic">{{ app(App\Services\SiteContent::class)->text('home', 'selected_work_span_1') }}</span>
                    </h2>
                    <p class="mt-5 max-w-xl text-sm leading-7 text-gray-500 sm:mt-6 sm:text-[0.975rem]">
                        {{ app(App\Services\SiteContent::class)->text('home', 'selected_work_p_2') }}
                    </p>
                </div>
               
                @if($homepage['portfolios'])
                <div class="mt-16 grid gap-12 md:grid-cols-3 md:gap-8">
                    @foreach($homepage['portfolios'] as $index => $item)
                    <x-site.home-content-card :item="$item" :index="$index" kind="portfolio" />
                    @endforeach
                </div>
                @endif
                <div
                    data-aos="fade-up"
                    data-aos-duration="900"
                    data-aos-delay="150"
                    data-aos-once="true"
                    class="mt-12 text-center sm:mt-16">
                    <a href="{{ url('/portfolio') }}"
                    class="inline-flex h-12 items-center justify-center border border-[#4d3e27]/50 bg-transparent px-8 text-[10px] font-normal uppercase tracking-[0.2em] text-[#4d3e27] transition-all duration-500 hover:border-[#4d3e27] hover:bg-[#4d3e27] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#4d3e27]/30 sm:px-9">
                        {{ app(App\Services\SiteContent::class)->text('home', 'selected_work_a_1') }}
                    </a>
                </div>
            </div>
        </section>

        <section class="bg-ivory">
            <div class="mx-auto max-w-[1500px] px-5 sm:px-8 lg:px-12">
                <div class="flex flex-col items-start gap-8 border-y border-border py-14 md:flex-row md:items-center md:justify-between md:gap-16">
                    <div class="max-w-xl">
                        <p class="eyebrow">{{ app(App\Services\SiteContent::class)->text('home', 'enquiry_p_1') }}</p>
                        <h2 class="mt-4 font-display text-[1.7rem] leading-[1.2] text-ink sm:text-[2.1rem]">{{ app(App\Services\SiteContent::class)->text('home', 'enquiry_h2_1') }}</h2>
                        <p class="mt-4 text-[0.925rem] leading-relaxed text-muted-foreground">{{ app(App\Services\SiteContent::class)->text('home', 'enquiry_p_2') }}</p>
                    </div>
                    <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:shrink-0">
                        <a href="{{ route('contact', [], false) }}" aria-label="{{ app(App\Services\SiteContent::class)->text('home', 'enquiry_a_1') }} — open contact and enquiry options" class="inline-flex h-12 items-center justify-center border border-[#4d3e27]/50 bg-transparent px-8 text-[10px] font-normal uppercase tracking-[0.2em] text-[#4d3e27] transition-all duration-500 hover:border-[#4d3e27] hover:bg-[#4d3e27] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#4d3e27]/30 sm:px-9">
                            {{ app(App\Services\SiteContent::class)->text('home', 'enquiry_a_1') }}
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <section class="bg-sand">
            <div class="mx-auto max-w-[1500px] px-5 py-24 sm:px-8 sm:py-32 lg:px-12">
                <div class="max-w-full justify-content content-center justify-items-center" data-aos="fade-up" data-aos-duration="900" data-aos-delay="150" data-aos-once="true">
                    <p class="text-[10px] font-normal uppercase tracking-[0.28em] text-gray-500 sm:text-[11px]">{{ $homeLinks->text('home', 'stories_label') }}</p>
                    <h2 class="mt-5 font-display text-[2.1rem] font-normal leading-[1.12] tracking-[-0.01em] text-[#1f1f1f] sm:mt-6 sm:text-4xl lg:text-[3rem]">{{ $homeLinks->text('home', 'stories_heading') }} <span class="italic">{{ $homeLinks->text('home', 'stories_heading_emphasis') }}</span></h2>
                    <p class="mt-5 max-w-xl text-sm leading-7 text-gray-500 sm:mt-6 sm:text-[0.975rem]">{{ $homeLinks->text('home', 'stories_intro') }}</p>
                </div>

                @if($homepage['stories'])
                <div class="mt-16 grid gap-12 md:grid-cols-3 md:gap-8">
                    @foreach($homepage['stories'] as $index => $item)
                    <x-site.home-content-card :item="$item" :index="$index" />
                    @endforeach
                </div>
                @endif
                <div class="mt-16 text-center">
                    <a {{ $homeLinks->internalLinkAttributes($homeLinks->text('home', 'cta_3_path')) }} class="inline-flex h-12 items-center justify-center border border-[#4d3e27]/50 bg-transparent px-8 text-[10px] font-normal uppercase tracking-[0.2em] text-[#4d3e27] transition-all duration-500 hover:border-[#4d3e27] hover:bg-[#4d3e27] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#4d3e27]/30 sm:px-9">
                        {{ $homeLinks->text('home', 'stories_cta') }}
                    </a>
                </div>
            </div>
        </section>

        <section class="bg-background">
            <div class="mx-auto max-w-[1500px] px-5 py-24 sm:px-8 sm:py-32 lg:px-12">
                <div class="grid gap-14 lg:grid-cols-[0.9fr_1.1fr] lg:gap-20">
                    <div data-aos="fade-up" data-aos-duration="1000" data-aos-once="true">
                        <p class="eyebrow">{{ app(App\Services\SiteContent::class)->text('home', 'investment_p_1') }}</p>
                        <h2 class="mt-6 text-[2.1rem] leading-[1.12] sm:text-4xl lg:text-[3rem]">
                            {{ app(App\Services\SiteContent::class)->text('home', 'investment_h2_1') }}
                            <br />
                            <span class="italic">{{ app(App\Services\SiteContent::class)->text('home', 'investment_span_1') }}</span>{{ app(App\Services\SiteContent::class)->text('home', 'investment_h2_2') }}
                        </h2>
                        <p class="mt-7 max-w-md text-[0.975rem] leading-relaxed text-muted-foreground">
                            {{ app(App\Services\SiteContent::class)->text('home', 'investment_p_2') }}
                        </p>
                        <div class="mt-10">
                            <a {{ $homeLinks->internalLinkAttributes($homeLinks->text('home', 'cta_4_path')) }} class="inline-flex h-12 items-center justify-center border border-[#4d3e27]/50 bg-ink px-8 text-[10px] font-normal uppercase tracking-[0.2em] text-ivory transition-all duration-500 hover:border-[#4d3e27] hover:bg-charcoal hover:text-white focus:outline-none focus:ring-2 focus:ring-[#4d3e27]/30 sm:px-9">
                                {{ app(App\Services\SiteContent::class)->text('home', 'investment_a_1') }} {{ app(App\Services\SiteContent::class)->text('home', 'investment_a_2') }} {{ app(App\Services\SiteContent::class)->text('home', 'investment_a_3') }}
                            </a>
                        </div>
                        <div class="media-zoom photo-skeleton mt-14 hidden aspect-[3/2] bg-muted lg:block">
                            <x-site.home-image src="https://images.unsplash.com/photo-1515934751635-c81c6bc9a2d8" alt="" class="h-full w-full object-cover transition-transform duration-[1200ms] ease-out group-hover:scale-[1.03]"  sizes="(min-width: 1500px) 596px, (min-width: 1024px) calc((100vw - 176px) * 0.45), calc(100vw - 40px)" />
                        </div>
                    </div>

                    @if($homepage['packages'])
                    <div class="space-y-px border-t border-border">
                        <div data-aos="fade-up" data-aos-duration="1000" data-aos-once="true">
                            @foreach($homepage['packages'] as $package)
                            <a href="{{ $package['url'] }}" data-home-content="package" class="group flex items-baseline justify-between gap-6 border-b border-border py-8 transition-colors hover:bg-sand">
                                <div class="min-w-0">
                                    <p class="font-display text-2xl text-ink">{{ $package['name'] }}</p>
                                    <p class="mt-2 text-sm text-muted-foreground">{{ $package['excerpt'] }}</p>
                                    <p class="mt-3 max-w-sm text-sm leading-relaxed text-muted-foreground">{{ $package['description'] }}</p>
                                </div>
                                @if($package['price'] !== null)
                                <p class="max-w-[45%] shrink-0 text-[0.7rem] tracking-[0.2em] uppercase text-ink">{{ $package['price'] }}</p>
                                @endif
                            </a>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </section>

        <section class="bg-background" aria-labelledby="local-heading">
            <div class="mx-auto max-w-[1500px] px-5 py-24 sm:px-8 sm:py-32 lg:px-12">
                <div class="grid gap-14 lg:grid-cols-[0.85fr_1.15fr] lg:gap-24">
                    <div data-aos="fade-up" data-aos-duration="1000" data-aos-once="true">
                        <p class="eyebrow">{{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_1') }}</p>
                        <h2 class="mt-6 text-[2.1rem] leading-[1.9] sm:text-4xl lg:text-[3rem] " >
                            {{ app(App\Services\SiteContent::class)->text('home', 'coverage_h2_1') }}<br/>
                            <span class="italic">{{ app(App\Services\SiteContent::class)->text('home', 'coverage_span_1') }}</span> {{ app(App\Services\SiteContent::class)->text('home', 'coverage_h2_2') }}
                        </h2>
                        <p class="mt-7 max-w-md text-[0.975rem] leading-[1.9] text-muted-foreground">
                            {{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_2') }}
                        </p>
                        <p class="mt-5 max-w-md text-[0.975rem] leading-[1.9] text-muted-foreground">
                            {{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_3') }}
                        </p>
                        <a {{ $homeLinks->internalLinkAttributes($homeLinks->text('home', 'cta_5_path')) }} class="link-underline mt-9 inline-block text-[0.68rem] tracking-[0.26em] uppercase text-ink">
                            {{ app(App\Services\SiteContent::class)->text('home', 'coverage_a_1') }}
                        </a>
                    </div>

                    <div class="grid gap-px sm:grid-cols-2">
                        <div class="border-t border-border pt-8 sm:pr-8" data-aos="fade-up" data-aos-duration="1000" data-aos-once="true">
                            <p class="text-[0.62rem] tracking-[0.24em] uppercase text-muted-foreground">{{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_4') }}</p>
                            <h3 class="mt-4 font-display text-xl text-ink">{{ app(App\Services\SiteContent::class)->text('home', 'coverage_h3_1') }}</h3>
                            <p class="mt-3 pb-8 text-sm leading-[1.8] text-muted-foreground">
                                {{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_5') }}
                            </p>
                        </div>
                        <div class="border-t border-border pt-8 sm:pr-8" data-aos="fade-up" data-aos-duration="1000" data-aos-once="true">
                            <p class="text-[0.62rem] tracking-[0.24em] uppercase text-muted-foreground">{{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_6') }}</p>
                            <h3 class="mt-4 font-display text-xl text-ink">{{ app(App\Services\SiteContent::class)->text('home', 'coverage_h3_2') }} {{ app(App\Services\SiteContent::class)->text('home', 'coverage_h3_3') }} {{ app(App\Services\SiteContent::class)->text('home', 'coverage_h3_4') }}</h3>
                            <p class="mt-3 pb-8 text-sm leading-[1.8] text-muted-foreground">
                                {{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_7') }}
                            </p>
                        </div>
                        <div class="border-t border-border pt-8 sm:pr-8" data-aos="fade-up" data-aos-duration="1000" data-aos-once="true">
                            <p class="text-[0.62rem] tracking-[0.24em] uppercase text-muted-foreground">{{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_8') }}</p>
                            <h3 class="mt-4 font-display text-xl text-ink">{{ app(App\Services\SiteContent::class)->text('home', 'coverage_h3_5') }} {{ app(App\Services\SiteContent::class)->text('home', 'coverage_h3_6') }} {{ app(App\Services\SiteContent::class)->text('home', 'coverage_h3_7') }}</h3>
                            <p class="mt-3 pb-8 text-sm leading-[1.8] text-muted-foreground">
                                {{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_9') }}
                            </p>
                        </div>
                        <div class="border-t border-border pt-8 sm:pr-8" data-aos="fade-up" data-aos-duration="1000" data-aos-once="true">
                            <p class="text-[0.62rem] tracking-[0.24em] uppercase text-muted-foreground">{{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_10') }}</p>
                            <h3 class="mt-4 font-display text-xl text-ink">{{ app(App\Services\SiteContent::class)->text('home', 'coverage_h3_8') }} {{ app(App\Services\SiteContent::class)->text('home', 'coverage_h3_9') }} {{ app(App\Services\SiteContent::class)->text('home', 'coverage_h3_10') }}</h3>
                            <p class="mt-3 pb-8 text-sm leading-[1.8] text-muted-foreground">
                                {{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_11') }}
                            </p>
                        </div>
                        <div class="border-t border-border pt-8 sm:pr-8" data-aos="fade-up" data-aos-duration="1000" data-aos-once="true">
                            <p class="text-[0.62rem] tracking-[0.24em] uppercase text-muted-foreground">{{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_12') }}</p>
                            <h3 class="mt-4 font-display text-xl text-ink">{{ app(App\Services\SiteContent::class)->text('home', 'coverage_h3_11') }}</h3>
                            <p class="mt-3 pb-8 text-sm leading-[1.8] text-muted-foreground">
                                {{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_13') }}
                            </p>
                        </div>
                        <div class="border-t border-border pt-8 sm:pr-8" data-aos="fade-up" data-aos-duration="1000" data-aos-once="true">
                            <p class="text-[0.62rem] tracking-[0.24em] uppercase text-muted-foreground">{{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_14') }}</p>
                            <h3 class="mt-4 font-display text-xl text-ink">{{ app(App\Services\SiteContent::class)->text('home', 'coverage_h3_12') }} {{ app(App\Services\SiteContent::class)->text('home', 'coverage_h3_13') }} {{ app(App\Services\SiteContent::class)->text('home', 'coverage_h3_14') }}</h3>
                            <p class="mt-3 pb-8 text-sm leading-[1.8] text-muted-foreground">
                                {{ app(App\Services\SiteContent::class)->text('home', 'coverage_p_15') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="bg-sand">
            <div class="mx-auto max-w-[1500px] px-5 py-24 sm:px-8 sm:py-32 lg:px-12">
                <div class="max-w-full justify-content content-center justify-items-center" data-aos="fade-up" data-aos-duration="900" data-aos-delay="150" data-aos-once="true">
                    <p class="text-[10px] font-normal uppercase tracking-[0.28em] text-gray-500 sm:text-[11px]">{{ $homeLinks->text('home', 'testimonials_label') }}</p>
                    <h2 class="mt-5 font-display text-[2.1rem] font-normal leading-[1.12] tracking-[-0.01em] text-[#1f1f1f] sm:mt-6 sm:text-4xl lg:text-[3rem]">{{ $homeLinks->text('home', 'testimonials_heading') }} <span class="italic">{{ $homeLinks->text('home', 'testimonials_heading_emphasis') }}</span></h2>
                    <p class="mt-5 max-w-xl text-sm leading-7 text-gray-500 sm:mt-6 sm:text-[0.975rem]">{{ $homepage['testimonials'] ? $homeLinks->text('home', 'testimonials_intro') : 'Client words will be shared here once approved.' }}</p>
                </div>
                @if($homepage['testimonials'])
                <div class="mt-20">
                    <div class="space-y-24 sm:space-y-28">
                        @foreach($homepage['testimonials'] as $index => $testimonial)
                        <div data-home-content="testimonial" data-aos="fade-up" data-aos-duration="1000" data-aos-once="true">
                            <div class="grid items-center gap-10 lg:grid-cols-[0.85fr_1.15fr] lg:gap-16">
                                @if($index !== 1)
                                <div class="media-zoom photo-skeleton ">
                                    <x-site.home-cms-image :image="$testimonial['image']" ratio="3 / 2" class="h-full w-full object-cover" sizes="(min-width: 1500px) 570px, (min-width: 1024px) calc((100vw - 160px) * 0.425), (min-width: 640px) calc(100vw - 64px), calc(100vw - 40px)" />
                                </div>
                                @endif
                                <div @if($index === 1)class=" md:order-2 sm:order-2 lg:order-1"@endif>
                                    <span aria-hidden class="block font-display text-6xl leading-none text-beige">“</span>
                                    <blockquote class="-mt-4 font-display text-[1.6rem] leading-[1.38] text-ink italic sm:text-[2rem]">{{ $testimonial['review'] }}</blockquote>
                                    <figcaption class="mt-9 border-t border-border pt-6">
                                        <p class="text-[0.68rem] tracking-[0.24em] uppercase text-ink">{{ $testimonial['identity'] }}</p>
                                        @if($testimonial['details'])<p class="mt-2 text-sm text-muted-foreground">{{ $testimonial['details'] }}</p>@endif
                                        @if($testimonial['rating'] !== null)<p class="mt-2 text-sm text-muted-foreground" aria-label="Rated {{ $testimonial['rating'] }} out of 5">{{ $testimonial['rating'] }} / 5</p>@endif
                                    </figcaption>
                                </div>
                                @if($index === 1)
                                <div class="media-zoom photo-skeleton lg:order-2 md:order-1 sm:order-1">
                                    <x-site.home-cms-image :image="$testimonial['image']" ratio="3 / 2" class="h-full w-full object-cover" sizes="(min-width: 1500px) 771px, (min-width: 1024px) calc((100vw - 160px) * 0.575), (min-width: 640px) calc(100vw - 64px), calc(100vw - 40px)" />
                                </div>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </section>

        @php($whatsappUrl=app(App\Services\SiteContent::class)->whatsapp())
      
        <section class="relative isolate overflow-hidden bg-ink">
            <div class="absolute inset-0">
                <x-site.home-image src="https://images.unsplash.com/photo-1522673607200-164d1b6ce486" alt="" aria-hidden="true" class="h-full w-full object-cover opacity-30"  sizes="max(100vw, 150svh)" />
                <div class="absolute inset-0 bg-gradient-to-b from-ink/70 via-ink/55 to-ink/80"></div>
            </div>
            <div class="relative mx-auto max-w-3xl px-5 py-28 text-center sm:px-8 sm:py-36">
                <Reveal>
                <p class="text-[0.65rem] tracking-[0.32em] uppercase text-ivory-50">{{ app(App\Services\SiteContent::class)->text('home', 'closing_p_1') }}</p>
                <h2 class="mt-7 font-display text-[2rem] leading-[1.12] text-ivory sm:text-4xl md:text-[3.1rem]">
                    {{ app(App\Services\SiteContent::class)->text('home', 'closing_h2_1') }} <br />
                    <span class="italic">{{ app(App\Services\SiteContent::class)->text('home', 'closing_span_1') }}</span>
                </h2>
                <p class="mx-auto mt-8 max-w-xl text-[0.95rem] leading-relaxed text-ivory-70">
                    {{ app(App\Services\SiteContent::class)->text('home', 'closing_p_2') }}
                </p>
                <div class="mt-11 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <a {{ $homeLinks->internalLinkAttributes($homeLinks->text('home', 'cta_6_path')) }} class="inline-flex h-12 items-center justify-center bg-white px-8 text-[11px] font-normal uppercase tracking-[0.22em] text-black transition-all duration-500 ease-out hover:bg-[#e8dfd2] focus:outline-none focus:ring-2 focus:ring-white/50 sm:px-9">
                        {{ app(App\Services\SiteContent::class)->text('home', 'closing_a_1') }}
                    </a>
                    @if($whatsappUrl)<a href="{{ $whatsappUrl }}" class="inline-flex h-12 items-center justify-center border border-ivory-50 bg-ivory-10 px-8 text-[11px] font-normal uppercase tracking-[0.22em] text-white backdrop-blur-sm transition-all duration-500 ease-out hover:border-white hover:bg-white hover:text-black focus:outline-none focus:ring-2 focus:ring-white/50 sm:px-9">
                        {{ app(App\Services\SiteContent::class)->text('home', 'closing_a_2') }}
                    </a>
                    @endif
                </div>
                <p class="mt-10 text-[0.65rem] tracking-[0.22em] uppercase text-ivory-45">
                    {{ app(App\Services\SiteContent::class)->text('home', 'closing_p_3') }} {{ app(App\Services\SiteContent::class)->text('home', 'closing_p_4') }} {{ app(App\Services\SiteContent::class)->text('home', 'closing_p_5') }}
                </p>
                </Reveal>
            </div>
        </section>

    </main>
    <x-footer />
</x-front-layout>