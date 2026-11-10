<?php

it('retains pagination in canonical URLs without copying untrusted query parameters', function () {
    foreach (['portfolio', 'stories', 'services', 'packages'] as $path) {
        $this->get('/'.$path.'?page=2&utm_source=untrusted')->assertOk()->assertSee('rel="canonical" href="http://localhost/'.$path.'?page=2"', false)->assertDontSee('canonical" href="http://localhost/'.$path.'?page=2&amp;utm_source', false);
    }
});
it('keeps private and authentication responses non-indexable including denial and missing IDs', function () {
    $this->get('/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->actingAs(businessStaff('editor'))->get('/admin/enquiries/99999')->assertForbidden()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $s = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($s)->not->toContain('/admin/', '/login', 'FAQPage', 'AggregateRating');
});
it('provides meaningful homepage fallback metadata without changing approved body copy', function () {
    $this->get('/')->assertOk()->assertSee('<title>TheLeyria | Wedding Photography &amp; Films</title>', false)->assertSee('property="og:type" content="website"', false)->assertSee('property="og:url" content="http://localhost"', false)->assertDontSee('Default Title');
});

it('does not reference missing local stylesheets from the homepage head', function () {
    $html = $this->get('/')->assertOk()->getContent();
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument;
    $dom->loadHTML($html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    foreach ((new DOMXPath($dom))->query('//link[@rel="stylesheet"]') as $link) {
        $href = $link->getAttribute('href');
        $host = parse_url($href, PHP_URL_HOST);
        if ($host && $host !== 'localhost') {
            continue;
        }
        $this->assertFileExists(public_path(ltrim(parse_url($href, PHP_URL_PATH), '/')));
    }
});
