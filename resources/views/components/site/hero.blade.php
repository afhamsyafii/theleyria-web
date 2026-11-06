@props(['eyebrow', 'title', 'intro'])
<section class="page-hero relative isolate overflow-hidden bg-ink text-ivory">
    <div class="absolute inset-0 -z-10" aria-hidden="true">
<img src="https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=1800&q=80" alt="" class="h-full w-full object-cover opacity-25">
<div class="absolute inset-0 bg-gradient-to-t from-ink via-ink/60 to-ink/40">
</div>
</div>
    <div class="editorial-wrap">
        <p class="eyebrow text-ivory-70">{{ $eyebrow }}</p>
        <h1>{{ $title }}</h1>
        <p class="hero-intro">{{ $intro }}</p>
        <p class="mt-10 text-xs text-ivory-70">Visual study · Sample imagery from the homepage</p>
    </div>
</section>
