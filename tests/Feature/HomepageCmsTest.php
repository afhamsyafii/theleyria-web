<?php

use App\Models\Enquiry;
use App\Models\MediaAsset;
use App\Models\OfferingCategory;
use App\Models\PortfolioCategory;
use App\Models\User;
use App\Models\WeddingStoryCategory;
use App\Services\HomepageContentService;
use App\Services\MediaLibrary;
use App\Services\OfferingManager;
use App\Services\PortfolioManager;
use App\Services\StoryManager;
use App\Services\TestimonialManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function homepageCmsFixture(): array
{
    Storage::fake('media');
    $admin = User::factory()->create();
    $admin->forceFill(['admin_role' => 'super-admin'])->save();
    auth()->setUser($admin);
    $media = app(MediaLibrary::class)->upload([UploadedFile::fake()->image('synthetic.jpg', 1200, 1000), UploadedFile::fake()->image('secondary.jpg', 1200, 1000)]);
    foreach ($media as $image) {
        $image->update(['client_approved' => true, 'alt_text' => 'Synthetic approved image']);
    }
    $storyCategory = WeddingStoryCategory::create(['name' => 'Synthetic stories', 'slug' => 'home-stories', 'active' => true]);
    $portfolioCategory = PortfolioCategory::create(['name' => 'Synthetic collections', 'slug' => 'home-collections', 'active' => true]);
    $packageCategory = OfferingCategory::create(['kind' => 'package', 'name' => 'Synthetic packages', 'slug' => 'home-packages', 'active' => true]);

    return [
        'story' => ['title' => 'Synthetic story', 'slug' => 'home-story', 'excerpt' => 'Approved public excerpt', 'category_id' => $storyCategory->id, 'cover_id' => $media[0]->id, 'status' => 'published', 'content_approved' => true, 'version' => 0, 'display_order' => 0, 'couple_names' => 'PRIVATE COUPLE', 'location' => 'PRIVATE LOCATION', 'event_date' => '2026-09-18', 'blocks' => [['type' => 'image', 'schema_version' => 1, 'data' => ['images' => [['media_id' => $media[1]->id, 'caption' => '']]]]]],
        'portfolio' => ['title' => 'Synthetic collection', 'slug' => 'home-collection', 'category_id' => $portfolioCategory->id, 'cover_id' => $media[0]->id, 'status' => 'published', 'version' => 0, 'display_order' => 0, 'location' => 'PRIVATE COLLECTION LOCATION', 'gallery' => [['media_id' => $media[0]->id, 'emphasis' => 'standard']]],
        'package' => ['name' => 'Synthetic package', 'slug' => 'home-package', 'category_id' => $packageCategory->id, 'cover_id' => $media[0]->id, 'status' => 'published', 'content_approved' => true, 'version' => 0, 'display_order' => 0, 'price_mode' => 'quotation', 'currency' => 'MYR', 'gallery' => [], 'lists' => []],
        'testimonial' => ['title' => 'Synthetic review', 'review' => 'Synthetic consented client words', 'client_name' => 'PRIVATE CLIENT', 'partner_name' => 'PRIVATE PARTNER', 'location' => 'PRIVATE REVIEW LOCATION', 'client_photo_id' => $media[0]->id, 'cover_id' => $media[1]->id, 'consent_status' => 'granted', 'consent_recorded_at' => now()->subDay()->format('Y-m-d H:i:s'), 'consent_reference' => 'PRIVATE EVIDENCE', 'internal_notes' => 'PRIVATE NOTES', 'content_approved' => true, 'status' => 'published', 'version' => 0, 'display_order' => 0],
    ];
}

it('selects bounded distinct records by featured then display order then id', function () {
    $data = homepageCmsFixture();
    $expected = [];
    foreach (range(0, 5) as $i) {
        $expected[] = app(StoryManager::class)->save([...$data['story'], 'slug' => 'story-'.$i, 'title' => 'Story '.$i, 'featured' => $i >= 2, 'display_order' => 5 - $i]);
        app(PortfolioManager::class)->save([...$data['portfolio'], 'slug' => 'collection-'.$i, 'featured' => $i >= 2, 'display_order' => 5 - $i]);
        app(OfferingManager::class)->save('package', [...$data['package'], 'slug' => 'package-'.$i, 'featured' => $i >= 2, 'display_order' => 5 - $i]);
        app(TestimonialManager::class)->save([...$data['testimonial'], 'featured' => $i >= 2, 'display_order' => 5 - $i]);
    }
    $content = app(HomepageContentService::class)->content();
    expect($content['featured']['id'])->toBe($expected[5]->id)
        ->and(array_column($content['stories'], 'id'))->toBe([$expected[4]->id, $expected[3]->id, $expected[2]->id]);
    foreach (['portfolios', 'packages', 'testimonials'] as $kind) {
        expect($content[$kind])->toHaveCount(3)->and(array_column($content[$kind], 'id'))->toBe([6, 5, 4]);
    }
});

