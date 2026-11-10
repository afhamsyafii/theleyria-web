<?php

use App\Models\SiteSetting;
use App\Services\JournalManager;
use App\Services\PagePublishing;
use App\Services\PortfolioManager;
use App\Services\SafeEditorialText;
use App\Services\SiteContent;
use App\Services\StoryManager;
use App\Services\TestimonialManager;
use Illuminate\Validation\ValidationException;

function navigationDom(string $html): DOMXPath
{
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument;
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    return new DOMXPath($dom);
}

it('repairs the real WhatsApp action and keeps exactly seven explicitly unapproved demos inactive', function () {
    $xpath = navigationDom($this->get('/')->assertOk()->getContent());
    expect($xpath->query('//body//a[@href=""]')->length)->toBe(0);
    $demos = $xpath->query('//a[@data-home-demo]');
    expect($demos->length)->toBe(7);
    foreach ($demos as $demo) {
        expect($demo->hasAttribute('href'))->toBeFalse()
            ->and($demo->getAttribute('aria-disabled'))->toBe('true')
            ->and($demo->getAttribute('role'))->toBe('link')
            ->and($demo->getAttribute('tabindex'))->toBe('0')
            ->and($demo->getAttribute('title'))->toContain('awaiting owner');
    }
    $whatsapp = $xpath->query('//a[contains(@class,"link-underline") and @target="_blank"]')->item(0);
    expect($whatsapp->getAttribute('href'))->toBe(app(SiteContent::class)->whatsapp())
        ->and($whatsapp->getAttribute('rel'))->toContain('noopener', 'noreferrer');
});

it('does not manufacture a WhatsApp destination when the owner clears its setting', function () {
    SiteSetting::whereKey(1)->update(['data' => ['whatsapp' => null], 'version' => 2]);
    $xpath = navigationDom($this->get('/')->assertOk()->getContent());
    expect($xpath->query('//a[starts-with(@href,"https://wa.me/")]')->length)->toBe(0)
        ->and($xpath->query('//body//a[@href=""]')->length)->toBe(0);
    $unavailable = $xpath->query('//a[contains(@title,"WhatsApp is currently unavailable")]');
    expect($unavailable->length)->toBe(1)
        ->and($unavailable->item(0)->hasAttribute('href'))->toBeFalse();
});

it('resolves all ordinary public navigation to existing routes and meaningful local fragments', function () {
    $destinations = [];
    foreach (['/', '/about', '/portfolio', '/stories', '/services', '/packages', '/experience', '/journal', '/faq', '/contact'] as $path) {
        $xpath = navigationDom($this->get($path)->assertOk()->getContent());
        expect($xpath->query('//body//a[@href=""]')->length)->toBe(0);
        foreach ($xpath->query('//body//a[@href]') as $link) {
            $href = $link->getAttribute('href');
            if (str_starts_with($href, '#')) {
                expect($xpath->query('//*[@id="'.substr($href, 1).'"]')->length)->toBeGreaterThan(0);

                continue;
            }
            $host = parse_url($href, PHP_URL_HOST);
            if (str_starts_with($href, '/') || $host === 'localhost') {
                $destinations[] = (parse_url($href, PHP_URL_PATH) ?: '/').(($q = parse_url($href, PHP_URL_QUERY)) ? '?'.$q : '');
            }
            if ($link->getAttribute('target') === '_blank') {
                expect($link->getAttribute('rel'))->toContain('noopener');
            }
        }
    }
    foreach (array_unique($destinations) as $destination) {
        expect($destination)->not->toStartWith('/admin/');
        $this->get($destination)->assertOk();
    }
});

it('keeps selected legal CTAs inactive until their actual approved policy is public', function () {
    $this->actingAs(businessStaff());
    $manager = app(PagePublishing::class);
    foreach (['home' => ['cta_1_path' => '/privacy-policy'], 'shared' => ['cta_path' => '/privacy-policy']] as $key => $values) {
        $page = sitePage($key);
        $revision = $manager->save($page->id, $values, $page->version);
        $manager->publish($page->id, $revision->id, $page->fresh()->version, true);
    }
    auth()->logout();
    foreach (['/', '/about'] as $path) {
        $xpath = navigationDom($this->get($path)->assertOk()->getContent());
        expect($xpath->query('//a[@href="/privacy-policy"]')->length)->toBe(0)
            ->and($xpath->query('//a[@aria-disabled="true" and contains(@title,"not published")]')->length)->toBeGreaterThan(0);
    }
    $this->get('/privacy-policy')->assertNotFound();
    $this->actingAs(businessStaff());
    $policy = legalDraft();
    $manager->publish($policy->content_page_id, $policy->id, sitePage('privacy')->fresh()->version, true);
    auth()->logout();
    foreach (['/', '/about'] as $path) {
        $xpath = navigationDom($this->get($path)->assertOk()->getContent());
        expect($xpath->query('//a[@href="/privacy-policy"]')->length)->toBeGreaterThan(0);
    }
    $this->get('/privacy-policy')->assertOk();
});

