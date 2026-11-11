<?php

use App\Support\HomepageImages;

function homepagePerformanceDom(string $html): DOMXPath
{
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument;
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    return new DOMXPath($dom);
}

it('prioritises one hero and serves bounded same-photo variants without server-side fetching or cropping', function () {
    $xpath = homepagePerformanceDom($this->get('/')->assertOk()->getContent());
    $images = $xpath->query('//main//img');
    // Five fixed editorial photos remain; eight former demo photos are now CMS-owned slots.
    expect($images->length)->toBe(5);
    $invalid = [];
    foreach ($images as $index => $image) {
        expect($image->getAttribute('loading'))->toBe($index === 0 ? 'eager' : 'lazy');
        expect($image->getAttribute('fetchpriority'))->toBe($index === 0 ? 'high' : '');
        $source = strtok($image->getAttribute('src'), '?');
        expect(array_key_exists($source, HomepageImages::SOURCES))->toBeTrue();
        [$originalWidth, $originalHeight] = HomepageImages::SOURCES[$source];
        expect($image->getAttribute('width'))->toBe((string) $originalWidth)
            ->and($image->getAttribute('height'))->toBe((string) $originalHeight);
        foreach (explode(', ', $image->getAttribute('srcset')) as $candidate) {
            [$url, $descriptor] = explode(' ', $candidate);
            parse_str(parse_url($url, PHP_URL_QUERY), $query);
            if (strtok($url, '?') !== $source || $descriptor !== $query['w'].'w'
                || (int) $query['w'] > $originalWidth || (int) $query['w'] < 480
                || $query['fit'] !== 'max' || $query['auto'] !== 'format' || $query['q'] !== '85'
                || isset($query['crop']) || isset($query['h'])) {
                $invalid[] = $candidate;
            }
        }
    }
    expect($invalid)->toBe([]);
});

it('routes the existing enquiry-strip control to Contact with a descriptive accessible name', function () {
    $xpath = homepagePerformanceDom($this->get('/')->assertOk()->getContent());
    $link = $xpath->query('//a[contains(@aria-label,"open contact and enquiry options")]')->item(0);
    expect($link)->not->toBeNull()
        ->and($link->getAttribute('href'))->toBe(route('contact', [], false))
        ->and($link->getAttribute('aria-label'))->toContain(trim($link->textContent));
    $this->get($link->getAttribute('href'))->assertOk()->assertSee('action="'.route('contact.store').'"', false);
});

it('does not guess public derivatives or dimensions for any unknown or private source', function () {
    $attributes = HomepageImages::attributes('/photographs/123/full', '100vw');
    expect($attributes['src'])->toBe('/photographs/123/full')
        ->and($attributes)->not->toHaveKeys(['srcset', 'width', 'height']);
    $this->get('/photographs/123/master')->assertNotFound()->assertHeader('Cache-Control', 'max-age=0, no-store, private');
});
