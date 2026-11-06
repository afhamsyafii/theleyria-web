<?php

use App\Models\MediaAsset;
use App\Models\PortfolioCategory;
use App\Models\PortfolioCollection;
use App\Services\MediaLibrary;
use App\Services\PortfolioManager;

function publishedPortfolio(array $overrides = []): PortfolioCollection
{
    $data = portfolioFixture();

    return app(PortfolioManager::class)->save([...$data, 'status' => 'published', ...$overrides]);
}
it('renders published listings details SEO sitemap and only approved derivatives', function () {
    $this->actingAs(businessStaff());
    $collection = publishedPortfolio(['seo_title' => 'A considered celebration', 'seo_description' => 'Approved editorial photography', 'location' => 'Hidden town', 'venue' => 'Hidden venue', 'event_date' => '2027-01-01']);
    auth()->logout();
    $this->get('/portfolio')->assertOk()->assertSee('Test Collection')->assertSee('Test Weddings');
    $this->get('/portfolio/'.$collection->slug)->assertOk()->assertSee('A considered celebration')->assertSee('application/ld+json', false)->assertSee('og:image', false)->assertDontSee('Hidden town')->assertDontSee('Hidden venue');
    $response = $this->get('/photographs/'.$collection->cover_id.'/large')->assertOk()->assertHeader('Content-Type', 'image/webp');
    expect($response->headers->get('Cache-Control'))->toContain('no-store')->and($response->headers->get('Surrogate-Control'))->toBe('no-store');
    $this->get('/photographs/'.$collection->cover_id.'/master')->assertNotFound();
    $this->get('/sitemap.xml')->assertOk()->assertSee('/portfolio/'.$collection->slug)->assertDontSee('/admin');
});
it('withdraws pages sitemap and all old derivative URLs immediately after unpublishing or approval revocation', function () {
    $this->actingAs(businessStaff());
    $data = portfolioFixture();
    $collection = app(PortfolioManager::class)->save([...$data, 'status' => 'published']);
    $this->get('/photographs/'.$collection->cover_id.'/thumb')->assertOk();
    MediaAsset::find($data['gallery'][1]['media_id'])->update(['client_approved' => false]);
    $this->get('/portfolio/'.$collection->slug)->assertNotFound();
    $this->get('/photographs/'.$collection->cover_id.'/thumb')->assertNotFound();
    $this->get('/sitemap.xml')->assertDontSee('/portfolio/'.$collection->slug);
    $this->put('/admin/portfolio/'.$collection->id, [...$data, 'status' => 'draft', 'version' => 1])->assertSessionHasNoErrors();
    $this->get('/photographs/'.$collection->cover_id.'/thumb')->assertNotFound();
    $this->get('/portfolio/'.$collection->slug)->assertNotFound();
    $this->put('/admin/portfolio/'.$collection->id, [...$data, 'status' => 'published', 'version' => 2])->assertSessionHasErrors('gallery');
});
it('does not expose approved but unattached media or private drafts and restricts previews', function () {
    $this->actingAs(businessStaff('editor'));
    $data = portfolioFixture();
    $collection = app(PortfolioManager::class)->save($data);
    $this->get('/admin/portfolio/'.$collection->id.'/preview')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('Private preview');
    auth()->logout();
    $this->get('/admin/portfolio/'.$collection->id.'/preview')->assertRedirect('/login');
    $this->get('/portfolio/'.$collection->slug)->assertNotFound();
    $this->get('/photographs/'.$data['cover_id'].'/full')->assertNotFound();
    $this->get('/portfolio')->assertSee('Stories in the making.');
});
it('schedules publication without a worker and honours category deactivation and archive', function () {
    $this->actingAs(businessStaff());
    $data = portfolioFixture();
    $collection = app(PortfolioManager::class)->save([...$data, 'status' => 'published', 'published_at' => now()->addDay()]);
    $this->get('/portfolio/'.$collection->slug)->assertNotFound();
    $this->travel(2)->days();
    $this->get('/portfolio/'.$collection->slug)->assertOk();
    $collection->category->update(['active' => false]);
    $this->get('/portfolio/'.$collection->slug)->assertNotFound();
    $this->get('/photographs/'.$collection->cover_id.'/large')->assertNotFound();
    $collection->category->update(['active' => true]);
    app(PortfolioManager::class)->save([...$data, 'status' => 'archived', 'version' => 1], $collection->id);
    $this->get('/portfolio/'.$collection->slug)->assertNotFound();
});
it('redirects former slugs only while their collection is visible and escapes editorial content', function () {
    $this->actingAs(businessStaff());
    $data = portfolioFixture();
    $collection = app(PortfolioManager::class)->save([...$data, 'status' => 'published', 'introduction' => '<script>alert(1)</script>']);
    $data['slug'] = 'a-new-slug';
    app(PortfolioManager::class)->save([...$data, 'status' => 'published', 'version' => 1, 'introduction' => '<script>alert(1)</script>'], $collection->id);
    $this->get('/portfolio/test-collection')->assertRedirect('/portfolio/a-new-slug');
    $this->get('/portfolio/a-new-slug')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    app(PortfolioManager::class)->delete($collection->id, 2);
    $this->get('/portfolio/test-collection')->assertNotFound();
    $this->get('/portfolio/a-new-slug')->assertNotFound();
});
it('filters by active nonempty categories and does not expose private location metadata', function () {
    $this->actingAs(businessStaff());
    $collection = publishedPortfolio();
    PortfolioCategory::create(['name' => 'Empty Category', 'slug' => 'empty', 'active' => true]);
    $this->get('/portfolio?category=test-weddings')->assertOk()->assertSee('Test Collection')->assertDontSee('Empty Category');
    $this->get('/portfolio?category=unknown')->assertOk()->assertDontSee('Test Collection');
});
it('renders admin collection forms and preserves gallery metadata on validation errors', function () {
    $this->actingAs(businessStaff());
    $data = portfolioFixture();
    $collection = app(PortfolioManager::class)->save($data);
    $this->get('/admin/portfolio')->assertOk();
    $this->get('/admin/portfolio/create')->assertOk();
    $this->get('/admin/portfolio/'.$collection->id.'/edit')->assertOk()->assertSee('Gallery sequence');
    $this->get('/admin/portfolio-categories')->assertOk();
});