it('returns honest zero one two and full capacity without repeating stories', function (int $count) {
    $data = homepageCmsFixture();
    foreach (range(1, max(1, $count)) as $i) {
        if ($count === 0) {
            break;
        }
        app(StoryManager::class)->save([...$data['story'], 'slug' => 'count-'.$i]);
        app(OfferingManager::class)->save('package', [...$data['package'], 'slug' => 'count-'.$i]);
    }
    $content = app(HomepageContentService::class)->content();
    expect($content['featured'] !== null)->toBe($count > 0)
        ->and($content['stories'])->toHaveCount(min(3, max(0, $count - 1)))
        ->and($content['packages'])->toHaveCount(min(3, $count));
})->with([0, 1, 2, 4, 6]);

it('uses existing due publication approval category and media visibility on every fresh read', function () {
    $data = homepageCmsFixture();
    $story = app(StoryManager::class)->save($data['story']);
    $service = app(HomepageContentService::class);
    foreach ([['status' => 'draft'], ['status' => 'archived'], ['status' => 'scheduled', 'published_at' => now()->addDay()], ['content_approved' => false]] as $change) {
        $saved = $story->getAttributes();
        $story->update($change);
        expect($service->content()['featured'])->toBeNull();
        $story->setRawAttributes($saved)->save();
    }
    $story->update(['status' => 'scheduled', 'published_at' => now()->subSecond()]);
    expect($service->content()['featured']['id'])->toBe($story->id);
    $story->category->update(['active' => false]);
    expect($service->content()['featured'])->toBeNull();
    $story->category->update(['active' => true]);
    MediaAsset::whereKey($story->cover_id)->update(['client_approved' => false]);
    expect($service->content()['featured'])->toBeNull();
});

it('exposes only opt-in story collection and testimonial presentation fields', function () {
    $data = homepageCmsFixture();
    $story = app(StoryManager::class)->save($data['story']);
    app(PortfolioManager::class)->save($data['portfolio']);
    $review = app(TestimonialManager::class)->save($data['testimonial']);
    $content = app(HomepageContentService::class)->content();
    expect(json_encode($content))->not->toContain('PRIVATE', 'storage_key', 'master', 'consent_reference', 'internal_notes')
        ->and($content['testimonials'][0]['image'])->toBeNull()
        ->and($content['testimonials'][0]['identity'])->toBe('Shared with permission');
    $story->update(['show_couple' => true, 'show_location' => true, 'show_date' => true]);
    $review->update(['show_client_name' => true, 'show_partner_name' => true, 'show_cover_photo' => true, 'show_location' => true, 'rating' => 4]);
    $content = app(HomepageContentService::class)->content();
    expect($content['featured']['couple'])->toBe('PRIVATE COUPLE')
        ->and($content['featured']['details'])->toContain('PRIVATE LOCATION', '18 September 2026')
        ->and($content['testimonials'][0]['identity'])->toBe('PRIVATE CLIENT & PRIVATE PARTNER')
        ->and($content['testimonials'][0]['rating'])->toBe(4)
        ->and($content['testimonials'][0]['image']['src'])->toContain('/photographs/');
    $review->update(['consent_status' => 'withdrawn']);
    expect(app(HomepageContentService::class)->content()['testimonials'])->toBe([]);
});

it('formats real decimal prices through OfferingPrice without exposing hidden or quotation amounts', function (string $mode, string $currency, ?string $label) {
    $data = homepageCmsFixture();
    $item = app(OfferingManager::class)->save('package', [...$data['package'], 'price_mode' => $mode, 'currency' => $currency, 'base_price' => '9876.54']);
    $package = app(HomepageContentService::class)->content()['packages'][0];
    expect($package['price'])->toBe($label)->and($package['url'])->toBe($item->publicUrl());
    if (in_array($mode, ['hidden', 'quotation'])) {
        expect(json_encode($package))->not->toContain('9876', 'base_price');
    }
})->with([['exact', 'MYR', 'MYR 9,876.54'], ['starting', 'SGD', 'Starting from SGD 9,876.54'], ['quotation', 'MYR', 'Request quotation'], ['hidden', 'SGD', null]]);

