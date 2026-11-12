<x-site.layout title="Services" description="Explore our wedding photography and cinematic storytelling.">
<x-site.hero eyebrow="Photography & film" title="For every feeling." intro="Explore our wedding photography and cinematic storytelling." />
<section class="editorial-wrap section-space">jnkjn
    @foreach(config('public-site.services') as $slug => $service)
    <article class="editorial-split border-t border-border py-12">
        <div>
            <p class="eyebrow">0{{ $loop->iteration }}</p>
            <h2 class="editorial-heading mt-5">{{ $service['title'] }}</h2>
        </div>
        <div>
            <p class="editorial-copy">{{ $service['intro'] }}</p>
            <a class="editorial-button mt-8" href="{{ route('services.show', $slug) }}">Explore the service</a>
        </div>
    </article>
    @endforeach
</section>
<x-site.cta />
</x-site.layout>
