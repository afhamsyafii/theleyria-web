<x-site.layout title="Portfolio" description="Explore TheLeyria’s photographic direction and wedding collections.">
<x-site.hero eyebrow="Selected frames" title="The art of remembering." intro="Documentary feeling. An editorial eye. Room for the unexpected." />
<section class="editorial-wrap section-space" x-data="portfolioGallery">
    <p class="editorial-copy mb-8">Visual studies · The following sample photographs are reused from the homepage for design preview. They are not published as real TheLeyria client weddings. Approved collections will follow.</p>
    <div class="flex flex-wrap gap-3 mb-10" role="group" aria-label="Filter photographs">
<template x-for="option in categories">
<button type="button" class="gallery-filter" :aria-pressed="category === option" @click="category = option" x-text="option">
</button>
</template>
</div>
    <div class="gallery-grid">@foreach ([['photo-1519741497674-611481863552', 'Weddings', 'Wedding ceremony in a garden setting'], ['photo-1515934751635-c81c6bc9a2d8', 'Portraits', 'Romantic wedding portrait study'], ['photo-1522673607200-164d1b6ce486', 'Weddings', 'Couple sharing a quiet moment outdoors']] as $index => [$image, $category, $alt])
    <figure x-show="category === 'All' || category === '{{ $category }}'" class="gallery-frame">
<button type="button" class="block w-full overflow-hidden" @click="open({{ $index }}, $el)" aria-label="Enlarge sample: {{ $alt }}">
<img class="gallery-photo" src="https://images.unsplash.com/{{ $image }}?auto=format&fit=crop&w=1000&q=80" alt="Sample photograph: {{ $alt }}" width="1000" height="1250" loading="lazy">
</button>
<figcaption class="eyebrow mt-5">{{ $category }} · Visual study 0{{ $index + 1 }}</figcaption>
</figure>@endforeach</div>
    <dialog x-ref="lightbox" class="gallery-dialog" aria-labelledby="gallery-caption" @close="close()" @keydown.window="if ($refs.lightbox.open) { if ($event.key === 'ArrowRight') next(1); if ($event.key === 'ArrowLeft') next(-1); }" @touchstart.passive="touchX = $event.changedTouches[0].screenX" @touchend.passive="if (Math.abs($event.changedTouches[0].screenX - touchX) > 50) next($event.changedTouches[0].screenX < touchX ? 1 : -1)">
        <div class="gallery-toolbar">
<button type="button" @click="next(-1)">Previous</button>
<button type="button" @click="zoom = !zoom" :aria-pressed="zoom">Zoom</button>
<button type="button" @click="next(1)">Next</button>
<button type="button" @click="$refs.lightbox.close()">Close</button>
</div>
        <div class="gallery-stage" :class="{ 'is-zoomed': zoom }">
<img :src="images[index]?.src" :alt="images[index]?.alt" :class="{ 'is-zoomed': zoom }">
</div>
<p id="gallery-caption" class="p-5 text-center" aria-live="polite" x-text="images[index]?.alt">
</p>
    </dialog>
</section>
<x-site.cta />
</x-site.layout>
