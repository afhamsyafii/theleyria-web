<?php

namespace App\Support;

final class HomepageImages
{
    // Original public stock references remain intact. Never handle private CMS media here.
    public const SOURCES = [
        'https://images.unsplash.com/photo-1519741497674-611481863552' => [6720, 4480],
        'https://images.unsplash.com/photo-1591604466107-ec97de577aff' => [5861, 3907],
        'https://images.unsplash.com/photo-1515934751635-c81c6bc9a2d8' => [6000, 4000],
        'https://images.unsplash.com/photo-1522673607200-164d1b6ce486' => [5472, 3648],
    ];

    public static function attributes(string $source, string $sizes, bool $hero = false): array
    {
        $attributes = ['src' => $source, 'loading' => $hero ? 'eager' : 'lazy', 'decoding' => 'async'];
        if ($hero) {
            $attributes['fetchpriority'] = 'high';
        }
        // Unknown future/local sources keep their original URL, not a guessed public derivative.
        if (! isset(self::SOURCES[$source])) {
            return $attributes;
        }

        [$width, $height] = self::SOURCES[$source];
        $url = fn (int $w) => $source.'?auto=format&fit=max&w='.$w.'&q=85';
        $widths = array_filter([480, 768, 960, 1200, 1536, 1920, 2400, 2880, 3840, 4800], fn ($w) => $w <= $width);

        return [...$attributes,
            'src' => $url($hero ? 1536 : 768),
            'srcset' => implode(', ', array_map(fn ($w) => $url($w).' '.$w.'w', $widths)),
            'sizes' => $sizes, 'width' => $width, 'height' => $height,
        ];
    }
}