it('preserves legal wording while preventing links to an unpublished policy and restores links after approval', function () {
    $this->actingAs(businessStaff());
    $manager = app(PagePublishing::class);
    $data = ['title' => 'Synthetic policy', 'sections' => [['heading' => 'Synthetic section', 'text' => '[Cookie details](/cookie-policy) and [Contact](/contact).']]];
    $page = sitePage('privacy');
    $revision = $manager->save($page->id, $data, $page->version, now('Asia/Kuala_Lumpur')->format('Y-m-d'));
    $manager->publish($page->id, $revision->id, $page->fresh()->version, true);
    auth()->logout();
    $xpath = navigationDom($this->get('/privacy-policy')->assertOk()->getContent());
    $link = $xpath->query('//a[text()="Cookie details"]')->item(0);
    expect($link->hasAttribute('href'))->toBeFalse()
        ->and($link->getAttribute('aria-disabled'))->toBe('true')
        ->and($xpath->query('//a[@href="/contact"]')->length)->toBeGreaterThan(0);
    $this->actingAs(businessStaff());
    $cookie = legalDraft('cookies');
    $manager->publish($cookie->content_page_id, $cookie->id, sitePage('cookies')->fresh()->version, true);
    auth()->logout();
    $xpath = navigationDom($this->get('/privacy-policy')->assertOk()->getContent());
    expect($xpath->query('//a[text()="Cookie details" and @href="/cookie-policy"]')->length)->toBe(1)
        ->and($revision->fresh()->data)->toBe($data);
});

it('keeps the public legal link renderer escaped and rejects private destinations', function () {
    $markdown = <<<'MD'
[**Contact & team**](/contact '" onfocus="alert(1)')
MD;
    $compiler = app(SafeEditorialText::class);
    $result = $compiler->compile($markdown, SiteContent::PATHS, publicLinks: true);
    $xpath = navigationDom($result['html']);
    $link = $xpath->query('//a')->item(0);
    expect($link->getAttribute('href'))->toBe('/contact')
        ->and($link->hasAttribute('onfocus'))->toBeFalse()
        ->and($link->attributes->length)->toBe(2)
        ->and($xpath->query('//a/strong')->length)->toBe(1)
        ->and($xpath->query('//script')->length)->toBe(0);
    expect(fn () => $compiler->compile('[Private](/admin/enquiries)', SiteContent::PATHS, publicLinks: true))
        ->toThrow(ValidationException::class);
});

it('never publishes a detail destination merely because the corresponding record exists', function (string $kind) {
    $this->actingAs(businessStaff());
    [$model, $index, $url] = match ($kind) {
        'portfolio' => (function () {
            $item = app(PortfolioManager::class)->save([...portfolioFixture(), 'status' => 'published']);

            return [$item, '/portfolio', '/portfolio/'.$item->slug];
        })(),
        'story' => (function () {
            $item = app(StoryManager::class)->save([...storyFixture(), 'status' => 'published', 'content_approved' => true]);

            return [$item, '/stories', '/stories/'.$item->slug];
        })(),
        'package' => (function () {
            [, $item] = publishedOfferings();

            return [$item, '/packages', $item->publicUrl()];
        })(),
        'journal' => (function () {
            $item = app(JournalManager::class)->save(publishedJournal(journalFixture()));

            return [$item, '/journal', $item->publicUrl()];
        })(),
    };
    auth()->logout();
    $this->get($url)->assertOk();
    $this->get($index)->assertOk()->assertSee($url, false);
    $model->update(['status' => 'draft']);
    $this->get($url)->assertNotFound();
    $xpath = navigationDom($this->get($index)->assertOk()->getContent());
    expect($xpath->query('//a[@href="'.$url.'"]')->length)->toBe(0);
    $preview = match ($kind) {
        'portfolio' => 'admin.portfolio.preview', 'story' => 'admin.stories.preview', 'package' => 'admin.offerings.preview', 'journal' => 'admin.journal.preview'
    };
    $parameters = $kind === 'package' ? ['kind' => 'package', 'offering' => $model] : $model;
    $this->get(route($preview, $parameters))->assertRedirect('/login');
})->with(['portfolio', 'story', 'package', 'journal']);

it('omits a withdrawn testimonial relationship while keeping the consented testimonial visible', function () {
    [$service, $package] = publishedOfferings();
    $data = consentedTestimonial(testimonialFixture());
    app(TestimonialManager::class)->save([...$data, 'service_id' => $service->id, 'package_id' => $package->id]);
    auth()->logout();
    $this->get('/about')->assertOk()->assertSee($package->publicUrl(), false);
    $package->update(['status' => 'draft']);
    $xpath = navigationDom($this->get('/about')->assertOk()->getContent());
    expect($xpath->query('//a[@href="'.$package->publicUrl().'"]')->length)->toBe(0);
    $this->get('/about')->assertSee($data['review']);
    $this->get($package->publicUrl())->assertNotFound();
});