it('renders only genuine CMS content with existing card classes and no private HTML metadata or amounts', function () {
    $data = homepageCmsFixture();
    app(StoryManager::class)->save($data['story']);
    app(StoryManager::class)->save([...$data['story'], 'slug' => 'second-story', 'title' => 'Second public story']);
    app(PortfolioManager::class)->save($data['portfolio']);
    app(OfferingManager::class)->save('package', [...$data['package'], 'price_mode' => 'hidden', 'base_price' => '9876.54']);
    app(TestimonialManager::class)->save($data['testimonial']);
    auth()->logout();
    $response = $this->get('/')->assertOk()->assertSee('Synthetic story')->assertSee('Second public story')->assertSee('Synthetic collection')->assertSee('Synthetic package')->assertSee('Synthetic consented client words')
        ->assertDontSee('PRIVATE')->assertDontSee('9876')->assertDontSee('RM 1,880')->assertDontSee('Demo couple')->assertDontSee('Pre-wedding by the Mersing coast')->assertDontSee('/admin/media/');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    $response->assertHeader('Surrogate-Control', 'no-store');
    $html = $response->getContent();
    expect(substr_count($html, 'data-home-content="story"'))->toBe(1)
        ->and(substr_count($html, 'data-home-content="featured-story"'))->toBe(1)
        ->and(substr_count($html, 'data-home-content="portfolio"'))->toBe(1);
});

it('maintains next-request derivative revocation and independent shared ownership on homepage withdrawal', function () {
    $data = homepageCmsFixture();
    $story = app(StoryManager::class)->save($data['story']);
    $review = app(TestimonialManager::class)->save([...$data['testimonial'], 'show_cover_photo' => true]);
    $photo = MediaAsset::findOrFail($review->cover_id);
    $this->get('/')->assertSee($data['testimonial']['review']);
    $this->get($photo->editorialUrl())->assertOk()->assertHeader('Content-Type', 'image/webp');
    $review->update(['consent_status' => 'withdrawn']);
    $this->get('/')->assertDontSee($data['testimonial']['review']);
    $this->get($photo->editorialUrl())->assertOk(); // Still legitimately attached to the public story.
    $story->update(['status' => 'archived']);
    $this->get('/')->assertDontSee('data-home-content="featured-story"', false);
    $this->get($photo->editorialUrl())->assertNotFound();
    $this->get('/photographs/'.$photo->id.'/master')->assertNotFound();
    $this->get('/storage/'.$photo->storage_key.'/master.jpg')->assertForbidden();
});

it('does not interpret similarly named drafts as approved demo destinations', function () {
    $data = homepageCmsFixture();
    $story = app(StoryManager::class)->save([...$data['story'], 'title' => 'A garden akad in Kluang', 'status' => 'draft', 'content_approved' => false]);
    $package = app(OfferingManager::class)->save('package', [...$data['package'], 'name' => 'Essential', 'status' => 'draft', 'content_approved' => false]);
    $this->get('/')->assertDontSee('A garden akad in Kluang')->assertDontSee('Essential')->assertDontSee('/stories/'.$story->slug)->assertDontSee('/packages/'.$package->slug);
    $story->update(['status' => 'published', 'content_approved' => true, 'published_at' => now()]);
    $this->get('/')->assertSee('A garden akad in Kluang')->assertSee('/stories/'.$story->slug)->assertDontSee('Aisha &amp; Rayyan', false)->assertDontSee('Essential');
    app(StoryManager::class)->delete($story->id, $story->version);
    $this->get('/')->assertDontSee('/stories/'.$story->slug);
});

it('applies package portfolio and testimonial withdrawal gates as well as story rules', function () {
    $data = homepageCmsFixture();
    $collection = app(PortfolioManager::class)->save($data['portfolio']);
    $package = app(OfferingManager::class)->save('package', $data['package']);
    $review = app(TestimonialManager::class)->save($data['testimonial']);
    $content = app(HomepageContentService::class);
    foreach ([$collection, $package, $review] as $item) {
        $item->update(['published_at' => now()->addHour()]);
    }
    expect($content->content()['portfolios'])->toBe([])->and($content->content()['packages'])->toBe([])->and($content->content()['testimonials'])->toBe([]);
    foreach ([$collection, $package, $review] as $item) {
        $item->update(['published_at' => now()->subSecond()]);
    }
    $collection->category->update(['active' => false]);
    $package->category->update(['active' => false]);
    $review->update(['consent_recorded_at' => now()->addDay()]);
    expect($content->content()['portfolios'])->toBe([])->and($content->content()['packages'])->toBe([])->and($content->content()['testimonials'])->toBe([]);
});

