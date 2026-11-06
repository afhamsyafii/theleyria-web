<x-site.layout :title="$service['title']" :description="$service['intro']">
<x-site.hero eyebrow="Our services" :title="$service['title']" :intro="$service['intro']" />
<section class="editorial-wrap section-space editorial-split">
<h2 class="editorial-heading">A personal <em>approach.</em>
</h2>
<div>
<p class="editorial-copy">{{ $service['description'] }}</p>
<p class="editorial-copy mt-6">For couples who value a thoughtful record of their celebration. Coverage, team size and deliverables are tailored and confirmed in your written proposal.</p>
<a href="{{ route('packages') }}" class="editorial-button mt-8">Explore collections</a>
<a href="{{ route('faq') }}" class="block link-underline mt-8 w-fit">Questions before you enquire</a>
</div>
</section>
<x-site.cta />
</x-site.layout>
