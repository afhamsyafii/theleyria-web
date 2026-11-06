<x-site.layout title="About TheLeyria" description="Wedding photography and cinematic films rooted in Kluang, Johor.">
<x-site.hero eyebrow="Our philosophy" title="Quiet presence. Lasting memories." intro="Wedding photography and cinematic films rooted in Kluang, Johor." />
<section class="editorial-wrap section-space editorial-split">
<div>
<p class="eyebrow">The way we see</p>
<h2 class="editorial-heading mt-6">Your story,<br>
<em>beautifully remembered.</em>
</h2>
</div>
<div class="editorial-copy">
<p>We watch more than we direct. The fleeting glance before a ceremony, the hands held under a table, the embrace that lasts a little longer — these are the moments that give a wedding its meaning.</p>
<p class="mt-6">TheLeyria brings a documentary sensibility and an editorial eye to celebrations across Malaysia and Singapore. Our starting point is always the same: the people, the atmosphere, and the way it felt to be there.</p>
</div>
</section>
<section class="bg-sand">
<div class="editorial-wrap section-space">
<p class="eyebrow">What matters</p>
<div class="mt-10 grid gap-12 md:grid-cols-3">@foreach (['Presence' => 'Room to be yourselves, with gentle guidance when you need it.', 'Attention' => 'Care for the small details and the people who make your day yours.', 'Intention' => 'Photographs and films shaped around the feeling of your celebration.'] as $heading => $copy)<div class="border-t border-border pt-6">
<h2 class="text-3xl">{{ $heading }}</h2>
<p class="editorial-copy mt-5">{{ $copy }}</p>
</div>@endforeach</div>
</div>
</section>
<section class="editorial-wrap section-space">
<p class="eyebrow">Behind the camera</p>
<h2 class="editorial-heading mt-6">Meet the <em>studio.</em>
</h2>
<p class="editorial-copy mt-6">Our personal introduction and behind-the-scenes portraits are being prepared. We look forward to sharing the people behind TheLeyria.</p>
</section>
<x-site.testimonials :items="$testimonials" :empty="true" />
<x-site.cta />
</x-site.layout>