it('preserves enquiry selection historical snapshots and validation for a homepage package', function () {
    $data = homepageCmsFixture();
    $package = app(OfferingManager::class)->save('package', [...$data['package'], 'price_mode' => 'exact', 'base_price' => '1288.25', 'currency' => 'SGD']);
    auth()->logout();
    $this->get('/')->assertSee($package->publicUrl())->assertSee('SGD 1,288.25');
    $this->get($package->publicUrl())->assertOk()->assertSee('package_id='.$package->id);
    $this->get('/contact?package_id='.$package->id)->assertOk()->assertSee($package->name);
    $submission = ['full_name' => 'Synthetic CMS Journey', 'email' => 'home@example.test', 'phone' => '+60123456789', 'event_type' => 'Wedding', 'service' => 'Wedding Photography', 'event_date' => '2027-12-18', 'venue' => 'Synthetic venue', 'message' => 'Synthetic only', 'privacy_consent' => true, 'package_id' => $package->id];
    $this->post('/contact', $submission)->assertRedirect()->assertSessionHasNoErrors();
    $enquiry = Enquiry::sole();
    expect($enquiry->offering_snapshot['package']['displayed_price'])->toBe('SGD 1,288.25')->and($enquiry->status)->toBe('new');
    $snapshot = $enquiry->offering_snapshot;
    $package->update(['name' => 'Changed name', 'base_price' => '9999.00', 'status' => 'draft']);
    $this->post('/contact', $submission)->assertSessionHasErrors('package_id');
    expect($enquiry->fresh()->offering_snapshot)->toBe($snapshot);
});

it('bounds homepage query counts without lazy relationship queries as more records are published', function () {
    $data = homepageCmsFixture();
    $add = function (int $i) use ($data) {
        app(StoryManager::class)->save([...$data['story'], 'slug' => 'query-story-'.$i]);
        app(PortfolioManager::class)->save([...$data['portfolio'], 'slug' => 'query-collection-'.$i]);
        app(OfferingManager::class)->save('package', [...$data['package'], 'slug' => 'query-package-'.$i]);
        app(TestimonialManager::class)->save($data['testimonial']);
    };
    $measure = function () {
        DB::enableQueryLog();
        DB::flushQueryLog();
        app(HomepageContentService::class)->content();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };
    $add(1);
    $small = $measure();
    foreach (range(2, 8) as $i) {
        $add($i);
    }
    expect($measure())->toBe($small)->and($small)->toBeLessThanOrEqual(12);
});

it('retains original populated story package and testimonial component classes with explicit dynamic attributes', function () {
    $data = homepageCmsFixture();
    foreach (range(0, 3) as $i) {
        app(StoryManager::class)->save([...$data['story'], 'slug' => 'visual-story-'.$i]);
        if ($i < 3) {
            app(PortfolioManager::class)->save([...$data['portfolio'], 'slug' => 'visual-collection-'.$i]);
            app(OfferingManager::class)->save('package', [...$data['package'], 'slug' => 'visual-package-'.$i]);
            app(TestimonialManager::class)->save([...$data['testimonial'], 'show_cover_photo' => true]);
        }
    }
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument;
    $dom->loadHTML('<?xml encoding="UTF-8">'.$this->get('/')->assertOk()->getContent());
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);
    $original = json_decode(file_get_contents(base_path('tests/Fixtures/homepage-approved.json')), true);
    $classes = fn ($class) => collect(preg_split('/\s+/', trim($class)))->filter()->sort()->values()->all();
    foreach (['story', 'portfolio'] as $kind) {
        foreach ($xpath->query('//a[@data-home-content="'.$kind.'"]') as $card) {
            $nodes = [$card, ...iterator_to_array($xpath->query('.//*', $card))];
            expect($nodes)->toHaveCount(10);
            foreach ($nodes as $index => $node) {
                $source = $original[152 + $index];
                expect(strtoupper($node->nodeName))->toBe($source['tag'])
                    ->and($classes($node->getAttribute('class')))->toBe($classes(array_column($source['attributes'], 1, 0)['class'] ?? ''));
            }
        }
    }
    foreach ($xpath->query('//a[@data-home-content="package"]') as $row) {
        expect($classes($row->getAttribute('class')))->toBe($classes(array_column($original[199]['attributes'], 1, 0)['class']));
    }
    foreach ($xpath->query('//blockquote') as $quote) {
        expect($classes($quote->getAttribute('class')))->toBe($classes(array_column($original[268]['attributes'], 1, 0)['class']));
    }
    foreach ($xpath->query('//figcaption') as $caption) {
        expect($classes($caption->getAttribute('class')))->toBe($classes(array_column($original[269]['attributes'], 1, 0)['class']));
    }
});
