<?php

namespace App\Support;

class HomepageCmsImages
{
    public static function sizes(?array $image, string $sizes): string
    {
        // Existing home slots were sized for 3:2 sources. A wider CMS original needs
        // more source pixels when object-cover crops it. This changes selection only;
        // URLs still come exclusively from MediaAsset and its authorised derivative route.
        $factor = $image ? max(1, $image['width'] / max(1, $image['height']) / 1.5) : 1;
        if ($factor <= 1) {
            return $sizes;
        }
        $factor = rtrim(rtrim(number_format($factor, 6, '.', ''), '0'), '.');

        return implode(', ', array_map(function ($entry) use ($factor) {
            // Only the fixed component sizes syntax is accepted; never arbitrary CMS CSS.
            preg_match('/^(\(min-width: \d+px\) )?(.+)$/', trim($entry), $parts);

            return ($parts[1] ?? '').'calc(('.$parts[2].') * '.$factor.')';
        }, explode(',', $sizes)));
    }
}
