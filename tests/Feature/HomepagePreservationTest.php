<?php

it('matches the original approved homepage with exact performance navigation and CMS empty-state contracts applied', function () {
    $html = $this->get('/')->assertOk()->getContent();
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument;
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);
    $nodes = $xpath->query('//*[@id="header"] | //*[@id="header"]//* | //main | //main//*');
    $snapshot = [];
    foreach ($nodes as $node) {
        $attributes = [];
        foreach ($node->attributes as $attribute) {
            $attributes[$attribute->name] = $attribute->value;
        }foreach (['aria-controls', 'aria-haspopup', 'aria-expanded'] as $key) {
            unset($attributes[$key]);
        }if (isset($attributes['class'])) {
            $classes = preg_split('/\s+/', trim($attributes['class']));
            $classes = array_filter($classes, fn ($c) => ! in_array($c, ['aos-init', 'aos-animate'], true) && ! (($attributes['id'] ?? '') === 'header' && $c === 'border-transparent') && ! ($node->nodeName === 'button' && ($attributes['commandfor'] ?? '') === 'mobile-menu' && $c === 'text-white'));
            sort($classes);
            $attributes['class'] = implode(' ', $classes);
        }foreach (['href', 'src'] as $key) {
            if (isset($attributes[$key])) {
                $attributes[$key] = preg_replace('~^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?~', '', $attributes[$key]);
            }
        }ksort($attributes);
        $texts = [];
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $text = trim(preg_replace('/\s+/u', ' ', $child->textContent));
                if ($text !== '') {
                    $texts[] = $text;
                }
            }
        }$snapshot[] = ['tag' => strtoupper($node->nodeName), 'attributes' => array_map(fn ($key, $value) => [$key, $value], array_keys($attributes), array_values($attributes)), 'text' => $texts];
    }
    $original = base_path('tests/Fixtures/homepage-approved.json');
    $expected = json_decode(file_get_contents($original), true, 512, JSON_THROW_ON_ERROR);
    $contract = json_decode(file_get_contents(base_path('tests/Fixtures/homepage-performance-changes.json')), true, 512, JSON_THROW_ON_ERROR);
    expect(hash_file('sha256', $original))->toBe($contract['originalFixtureSha256']);
    expect($contract['changes'])->toHaveCount(14);
    foreach ($contract['changes'] as $change) {
        $node = &$expected[$change['node']];
        expect($node['tag'])->toBe($change['tag']);
        $attributes = array_column($node['attributes'], 1, 0);
        foreach ($change['before'] as $key => $value) {
            expect($attributes[$key] ?? null)->toBe($value);
        }
        $allowed = $change['tag'] === 'IMG'
            ? ['src', 'srcset', 'sizes', 'width', 'height', 'loading', 'decoding', 'fetchpriority']
            : ['href', 'aria-label'];
        expect(array_diff(array_keys($change['after']), $allowed))->toBe([]);
        $attributes = array_replace($attributes, $change['after']);
        ksort($attributes);
        $node['attributes'] = array_map(fn ($key, $value) => [$key, $value], array_keys($attributes), array_values($attributes));
        unset($node);
    }
    $navigation = json_decode(file_get_contents(base_path('tests/Fixtures/homepage-navigation-changes.json')), true, 512, JSON_THROW_ON_ERROR);
    expect(hash_file('sha256', base_path('tests/Fixtures/homepage-performance-changes.json')))->toBe($navigation['performanceContractSha256']);
    expect($navigation['changes'])->toHaveCount(8);
    foreach ($navigation['changes'] as $change) {
        $node = &$expected[$change['node']];
        expect($node['tag'])->toBe('A');
        $attributes = array_column($node['attributes'], 1, 0);
        foreach ($change['before'] as $key => $value) {
            expect($attributes[$key] ?? null)->toBe($value);
        }
        expect(array_diff(array_keys($change['after']), ['href', 'role', 'aria-disabled', 'tabindex', 'title', 'aria-description', 'style', 'data-home-demo', 'aria-label']))->toBe([]);
        foreach ($change['after'] as $key => $value) {
            if ($value === null) {
                unset($attributes[$key]);
            } else {
                $attributes[$key] = $value;
            }
        }
        ksort($attributes);
        $node['attributes'] = array_map(fn ($key, $value) => [$key, $value], array_keys($attributes), array_values($attributes));
        unset($node);
    }
    $cms = json_decode(file_get_contents(base_path('tests/Fixtures/homepage-cms-changes.json')), true, 512, JSON_THROW_ON_ERROR);
    expect(hash_file('sha256', $original))->toBe($cms['originalFixtureSha256'])
        ->and(hash_file('sha256', base_path('tests/Fixtures/homepage-performance-changes.json')))->toBe($cms['performanceContractSha256'])
        ->and(hash_file('sha256', base_path('tests/Fixtures/homepage-navigation-changes.json')))->toBe($cms['navigationContractSha256']);
    foreach ($cms['textChanges'] as $change) {
        expect($expected[$change['node']]['text'])->toBe($change['before']);
        $expected[$change['node']]['text'] = $change['after'];
    }
    foreach (array_reverse($cms['removedGroups']) as $group) {
        array_splice($expected, $group['start'], $group['endExclusive'] - $group['start']);
    }
    expect($snapshot)->toBe($expected);
});
