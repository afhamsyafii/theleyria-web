<?php

use App\Models\ContentPage;
use App\Models\MediaAsset;
use App\Models\MediaReference;
use App\Models\User;
use App\Services\MediaLibrary;
use App\Services\PagePublishing;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function crewFixture(): array
{
    Storage::fake('media');
    $user = User::factory()->create();
    $user->forceFill(['admin_role' => 'super-admin'])->save();
    auth()->setUser($user);
    $images = app(MediaLibrary::class)->upload([UploadedFile::fake()->image('synthetic-crew.jpg', 1200, 800), UploadedFile::fake()->image('replacement.jpg', 1200, 800)]);
    foreach ($images as $image) {
        $image->update(['client_approved' => true, 'alt_text' => 'Approved synthetic crew graphic']);
    }

    return [ContentPage::where('key', 'about')->sole(), $images, app(PagePublishing::class)];
}

it('keeps blank About unchanged and shows a draft crew photograph only in an authorised private preview', function () {
    [$page, $images, $manager] = crewFixture();
    $url = $images[0]->editorialUrl('large');
    $this->get('/about')->assertOk()->assertDontSee($url);
    $revision = $manager->save($page->id, ['crew_image_id' => $images[0]->id], $page->version);
    $this->get('/about')->assertDontSee($url);
    $this->get($url)->assertNotFound();
    $preview = $this->get('/admin/website-content/'.$page->id.'/preview/'.$revision->id)->assertOk()->assertSee($images[0]->variantUrl('large'))->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($preview->headers->get('Cache-Control'))->toContain('no-store');
    auth()->logout();
    $this->get('/admin/website-content/'.$page->id.'/preview/'.$revision->id)->assertRedirect('/login');
    $this->get($images[0]->variantUrl('large'))->assertRedirect('/login');
});

it('publishes replaces removes and reverts crew assets while historical revisions protect originals', function () {
    [$page, $images, $manager] = crewFixture();
    $first = $manager->save($page->id, ['crew_image_id' => $images[0]->id], 1);
    $manager->publish($page->id, $first->id, 2, true);
    $response = $this->get('/about')->assertOk()->assertSee($images[0]->editorialUrl('large'))->assertSee('decoding="async"', false)->assertSee('srcset=', false);
    $this->get($images[0]->editorialUrl('large'))->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get('/photographs/'.$images[0]->id.'/master')->assertNotFound();
    $second = $manager->save($page->id, ['crew_image_id' => $images[1]->id], 3);
    $manager->publish($page->id, $second->id, 4, true);
    $this->get('/about')->assertDontSee($images[0]->editorialUrl('large'))->assertSee($images[1]->editorialUrl('large'));
    $this->get($images[0]->editorialUrl('large'))->assertNotFound();
    expect(fn () => app(MediaLibrary::class)->delete([$images[0]->id]))->toThrow(ValidationException::class);
    $manager->publish($page->id, $first->id, 5, true);
    $this->get('/about')->assertSee($images[0]->editorialUrl('large'));
    $blank = $manager->save($page->id, ['crew_image_id' => null], 6);
    $manager->publish($page->id, $blank->id, 7, true);
    $this->get('/about')->assertDontSee($images[0]->editorialUrl('large'))->assertDontSee($images[1]->editorialUrl('large'));
    expect($first->fresh()->data)->toBe(['crew_image_id' => $images[0]->id]);
});

it('requires current approval and real revision references while preserving independent visible owners', function () {
    [$page, $images, $manager] = crewFixture();
    $r = $manager->save($page->id, ['crew_image_id' => $images[0]->id, 'social_image_id' => $images[1]->id], 1);
    $manager->publish($page->id, $r->id, 2, true);
    expect(MediaReference::where('content_revision_id', $r->id)->count())->toBe(2);
    MediaReference::where('content_revision_id', $r->id)->where('slot', 'crew_image_id')->delete();
    $this->get($images[0]->editorialUrl('large'))->assertNotFound();
    $this->get('/about')->assertDontSee($images[0]->editorialUrl('large'));
    $manager->publish($page->id, $r->id, 3, true);
    $images[0]->update(['client_approved' => false]);
    $this->get('/about')->assertDontSee($images[0]->editorialUrl('large'));
    $this->get($images[0]->editorialUrl('large'))->assertNotFound();
    $images[0]->update(['client_approved' => true]);
    $other = ContentPage::where('key', 'experience')->sole();
    $shared = $manager->save($other->id, ['social_image_id' => $images[0]->id], $other->version);
    $manager->publish($other->id, $shared->id, $other->fresh()->version, true);
    $manager->reset($page->id, $page->fresh()->version);
    $this->get('/about')->assertDontSee('<img class="gallery-photo crew-lineup mt-10"', false);
    $this->get($images[0]->editorialUrl('large'))->assertOk();
});

it('rejects unapproved crew and invalid file types through the existing library without inventing a new uploader', function () {
    [$page, $images, $manager] = crewFixture();
    $images[0]->update(['client_approved' => false]);
    expect(fn () => $manager->save($page->id, ['crew_image_id' => $images[0]->id], 1))->toThrow(ValidationException::class);
    $this->post('/admin/media', ['images' => [UploadedFile::fake()->create('script.svg', 1, 'image/svg+xml')]])->assertSessionHasErrors();
    expect(MediaAsset::count())->toBe(2);
});
