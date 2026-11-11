@props(['image', 'sizes', 'ratio' => null])
@if($image)<img src="{{ $image['src'] }}" srcset="{{ $image['srcset'] }}" sizes="{{ App\Support\HomepageCmsImages::sizes($image, $sizes) }}" width="{{ $image['width'] }}" height="{{ $image['height'] }}" alt="{{ $image['alt'] }}" loading="lazy" decoding="async" @if($ratio)style="aspect-ratio: {{ $ratio }}"@endif {{ $attributes }} />@endif
