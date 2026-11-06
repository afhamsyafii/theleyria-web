<?php

use App\Models\MediaAsset;
use App\Models\MediaReference;
use App\Models\OfferingCategory;
use App\Models\PackageAddon;
use App\Models\PortfolioCategory;
use App\Models\User;
use App\Models\WeddingStoryCategory;
use App\Services\OfferingManager;
use App\Services\PortfolioManager;
use App\Services\StoryManager;

function publishedOfferings(): array
{
    $data = offeringFixture();
    $manager = app(OfferingManager::class);
    $service = $manager->save('service', [...$data, 'status' => 'published', 'content_approved' => true]);
    $category = OfferingCategory::create(['kind' => 'package', 'name' => 'Synthetic Collections', 'slug' => 'synthetic-collections']);
    $packageData = [...$data, 'name' => 'Synthetic Collection', 'slug' => 'synthetic-collection', 'category_id' => $category->id, 'status' => 'published', 'content_approved' => true, 'price_mode' => 'exact', 'currency' => 'MYR', 'base_price' => '4567.89', 'coverage_duration' => 'Approved coverage wording', 'photographer_count' => 2, 'cinematographer_count' => 1, 'service_ids' => [$service->id]];
    $package = $manager->save('package', $packageData);

    return [$service, $package, $data, $packageData];
}

it('renders real listings detail relationships metadata galleries and sitemap without inventing offers', function () {
    $this->get('/services')->assertOk()->assertSee('No published services');
    $this->get('/packages')->assertOk()->assertSee('No published collections');
    [$service,$package] = publishedOfferings();
    $this->get('/services')->assertOk()->assertSee($service->name)->assertSee($service->publicUrl());
    $this->get($service->publicUrl())->assertOk()->assertSee($package->name)->assertSee('Supporting photography')->assertSee('Service')->assertSee('Enquire about this service');
    $response = $this->get($package->publicUrl())->assertOk()->assertSee('MYR 4,567.89')->assertSee($service->name)->assertSee('Approved coverage wording')->assertSee('Request quotation');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    $response->assertSee('"price":"4567.89"', false)->assertSee('"priceCurrency":"MYR"', false)->assertSee('rel="canonical"', false);
    $this->get('/sitemap.xml')->assertOk()->assertSee($service->publicUrl())->assertSee($package->publicUrl());
    $this->get('/services/'.$package->slug)->assertNotFound();
});

