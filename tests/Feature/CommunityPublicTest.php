<?php

use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\MediaAsset;
use App\Models\MediaReference;
use App\Models\OfferingCategory;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\FaqManager;
use App\Services\OfferingManager;
use App\Services\TestimonialManager;

it('publishes only consented testimonial material with opt-in identities photos and genuine ratings', function () {
    $data = testimonialFixture();
    $data['internal_notes'] = 'PRIVATE NOTE MARKER';
    $manager = app(TestimonialManager::class);
    $this->get('/about')->assertOk()->assertSee('Client words will be shared here');
    $item = $manager->save([...consentedTestimonial($data), 'consent_reference' => 'PRIVATE CONSENT SOURCE']);
    $response = $this->get('/about')->assertOk()->assertSee($data['review'])->assertDontSee($data['client_name'])->assertDontSee($data['partner_name'])->assertDontSee('PRIVATE NOTE MARKER')->assertDontSee('PRIVATE CONSENT SOURCE')->assertDontSee('Rated ');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    $photo = MediaAsset::first();
    $response->assertDontSee($photo->editorialUrl('thumb'));
    $this->get($photo->editorialUrl('medium'))->assertNotFound();
    $this->put('/admin/testimonials/'.$item->id, [...consentedTestimonial($data), 'show_client_photo' => true, 'show_client_name' => true, 'show_partner_name' => true, 'rating' => 4, 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
    $this->get('/about')->assertOk()->assertSee($data['client_name'])->assertSee($data['partner_name'])->assertSee('Rated 4 out of 5')->assertDontSee('PRIVATE NOTE MARKER');
    $this->get($photo->editorialUrl('medium'))->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get('/photographs/'.$photo->id.'/master')->assertNotFound();
    expect($item->fresh()->toArray())->not->toHaveKeys(['consent_reference', 'internal_notes', 'consent_recorded_at']);
});

it('withdraws consent at the next public page and derivative request while preserving legitimate shared owners', function () {
    $data = testimonialFixture();
    $manager = app(TestimonialManager::class);
    $item = $manager->save([...consentedTestimonial($data), 'show_client_photo' => true]);
    $photo = MediaAsset::first();
    $this->get($photo->editorialUrl())->assertOk();
    $this->put('/admin/testimonials/'.$item->id, [...consentedTestimonial($data), 'show_client_photo' => true, 'consent_status' => 'withdrawn', 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
    $this->get('/about')->assertDontSee($data['review']);
    $this->get($photo->editorialUrl())->assertNotFound();
    $category = OfferingCategory::create(['kind' => 'service', 'name' => 'Synthetic category', 'slug' => 'synthetic']);
    $offering = app(OfferingManager::class)->save('service', ['name' => 'Synthetic service', 'slug' => 'synthetic-service', 'category_id' => $category->id, 'cover_id' => $photo->id, 'gallery' => [], 'lists' => [], 'status' => 'published', 'content_approved' => true, 'display_order' => 0, 'version' => 0]);
    $this->get($photo->editorialUrl())->assertOk();
    expect($item->fresh()->consent_status)->toBe('withdrawn')->and($offering->fresh()->status)->toBe('published');
    $photo->update(['client_approved' => false]);
    $this->get($photo->editorialUrl())->assertNotFound();
});

it('requires real testimonial attachment and owner references instead of approval alone', function () {
    $data = testimonialFixture();
    $item = app(TestimonialManager::class)->save([...consentedTestimonial($data), 'show_client_photo' => true]);
    $photo = MediaAsset::first();
    MediaReference::where('testimonial_id', $item->id)->update(['testimonial_id' => null]);
    $this->get($photo->editorialUrl())->assertNotFound();
    MediaReference::where('owner_type', 'testimonial')->update(['testimonial_id' => $item->id, 'owner_id' => 99999]);
    $this->get($photo->editorialUrl())->assertNotFound();
    MediaReference::where('owner_type', 'testimonial')->update(['owner_id' => $item->id]);
    $item->mediaAttachments()->delete();
    $this->get($photo->editorialUrl())->assertNotFound();
});

it('protects private previews and publication scheduling including MYT validation round trips', function () {
    $data = testimonialFixture();
    $item = app(TestimonialManager::class)->save($data);
    auth()->logout();
    $this->get('/admin/testimonials/'.$item->id.'/preview')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/admin/testimonials/'.$item->id.'/preview')->assertForbidden();
    $this->actingAs(businessStaff('editor'))->get('/admin/testimonials/'.$item->id.'/preview')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('Private testimonial preview');
    $this->actingAs(businessStaff());
    $date = now()->addDay()->timezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i');
    $this->put('/admin/testimonials/'.$item->id, [...consentedTestimonial($data), 'status' => 'scheduled', 'published_at' => $date, 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
    expect($item->fresh()->published_at->format('Y-m-d H:i'))->toBe(now()->addDay()->format('Y-m-d H:i'));
    $this->get('/about')->assertDontSee($data['review']);
    $this->travel(2)->days();
    $this->get('/about')->assertSee($data['review']);
    $this->travelBack();
    $url = '/admin/testimonials/'.$item->id.'/edit';
    $this->from($url)->put('/admin/testimonials/'.$item->id, [...consentedTestimonial($data), 'published_at' => $date, 'rating' => 6, 'version' => 2])->assertSessionHasErrors('rating');
    $this->get($url)->assertOk()->assertSee('value="'.$date.'"', false);
});

it('escapes testimonial text and renders only visible related offerings without copying a testimonial', function () {
    [$service,$package,$base] = publishedOfferings();
    $data = ['client_name' => 'Synthetic client', 'title' => 'Synthetic title', 'review' => '<script>window.reviewExecuted=true</script>', 'rating' => null, 'client_photo_id' => $base['cover_id'], 'show_client_photo' => false, 'service_id' => $service->id, 'package_id' => $package->id, 'consent_status' => 'granted', 'consent_recorded_at' => now()->subDay(), 'consent_reference' => 'PRIVATE REF', 'internal_notes' => 'PRIVATE NOTES', 'content_approved' => true, 'status' => 'published', 'display_order' => 0, 'version' => 0];
    $item = app(TestimonialManager::class)->save($data);
    $this->get('/about')->assertOk()->assertSee('&lt;script&gt;window.reviewExecuted=true&lt;/script&gt;', false)->assertDontSee('<script>window.reviewExecuted=true</script>', false)->assertSee($service->name)->assertSee($package->name);
    $this->get($service->publicUrl())->assertOk()->assertSee('Synthetic title')->assertDontSee('PRIVATE REF');
    $this->get($package->publicUrl())->assertOk()->assertSee('Synthetic title')->assertDontSee('PRIVATE NOTES');
    $service->update(['status' => 'draft']);
    $this->get('/about')->assertDontSee($service->name)->assertSee($package->name);
    expect(Testimonial::count())->toBe(1);
});

it('renders a central FAQ page search categories pagination and safe HTML from one published source', function () {
    $this->get('/faq')->assertOk()->assertSee('Answers are being prepared.')->assertDontSee('How much does wedding coverage cost?');
    $data = faqFixture();
    $manager = app(FaqManager::class);
    $first = $manager->save([...$data, 'status' => 'published', 'content_approved' => true]);
    foreach (range(1, 21) as $i) {
        $manager->save([...$data, 'question' => 'Synthetic question '.$i.'?', 'answer' => 'Unique searchable phrase '.$i, 'status' => 'published', 'content_approved' => true, 'display_order' => $i]);
    }
    FaqCategory::create(['name' => 'Empty category', 'slug' => 'empty']);
    $this->get('/faq')->assertOk()->assertSee('faq-'.$first->public_key)->assertSee('page=2')->assertDontSee('Empty category')->assertSee('<strong>considered</strong>', false)->assertDontSee('FAQPage')->assertSee('rel="canonical"', false);
    $this->get('/faq?q=A+considered+answer')->assertOk()->assertSee($first->question);
    $this->get('/faq?q=phrase+21')->assertOk()->assertSee('Synthetic question 21?')->assertDontSee('Synthetic question 1?');
    $this->getJson('/faq?q=phrase+21')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('lastPage', 1)->assertDontSee('created_by');
    $this->get('/faq?q=zzzz')->assertOk()->assertSee('No matching questions.');
    $this->get('/faq?category=empty')->assertOk()->assertSee('No matching questions.');
    $this->get('/faq?page=2')->assertOk()->assertSee('Synthetic question 21?');
    $this->get('/faq?q[]=invalid')->assertStatus(422);
});

it('updates every FAQ placement centrally and withdraws answers when a linked offering becomes private', function () {
    [$service,$package] = publishedOfferings();
    $data = faqFixture();
    $manager = app(FaqManager::class);
    $faq = $manager->save([...$data, 'question' => 'A reusable question?', 'status' => 'published', 'content_approved' => true, 'offering_ids' => [$service->id, $package->id]]);
    foreach (['/faq', $service->publicUrl(), $package->publicUrl()] as $url) {
        $this->get($url)->assertOk()->assertSee('A reusable question?')->assertSee('A <strong>considered</strong> answer.', false);
    }
    $this->put('/admin/faqs/'.$faq->id, [...$data, 'question' => 'A reusable question?', 'answer' => 'An updated central answer.', 'status' => 'published', 'content_approved' => true, 'offering_ids' => [$service->id, $package->id], 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
    foreach (['/faq', $service->publicUrl(), $package->publicUrl()] as $url) {
        $this->get($url)->assertSee('An updated central answer.');
    }
    expect(Faq::count())->toBe(1);
    $package->update(['status' => 'draft']);
    $this->get('/faq')->assertDontSee('A reusable question?');
    $this->get($service->publicUrl())->assertDontSee('A reusable question?');
    $this->getJson('/faq?q=reusable')->assertJsonPath('total', 0);
    $this->get($package->publicUrl())->assertNotFound();
});

it('hides inactive draft unapproved future and disabled-category FAQs from HTML and JSON', function () {
    $data = faqFixture();
    $faq = app(FaqManager::class)->save($data);
    $this->get('/faq')->assertDontSee($data['question']);
    $this->getJson('/faq')->assertJsonPath('total', 0);
    foreach ([['active' => false], ['content_approved' => false], ['published_at' => now()->addDay()]] as $invalid) {
        $faq->update(['status' => 'published', 'active' => true, 'content_approved' => true, 'published_at' => now(), ...$invalid]);
        $this->getJson('/faq')->assertJsonPath('total', 0);
    }
    $faq->update(['published_at' => now()]);
    $faq->category->update(['active' => false]);
    $this->getJson('/faq')->assertJsonPath('total', 0);
    $this->actingAs(businessStaff('editor'))->get('/admin/faqs/'.$faq->id.'/preview')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('renders new administration forms and preserves validation safely without publishing private fields', function () {
    $data = testimonialFixture();
    $item = app(TestimonialManager::class)->save($data);
    $faqData = faqFixture();
    $faq = app(FaqManager::class)->save($faqData);
    foreach (['/admin/testimonials', '/admin/testimonials/create', '/admin/testimonials/'.$item->id.'/edit', '/admin/faqs', '/admin/faqs/create', '/admin/faqs/'.$faq->id.'/edit', '/admin/faq-categories'] as $path) {
        $this->get($path)->assertOk();
    }
    $this->withSession(['_old_input' => ['client_name' => ['bad'], 'client_photo_id' => ['bad']]])->get('/admin/testimonials/create')->assertOk();
    $this->withSession(['_old_input' => ['answer' => ['bad'], 'offering_ids' => 'bad']])->get('/admin/faqs/create')->assertOk();
    $faq->update(['answer_version' => 2]);
    $this->getJson('/faq')->assertJsonPath('total', 0);
    $this->get('/admin/faqs/'.$faq->id.'/preview')->assertOk()->assertSee('newer format');
});