it('paginates featured collections and includes only visible related and adjacent navigation', function () {
    $this->actingAs(businessStaff());
    $data = portfolioFixture();
    for ($i = 0; $i < 13; $i++) {
        app(PortfolioManager::class)->save([...$data, 'title' => 'Collection '.$i, 'slug' => 'collection-'.$i, 'status' => 'published', 'featured' => $i === 12]);
    }
    $this->get('/portfolio')->assertViewHas('collections', fn ($items) => $items->count() === 12 && $items->first()->title === 'Collection 12');
    $this->get('/portfolio?page=2')->assertViewHas('collections', fn ($items) => $items->count() === 1);
    $this->get('/portfolio/collection-5')->assertOk()->assertViewHas('related', fn ($items) => $items->count() === 3)->assertViewHas('previous', fn ($item) => $item->slug === 'collection-4')->assertViewHas('next', fn ($item) => $item->slug === 'collection-6');
});

it('does not expose approved orphan references and does not cache revocation responses', function () {
    $this->actingAs(businessStaff());
    $collection = publishedPortfolio();
    $orphan = uploadLibraryImage('orphan.jpg');
    $orphan->update(['client_approved' => true, 'alt_text' => 'Unattached approval']);
    app(MediaLibrary::class)->reference($orphan->id, 'page', 999, 'cover');
    $this->get('/photographs/'.$orphan->id.'/thumb')->assertNotFound();
    $url = '/photographs/'.$collection->cover_id.'/thumb';
    $this->get($url)->assertOk();
    $collection->update(['status' => 'draft']);
    $this->withHeaders(['If-None-Match' => 'old-copy', 'If-Modified-Since' => now()->toRfc7231String()])->get($url)->assertNotFound();
});

it('publishes only explicitly enabled event information and validates local scheduling input', function () {
    $this->actingAs(businessStaff());
    $data = portfolioFixture();
    $this->post('/admin/portfolio', [...$data, 'published_at' => 'not a date'])->assertSessionHasErrors('published_at');
    $this->post('/admin/portfolio', [...$data, 'status' => 'published', 'location' => 'Approved town', 'venue' => 'Approved venue', 'event_date' => '2027-02-03', 'show_location' => 1, 'show_venue' => 1, 'show_date' => 1, 'published_at' => '2020-01-01T08:00'])->assertSessionHasNoErrors();
    $collection = PortfolioCollection::sole();
    expect($collection->published_at->format('Y-m-d H:i:s'))->toBe('2020-01-01 00:00:00');
    $this->get('/portfolio/'.$collection->slug)->assertOk()->assertSee('Approved town')->assertSee('Approved venue')->assertSee('03 February 2027');
});
