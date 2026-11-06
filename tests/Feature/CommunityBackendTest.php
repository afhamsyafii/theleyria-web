<?php

use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\MediaAsset;
use App\Models\MediaReference;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\FaqManager;
use App\Services\MediaLibrary;
use App\Services\OfferingManager;
use App\Services\TestimonialManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function testimonialFixture(): array
{
    Storage::fake('media');
    auth()->setUser(businessStaff());
    $media = app(MediaLibrary::class)->upload([UploadedFile::fake()->image('synthetic-client.jpg', 900, 600)])[0];
    $media->update(['client_approved' => true, 'alt_text' => 'Approved synthetic client photograph']);

    return ['client_name' => 'Synthetic Private Client', 'partner_name' => 'Synthetic Partner', 'title' => 'Synthetic client words', 'review' => 'Synthetic testimonial for isolated testing only.', 'rating' => null, 'client_photo_id' => $media->id, 'cover_id' => null, 'show_client_name' => false, 'show_partner_name' => false, 'show_client_photo' => false, 'show_cover_photo' => false, 'consent_status' => 'not_recorded', 'consent_recorded_at' => null, 'consent_reference' => null, 'internal_notes' => 'Private synthetic notes', 'status' => 'draft', 'display_order' => 0, 'version' => 0];
}
function faqFixture(): array
{
    auth()->setUser(businessStaff());
    $category = FaqCategory::create(['name' => 'Synthetic Questions', 'slug' => 'synthetic-questions']);

    return ['question' => 'Synthetic planning question?', 'answer' => "A **considered** answer.\n\n- First point\n- *Second* point\n\n[Ask the studio](/contact)", 'category_id' => $category->id, 'offering_ids' => [], 'active' => true, 'content_approved' => false, 'status' => 'draft', 'display_order' => 0, 'version' => 0];
}
function consentedTestimonial(array $data): array
{
    return [...$data, 'consent_status' => 'granted', 'consent_recorded_at' => now()->subDay()->format('Y-m-d H:i:s'), 'consent_reference' => 'Synthetic isolated permission reference', 'content_approved' => true, 'status' => 'published'];
}

it('creates edits and deletes testimonial records while preserving photographs and real references', function () {
    $data = testimonialFixture();
    $this->post('/admin/testimonials', $data)->assertRedirect()->assertSessionHasNoErrors();
    $item = Testimonial::sole();
    expect($item->mediaReferences()->sole()->testimonial_id)->toBe($item->id)->and($item->mediaAttachments()->sole()->slot)->toBe('client');
    $this->put('/admin/testimonials/'.$item->id, [...$data, 'version' => 1, 'review' => 'Updated genuine-format synthetic words'])->assertRedirect()->assertSessionHasNoErrors();
    expect($item->fresh()->review)->toBe('Updated genuine-format synthetic words');
    $this->put('/admin/testimonials/'.$item->id, [...$data, 'version' => 1])->assertSessionHasErrors('version');
    expect(fn () => app(MediaLibrary::class)->delete([$data['client_photo_id']]))->toThrow(ValidationException::class);
    $this->delete('/admin/testimonials/'.$item->id, ['version' => 2])->assertRedirect()->assertSessionHasNoErrors();
    expect(MediaAsset::count())->toBe(1)->and(MediaReference::count())->toBe(0);
});