it('protects private previews and keeps schedules private until due using MYT input', function () {
    $data = offeringFixture('package');
    $item = app(OfferingManager::class)->save('package', $data);
    auth()->logout();
    $this->get('/admin/catalog/package/'.$item->id.'/preview')->assertRedirect('/login');
    $this->get($item->publicUrl())->assertNotFound();
    $this->actingAs(User::factory()->create())->get('/admin/catalog/package/'.$item->id.'/preview')->assertForbidden();
    $this->actingAs(businessStaff('editor'))->get('/admin/catalog/package/'.$item->id.'/preview')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('Private package preview');
    $this->travelTo(now()->startOfDay());
    $this->actingAs(businessStaff())->put('/admin/catalog/package/'.$item->id, [...$data, 'version' => 1, 'content_approved' => true, 'status' => 'scheduled', 'published_at' => now()->addDay()->timezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i')])->assertRedirect()->assertSessionHasNoErrors();
    expect($item->fresh()->published_at->format('Y-m-d H:i'))->toBe(now()->addDay()->format('Y-m-d H:i'));
    $this->get($item->publicUrl())->assertNotFound();
    $this->get('/packages')->assertDontSee($item->name);
    $this->get('/sitemap.xml')->assertDontSee($item->publicUrl());
    $this->travel(2)->days();
    $this->get($item->publicUrl())->assertOk();
    $this->travelBack();
});

it('renders all pricing modes safely without leaking private amounts through schema or comparison', function () {
    [$service,$package,$data,$packageData] = publishedOfferings();
    $manager = app(OfferingManager::class);
    $second = $manager->save('package', [...$packageData, 'slug' => 'second', 'name' => 'Second collection', 'price_mode' => 'starting', 'base_price' => '123.45', 'currency' => 'SGD']);
    $this->get($second->publicUrl())->assertOk()->assertSee('Starting from SGD 123.45')->assertDontSee('"offers"', false);
    $this->get('/packages?'.http_build_query(['compare' => [$package->id, $second->id]]))->assertOk()->assertSee('Room for what matters.')->assertSee('MYR 4,567.89')->assertSee('Starting from SGD 123.45');
    foreach (['hidden', 'quotation'] as $mode) {
        $package = $manager->save('package', [...$packageData, 'version' => $package->fresh()->version, 'price_mode' => $mode], $package->id);
        $this->get($package->publicUrl())->assertOk()->assertDontSee('4567.89')->assertDontSee('4,567.89')->assertDontSee('"offers"', false);
        $this->get('/packages?'.http_build_query(['compare' => [$package->id, $second->id]]))->assertDontSee('4,567.89');
    }
    $second->update(['status' => 'draft']);
    $this->get('/packages?'.http_build_query(['compare' => [$package->id, $second->id]]))->assertNotFound();
    $this->get('/packages?compare[]=1')->assertStatus(422);
});

it('revokes offering access safely while shared published owners remain independent', function () {
    [$service,$package,$data,$packageData] = publishedOfferings();
    $image = MediaAsset::first();
    $this->get($image->editorialUrl('medium'))->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get('/photographs/'.$image->id.'/master')->assertNotFound();
    $service->update(['status' => 'draft']);
    $this->get($service->publicUrl())->assertNotFound();
    $this->get($package->publicUrl())->assertOk()->assertDontSee('href="'.$service->publicUrl().'"', false);
    $this->get($image->editorialUrl('medium'))->assertOk();
    $package->update(['status' => 'draft']);
    $this->get($image->editorialUrl('medium'))->assertNotFound();
    $package->update(['status' => 'published']);
    $image->update(['client_approved' => false]);
    $this->get($package->publicUrl())->assertNotFound();
    $this->get($image->editorialUrl('medium'))->assertNotFound();
    $this->put('/admin/catalog/package/'.$package->id, [...$packageData, 'version' => 1, 'status' => 'archived'])->assertRedirect()->assertSessionHasNoErrors();
});

it('requires actual offering attachments and matching real references for public images', function () {
    [$service,$package] = publishedOfferings();
    $image = MediaAsset::first();
    MediaReference::where('offering_id', $service->id)->delete();
    MediaReference::where('offering_id', $package->id)->update(['offering_id' => null]);
    $this->get($image->editorialUrl())->assertNotFound();
    MediaReference::where('owner_id', $package->id)->where('owner_type', 'package')->update(['offering_id' => $package->id, 'owner_type' => 'service']);
    $this->get($image->editorialUrl())->assertNotFound();
});

it('reserves former slugs and hides inactive categories and unapproved content', function () {
    [$service,$package,$data] = publishedOfferings();
    $old = $service->publicUrl();
    $service = app(OfferingManager::class)->save('service', [...$data, 'slug' => 'new-slug', 'status' => 'published', 'content_approved' => true, 'version' => 1], $service->id);
    $this->get($old)->assertRedirect($service->publicUrl())->assertStatus(302);
    $service->category->update(['active' => false]);
    $this->get($old)->assertNotFound();
    $this->get($service->publicUrl())->assertNotFound();
    $package->update(['content_approved' => false]);
    $this->get($package->publicUrl())->assertNotFound();
});

it('shows active add-ons independently without calculating or converting a package total', function () {
    [$service,$package] = publishedOfferings();
    $addon = PackageAddon::create(['name' => 'Synthetic addition', 'description' => '<script>alert(1)</script>', 'price' => '100.25', 'currency' => 'SGD', 'show_price' => true, 'active' => true]);
    $package->addons()->attach($addon);
    $this->get($package->publicUrl())->assertOk()->assertSee('Synthetic addition')->assertSee('SGD 100.25')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('4,668.14');
    $addon->update(['show_price' => false]);
    $this->get($package->publicUrl())->assertDontSee('100.25');
    $addon->update(['active' => false]);
    $this->get($package->publicUrl())->assertDontSee('Synthetic addition');
});

it('renders admin forms and preserves malformed validation feedback without exposing master paths', function () {
    [$service,$package] = publishedOfferings();
    foreach (['/admin/catalog/service', '/admin/catalog/package', '/admin/catalog/service/create', '/admin/catalog/package/create', '/admin/catalog/service/'.$service->id.'/edit', '/admin/catalog/package/'.$package->id.'/edit', '/admin/catalog/service/categories', '/admin/catalog/package/categories', '/admin/add-ons'] as $path) {
        $this->get($path)->assertOk()->assertDontSee('storage_key');
    }
    $this->get('/admin/catalog/service/'.$package->id.'/edit')->assertNotFound();
    $this->withSession(['_old_input' => ['name' => ['bad'], 'gallery' => '{"wrong":true}', 'lists' => '{"features":"bad"}']])->get('/admin/catalog/service/create')->assertOk();
});

it('links only visible approved portfolio and story examples without changing their publication', function () {
    [$service,$package,$data] = publishedOfferings();
    $pc = PortfolioCategory::create(['name' => 'Synthetic Portfolio', 'slug' => 'synthetic-portfolio']);
    $collection = app(PortfolioManager::class)->save(['title' => 'Synthetic Gallery', 'slug' => 'synthetic-gallery', 'category_id' => $pc->id, 'cover_id' => $data['cover_id'], 'status' => 'published', 'version' => 0, 'display_order' => 0, 'gallery' => [['media_id' => $data['cover_id'], 'emphasis' => 'standard']]]);
    $sc = WeddingStoryCategory::create(['name' => 'Synthetic Stories', 'slug' => 'synthetic-stories']);
    $story = app(StoryManager::class)->save(['title' => 'Synthetic Story', 'slug' => 'synthetic-story', 'category_id' => $sc->id, 'cover_id' => $data['cover_id'], 'status' => 'published', 'content_approved' => true, 'version' => 0, 'display_order' => 0, 'blocks' => [['type' => 'text', 'schema_version' => 1, 'data' => ['heading' => 'Approved words', 'text' => 'Approved story copy', 'alignment' => 'left']]]]);
    $service = app(OfferingManager::class)->save('service', [...$data, 'version' => 1, 'status' => 'published', 'content_approved' => true, 'portfolio_ids' => [$collection->id], 'story_ids' => [$story->id]], $service->id);
    $this->get($service->publicUrl())->assertOk()->assertSee('Synthetic Gallery')->assertSee('Synthetic Story');
    $story->update(['status' => 'draft']);
    $collection->update(['status' => 'draft']);
    $this->get($service->publicUrl())->assertOk()->assertDontSee('Synthetic Gallery')->assertDontSee('Synthetic Story');
    $service->update(['status' => 'draft']);
    expect($package->fresh()->status)->toBe('published')->and($story->fresh()->status)->toBe('draft');
});

it('paginates featured content and shows only active nonempty categories', function () {
    $data = offeringFixture();
    foreach (range(1, 11) as $i) {
        app(OfferingManager::class)->save('service', [...$data, 'name' => 'Service '.$i, 'slug' => 'service-'.$i, 'status' => 'published', 'content_approved' => true, 'featured' => $i === 11]);
    }
    OfferingCategory::create(['kind' => 'service', 'name' => 'Empty category', 'slug' => 'empty']);
    $this->get('/services')->assertOk()->assertSee('Service 11')->assertSee('page=2')->assertDontSee('Empty category');
    $this->get('/services?page=2')->assertOk()->assertSee('Service 10');
    $this->get('/services?category=empty')->assertOk()->assertSee('No published services');
});

it('preserves the raw MYT publication input through a failed edit and converts only on saving', function () {
    [$service,$package,$data,$packageData] = publishedOfferings();
    $url = '/admin/catalog/package/'.$package->id.'/edit';
    $input = '2027-03-01T15:30';
    $this->from($url)->put('/admin/catalog/package/'.$package->id, [...$packageData, 'published_at' => $input, 'base_price' => '12.345', 'version' => 1])->assertSessionHasErrors('base_price');
    $this->get($url)->assertOk()->assertSee('value="'.$input.'"', false);
    $this->put('/admin/catalog/package/'.$package->id, [...$packageData, 'published_at' => $input, 'base_price' => '12.34', 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
    expect($package->fresh()->published_at->format('Y-m-d H:i'))->toBe('2027-03-01 07:30');
});
