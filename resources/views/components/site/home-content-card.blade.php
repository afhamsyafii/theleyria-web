@props(['item', 'index', 'kind' => 'story'])
<a href="{{ $item['url'] }}" data-home-content="{{ $kind }}" class="group block" aria-label="{{ $kind === 'portfolio' ? 'View collection' : 'Read the story' }} — {{ $item['title'] }}">
    <div class="media-zoom photo-skeleton relative bg-muted overflow-hidden">
        <x-site.home-cms-image :image="$item['image']" :ratio="$kind === 'story' && $index === 1 ? '5861 / 3907' : '3 / 2'" class="h-full w-full object-cover transition-transform duration-[1200ms] ease-out group-hover:scale-[1.03]" sizes="(min-width: 1500px) 447px, (min-width: 1024px) calc((100vw - 160px) / 3), (min-width: 768px) calc((100vw - 128px) / 3), (min-width: 640px) calc(100vw - 64px), calc(100vw - 40px)" />
        <div class="absolute inset-0 bg-ink/0 transition-colors duration-700 group-hover:bg-ink/15"></div>
        <span class="absolute left-5 top-5 text-[0.62rem] tracking-[0.24em] uppercase text-ivory-80">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
    </div>
    <div class="pt-7">
        <p class="text-[0.62rem] tracking-[0.24em] uppercase text-muted-foreground">{{ $kind === 'portfolio' ? implode(' · ', array_filter([$item['category'], $item['location']])) : $item['details'] }}</p>
        <h3 class="mt-4 font-display text-[1.65rem] leading-snug text-ink">{{ $item['title'] }}</h3>
        <p class="mt-3 max-w-md text-sm leading-relaxed text-muted-foreground">{{ $item['excerpt'] }}</p>
        <span class="link-underline mt-6 inline-block text-[0.66rem] tracking-[0.24em] uppercase text-ink/75">{{ $kind === 'portfolio' ? 'View collection' : 'Read the story' }}</span>
    </div>
</a>