it('enforces testimonial consent and Editor boundaries instead of inheriting permission from business records', function () {
    $data = testimonialFixture();
    auth()->logout();
    $this->post('/admin/testimonials', $data)->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->post('/admin/testimonials', $data)->assertForbidden();
    $this->actingAs(businessStaff('editor'))->post('/admin/testimonials', consentedTestimonial($data))->assertForbidden();
    $this->post('/admin/testimonials', [...consentedTestimonial($data), 'status' => 'draft'])->assertRedirect()->assertSessionHasNoErrors();
    $item = Testimonial::sole();
    expect($item->consent_status)->toBe('not_recorded')->and($item->consent_reference)->toBeNull()->and($item->content_approved)->toBeFalse();
    $this->delete('/admin/testimonials/'.$item->id, ['version' => 1])->assertForbidden();
    $this->get('/admin/enquiries')->assertForbidden();
    $this->actingAs(businessStaff())->put('/admin/testimonials/'.$item->id, [...consentedTestimonial($data), 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs(businessStaff('editor'))->put('/admin/testimonials/'.$item->id, [...$data, 'version' => 2])->assertForbidden();
});

it('requires consent evidence image approval and explicit public material selections', function () {
    $data = testimonialFixture();
    $this->post('/admin/testimonials', [...$data, 'status' => 'published', 'content_approved' => true])->assertSessionHasErrors('consent_status');
    foreach ([['consent_reference' => null], ['consent_recorded_at' => null], ['content_approved' => false]] as $invalid) {
        $this->post('/admin/testimonials', [...consentedTestimonial($data), ...$invalid])->assertSessionHasErrors('status');
    }
    $this->post('/admin/testimonials', [...consentedTestimonial($data), 'consent_recorded_at' => now()->addYear()->toIso8601String()])->assertSessionHasErrors('consent_recorded_at');
    $this->post('/admin/testimonials', [...$data, 'rating' => 6])->assertSessionHasErrors('rating');
    $this->post('/admin/testimonials', [...$data, 'show_cover_photo' => true])->assertSessionHasErrors('cover_id');
    MediaAsset::first()->update(['client_approved' => false]);
    $this->post('/admin/testimonials', consentedTestimonial($data))->assertSessionHasErrors('media');
    expect(Testimonial::count())->toBe(0);
});

it('withdraws consent atomically without needing reapproval of revoked attached images', function () {
    $data = testimonialFixture();
    $manager = app(TestimonialManager::class);
    $item = $manager->save(consentedTestimonial($data));
    MediaAsset::first()->update(['client_approved' => false]);
    $this->put('/admin/testimonials/'.$item->id, [...consentedTestimonial($data), 'consent_status' => 'withdrawn', 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
    expect($item->fresh()->status)->toBe('draft')->and($item->fresh()->consent_status)->toBe('withdrawn')->and($item->fresh()->content_approved)->toBeFalse()->and(Testimonial::visible()->count())->toBe(0);
    $this->put('/admin/testimonials/'.$item->id, [...consentedTestimonial($data), 'version' => 2])->assertSessionHasErrors('media');
});

it('creates central formatted FAQs with immutable unique identifiers and version protection', function () {
    $data = faqFixture();
    $this->post('/admin/faqs', $data)->assertRedirect()->assertSessionHasNoErrors();
    $faq = Faq::sole();
    $key = $faq->public_key;
    expect($faq->answer_text)->toContain('considered')->and($faq->answerHtml())->toContain('<strong>considered</strong>', '<ul>', '<em>Second</em>', 'href="/contact"');
    $this->put('/admin/faqs/'.$faq->id, [...$data, 'question' => 'Edited question?', 'public_key' => 'forged', 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
    expect($faq->fresh()->public_key)->toBe($key);
    $this->put('/admin/faqs/'.$faq->id, [...$data, 'version' => 1])->assertSessionHasErrors('version');
    $this->post('/admin/faqs', [...$data, 'question' => 'Another question?'])->assertRedirect()->assertSessionHasNoErrors();
    expect(Faq::pluck('public_key')->unique()->count())->toBe(2);
    $this->delete('/admin/faqs/'.$faq->id, ['version' => 2])->assertRedirect()->assertSessionHasNoErrors();
});

it('rejects executable or unsupported FAQ syntax and unsafe links', function (string $answer) {
    $data = faqFixture();
    $this->post('/admin/faqs', [...$data, 'answer' => $answer])->assertSessionHasErrors('answer');
    expect(Faq::count())->toBe(0);
})->with(['<script>alert(1)</script>', '<img src=x onerror=alert(1)>', '[Click](javascript:alert(1))', '[Click](https://evil.example)', '[Click](//evil.example)', '[Private](/admin/enquiries)', '![Private](/photographs/1/master)', '# Uncontrolled heading', '`code`', '[Hidden package](/packages/unpublished)']);

it('protects FAQ publication categories and Editor draft approval', function () {
    $data = faqFixture();
    $this->actingAs(businessStaff('editor'))->post('/admin/faqs', [...$data, 'status' => 'published', 'content_approved' => true])->assertForbidden();
    $this->post('/admin/faqs', [...$data, 'content_approved' => true])->assertRedirect()->assertSessionHasNoErrors();
    $faq = Faq::sole();
    expect($faq->content_approved)->toBeFalse();
    $this->post('/admin/faq-categories', [])->assertForbidden();
    $this->actingAs(businessStaff())->put('/admin/faqs/'.$faq->id, [...$data, 'status' => 'published', 'content_approved' => true, 'active' => false, 'version' => 1])->assertSessionHasErrors('status');
    $this->put('/admin/faqs/'.$faq->id, [...$data, 'status' => 'scheduled', 'content_approved' => true, 'version' => 1])->assertSessionHasErrors('published_at');
    $this->put('/admin/faqs/'.$faq->id, [...$data, 'status' => 'published', 'content_approved' => true, 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs(businessStaff('editor'))->put('/admin/faqs/'.$faq->id, [...$data, 'version' => 2])->assertForbidden();
});

it('manages FAQ categories with uniqueness conflicts versions and safe in-use deletion', function () {
    $data = faqFixture();
    $faq = app(FaqManager::class)->save($data);
    $category = ['name' => 'Additional', 'slug' => 'additional', 'description' => 'Synthetic category', 'display_order' => 0, 'active' => true, 'version' => 0];
    $this->post('/admin/faq-categories', $category)->assertRedirect()->assertSessionHasNoErrors();
    $cat = FaqCategory::where('slug', 'additional')->sole();
    $this->put('/admin/faq-categories/'.$cat->id, [...$category, 'active' => false, 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
    $this->put('/admin/faq-categories/'.$cat->id, [...$category, 'version' => 1])->assertSessionHasErrors('version');
    $this->post('/admin/faq-categories', $category)->assertSessionHasErrors('slug');
    $this->delete('/admin/faq-categories/'.$data['category_id'], ['version' => 1])->assertSessionHasErrors('category');
    $this->delete('/admin/faq-categories/'.$cat->id, ['version' => 2])->assertRedirect()->assertSessionHasNoErrors();
});

it('orders records transactionally and rejects partial stale batches or Editor overrides', function () {
    $data = faqFixture();
    $manager = app(FaqManager::class);
    $first = $manager->save($data);
    $second = $manager->save([...$data, 'question' => 'Second?', 'display_order' => 1]);
    $records = [['id' => $second->id, 'version' => 1], ['id' => $first->id, 'version' => 1]];
    $this->post('/admin/faqs/order', ['records' => json_encode($records), 'start' => 0])->assertRedirect()->assertSessionHasNoErrors();
    expect(Faq::orderBy('display_order')->pluck('id')->all())->toBe([$second->id, $first->id]);
    $this->post('/admin/faqs/order', ['records' => [['id' => $first->id, 'version' => 2], ['id' => $second->id, 'version' => 1]], 'start' => 5])->assertSessionHasErrors('version');
    expect($first->fresh()->display_order)->toBe(1)->and($first->fresh()->version)->toBe(2);
    $this->actingAs(businessStaff('editor'))->post('/admin/faqs/order', ['records' => $records, 'start' => 0])->assertForbidden();
});

it('reuses one FAQ across offerings and preserves a withdrawal marker after an offering is deleted', function () {
    [$service,$package] = publishedOfferings();
    $data = faqFixture();
    $manager = app(FaqManager::class);
    $faq = $manager->save([...$data, 'status' => 'published', 'content_approved' => true, 'offering_ids' => [$service->id, $package->id]]);
    expect($faq->placements()->count())->toBe(2)->and(Faq::visible()->count())->toBe(1);
    $package->update(['status' => 'draft']);
    expect(Faq::visible()->count())->toBe(0);
    $package->update(['status' => 'published']);
    expect(Faq::visible()->count())->toBe(1);
    app(OfferingManager::class)->delete('package', $package->id, $package->version);
    expect($faq->placements()->whereNull('offering_id')->count())->toBe(1)->and(Faq::visible()->count())->toBe(0);
    $this->put('/admin/faqs/'.$faq->id, [...$data, 'status' => 'published', 'content_approved' => true, 'offering_ids' => [$service->id], 'version' => 1])->assertSessionHasErrors('offering_ids');
    $this->put('/admin/faqs/'.$faq->id, [...$data, 'status' => 'published', 'content_approved' => true, 'offering_ids' => [$service->id], 'clear_missing_placements' => true, 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
    expect(Faq::visible()->count())->toBe(1);
});

it('lets Editors revise consented drafts without changing private consent evidence or retaining approval', function () {
    $data = testimonialFixture();
    $item = app(TestimonialManager::class)->save([...consentedTestimonial($data), 'status' => 'draft']);
    $reference = $item->consent_reference;
    $this->actingAs(businessStaff('editor'))->put('/admin/testimonials/'.$item->id, [...$data, 'consent_status' => 'withdrawn', 'consent_reference' => 'FORGED', 'version' => 1, 'content_approved' => true])->assertRedirect()->assertSessionHasNoErrors();
    expect($item->fresh()->consent_status)->toBe('granted')->and($item->fresh()->consent_reference)->toBe($reference)->and($item->fresh()->content_approved)->toBeFalse();
});
