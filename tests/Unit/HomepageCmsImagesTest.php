<?php

use App\Support\HomepageCmsImages;

it('retains established source sizing for ordinary and portrait CMS photography', function () {
    $sizes = '(min-width: 1500px) 447px, (min-width: 768px) calc((100vw - 128px) / 3), calc(100vw - 40px)';
    expect(HomepageCmsImages::sizes(['width' => 6000, 'height' => 4000], $sizes))->toBe($sizes)
        ->and(HomepageCmsImages::sizes(['width' => 4000, 'height' => 6000], $sizes))->toBe($sizes);
});

it('requests enough source width for a wider photograph without altering derivative URLs or upscaling', function () {
    $sizes = '(min-width: 1500px) 447px, calc(100vw - 40px)';
    expect(HomepageCmsImages::sizes(['width' => 6000, 'height' => 2000], $sizes))
        ->toBe('(min-width: 1500px) calc((447px) * 2), calc((calc(100vw - 40px)) * 2)');
});
