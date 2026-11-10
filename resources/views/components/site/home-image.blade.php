@props(['src', 'sizes', 'hero' => false, 'alt' => ''])
<img {{ $attributes->merge(App\Support\HomepageImages::attributes($src, $sizes, $hero)) }} alt="{{ $alt }}" />
