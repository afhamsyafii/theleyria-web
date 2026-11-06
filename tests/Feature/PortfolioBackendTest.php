<?php

use App\Models\MediaAsset;
use App\Models\MediaReference;
use App\Models\PortfolioCategory;
use App\Models\PortfolioCollection;
use App\Models\User;
use App\Services\MediaLibrary;
use App\Services\PortfolioManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function portfolioFixture(): array
{
    Storage::fake('media');
    $category = PortfolioCategory::create(['name' => 'Test Weddings', 'slug' => 'test-weddings', 'active' => true]);
    $images = app(MediaLibrary::class)->upload([UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg')]);
    foreach ($images as $image) {
        $image->update(['client_approved' => true, 'alt_text' => 'Synthetic photograph']);
    }

    return ['title' => 'Test Collection', 'slug' => 'test-collection', 'category_id' => $category->id, 'cover_id' => $images[0]->id, 'display_order' => 0, 'status' => 'draft', 'version' => 0, 'gallery' => array_map(fn ($image) => ['media_id' => $image->id, 'caption' => 'Test caption', 'emphasis' => 'standard'], $images)];
}
it('creates drafts atomically with ordered galleries and protected references', function () {
    $this->actingAs(businessStaff('editor'));
    $data = portfolioFixture();
    $this->post('/admin/portfolio', $data)->assertSessionHasNoErrors();
    $collection = PortfolioCollection::sole();
    expect($collection->version)->toBe(1)->and($collection->images->pluck('media_asset_id')->all())->toBe(array_column($data['gallery'], 'media_id'));
    expect(MediaReference::where('portfolio_collection_id', $collection->id)->count())->toBe(3);
    $this->get('/portfolio/'.$collection->slug)->assertNotFound();
    $this->delete('/admin/media', ['ids' => [$data['cover_id']]])->assertForbidden();
});
it('requires staff access and restricts publication and published edits to admins', function () {
    $data = portfolioFixture();
    $this->post('/admin/portfolio', $data)->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->post('/admin/portfolio', $data)->assertForbidden();
    $this->actingAs(businessStaff('editor'))->post('/admin/portfolio', [...$data, 'status' => 'published'])->assertForbidden();
    $this->actingAs(businessStaff())->post('/admin/portfolio', [...$data, 'status' => 'published'])->assertSessionHasNoErrors();
    $collection = PortfolioCollection::sole();
    $this->actingAs(businessStaff('editor'))->put('/admin/portfolio/'.$collection->id, [...$data, 'status' => 'draft', 'version' => 1])->assertForbidden();
    expect($collection->fresh()->status)->toBe('published');
});
it('rejects unapproved invalid or duplicate attachments and incomplete publication', function () {
    $this->actingAs(businessStaff());
    $data = portfolioFixture();
    $this->post('/admin/portfolio', [...$data, 'status' => 'published', 'cover_id' => null])->assertSessionHasErrors('status');
    $this->post('/admin/portfolio', [...$data, 'gallery' => [['media_id' => 999, 'emphasis' => 'standard']]])->assertSessionHasErrors('gallery.0.media_id');
    $this->post('/admin/portfolio', [...$data, 'gallery' => [$data['gallery'][0], $data['gallery'][0]]])->assertSessionHasErrors('gallery.0.media_id');
    MediaAsset::find($data['cover_id'])->update(['client_approved' => false]);
    $this->post('/admin/portfolio', $data)->assertSessionHasErrors('gallery');
    expect(PortfolioCollection::count())->toBe(0)->and(MediaReference::count())->toBe(0);
});
it('persists reordering and captions and rejects stale updates', function () {
    $this->actingAs(businessStaff('editor'));
    $data = portfolioFixture();
    $this->post('/admin/portfolio', $data);
    $collection = PortfolioCollection::sole();
    $gallery = array_reverse($data['gallery']);
    $gallery[0]['caption'] = 'New caption';
    $this->put('/admin/portfolio/'.$collection->id, [...$data, 'gallery' => $gallery, 'version' => 1])->assertSessionHasNoErrors();
    expect($collection->fresh()->images->pluck('media_asset_id')->all())->toBe(array_column($gallery, 'media_id'));
    $this->put('/admin/portfolio/'.$collection->id, [...$data, 'version' => 1])->assertSessionHasErrors('version');
    expect($collection->fresh()->version)->toBe(2)->and($collection->fresh()->images->first()->caption)->toBe('New caption');
});
it('reserves old slugs and detaches media safely on deletion', function () {
    $this->actingAs(businessStaff());
    $data = portfolioFixture();
    $this->post('/admin/portfolio', $data);
    $collection = PortfolioCollection::sole();
    $this->put('/admin/portfolio/'.$collection->id, [...$data, 'slug' => 'renamed', 'version' => 1])->assertSessionHasNoErrors();
    $this->post('/admin/portfolio', $data)->assertSessionHasErrors('slug');
    $this->delete('/admin/media', ['ids' => [$data['cover_id']]])->assertSessionHasErrors('media');
    $this->delete('/admin/portfolio/'.$collection->id, ['version' => 2])->assertSessionHasNoErrors();
    expect(PortfolioCollection::count())->toBe(0)->and(MediaReference::count())->toBe(0)->and(MediaAsset::count())->toBe(2);
    $this->post('/admin/portfolio', $data)->assertSessionHasErrors('slug');
});
it('manages categories with active state uniqueness usage protection and version checks', function () {
    $this->actingAs(businessStaff('editor'))->post('/admin/portfolio-categories', ['name' => 'Test'])->assertForbidden();
    $this->actingAs(businessStaff());
    $data = ['name' => 'Weddings', 'slug' => 'weddings', 'active' => 1, 'display_order' => 0, 'version' => 0];
    $this->post('/admin/portfolio-categories', $data)->assertSessionHasNoErrors();
    $category = PortfolioCategory::sole();
    $this->post('/admin/portfolio-categories', $data)->assertSessionHasErrors('slug');
    $this->put('/admin/portfolio-categories/'.$category->id, [...$data, 'active' => 0, 'version' => 1])->assertSessionHasNoErrors();
    $this->put('/admin/portfolio-categories/'.$category->id, [...$data, 'version' => 1])->assertSessionHasErrors('version');
    PortfolioCollection::create(['title' => 'Draft', 'slug' => 'draft', 'category_id' => $category->id]);
    $this->delete('/admin/portfolio-categories/'.$category->id, ['version' => 2])->assertSessionHasErrors('category');
});

it('prevents editors bypassing publication approval through shared media metadata', function () {
    $this->actingAs(businessStaff());
    $data = portfolioFixture();
    $collection = app(PortfolioManager::class)->save([...$data, 'status' => 'published']);
    $this->actingAs(businessStaff('editor'))->patch('/admin/media/'.$data['cover_id'], ['title' => 'Changed', 'alt_text' => 'Changed alt', 'caption' => 'Changed', 'client_approved' => 0])->assertForbidden();
    expect(MediaAsset::find($data['cover_id'])->client_approved)->toBeTrue();
    $this->get('/admin/media/'.$data['cover_id'])->assertOk()->assertSee('Admin-approved published');
});

it('returns validation errors rather than exceptions for malformed title and category inputs', function () {
    $this->actingAs(businessStaff());
    $data = portfolioFixture();
    $this->postJson('/admin/portfolio', [...$data, 'title' => ['bad'], 'slug' => ''])->assertUnprocessable()->assertJsonValidationErrors(['title', 'slug']);
    $this->postJson('/admin/portfolio-categories', ['name' => ['bad'], 'slug' => '', 'display_order' => 0, 'active' => 1, 'version' => 0])->assertUnprocessable()->assertJsonValidationErrors(['name', 'slug']);
});
