<?php

use App\Models\MediaAsset;
use App\Models\MediaReference;
use App\Models\Offering;
use App\Models\OfferingCategory;
use App\Models\OfferingSlug;
use App\Models\PackageAddon;
use App\Models\User;
use App\Services\MediaLibrary;
use App\Services\OfferingManager;
use App\Services\OfferingPrice;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function offeringFixture(string $kind = 'service'): array
{
    Storage::fake('media');
    auth()->setUser(businessStaff());
    $category = OfferingCategory::create(['kind' => $kind, 'name' => 'Synthetic category', 'slug' => 'qa-'.$kind]);
    $image = app(MediaLibrary::class)->upload([UploadedFile::fake()->image('qa.jpg', 900, 600)])[0];
    $image->update(['client_approved' => true, 'alt_text' => 'Approved synthetic photograph']);

    return ['name' => 'Synthetic '.$kind, 'slug' => 'synthetic-'.$kind, 'category_id' => $category->id, 'cover_id' => $image->id, 'excerpt' => 'Synthetic content only.', 'description' => 'A controlled editorial description.', 'gallery' => [['media_id' => $image->id, 'caption' => 'Caption']], 'lists' => ['features' => ['First feature', 'Second feature'], 'inclusions' => ['Approved inclusion']], 'display_order' => 0, 'version' => 0, 'status' => 'draft', ...($kind === 'package' ? ['price_mode' => 'quotation', 'currency' => 'MYR'] : [])];
}

it('creates updates orders and deletes both offering types with real references', function (string $kind) {
    $data = offeringFixture($kind);
    $this->post('/admin/catalog/'.$kind, $data)->assertRedirect()->assertSessionHasNoErrors();
    $offering = Offering::sole();
    expect($offering->kind)->toBe($kind)->and($offering->version)->toBe(1)->and($offering->mediaReferences()->sole()->offering_id)->toBe($offering->id);
    $changed = [...$data, 'version' => 1, 'lists' => ['features' => ['Second feature', 'First feature'], 'exclusions' => ['Not included']]];
    $this->put('/admin/catalog/'.$kind.'/'.$offering->id, $changed)->assertRedirect()->assertSessionHasNoErrors();
    expect($offering->fresh()->items('features')->all())->toBe(['Second feature', 'First feature']);
    $this->put('/admin/catalog/'.$kind.'/'.$offering->id, $changed)->assertSessionHasErrors('version');
    $this->delete('/admin/catalog/'.$kind.'/'.$offering->id, ['version' => 2])->assertRedirect()->assertSessionHasNoErrors();
    expect(MediaAsset::count())->toBe(1)->and(OfferingSlug::where('slug', $data['slug'])->sole()->offering_id)->toBeNull()->and(MediaReference::count())->toBe(0);
    $this->post('/admin/catalog/'.$kind, $data)->assertSessionHasErrors('slug');
})->with(['service', 'package']);

it('enforces guest ordinary user and Editor publication boundaries', function () {
    $data = offeringFixture();
    auth()->logout();
    $this->post('/admin/catalog/service', $data)->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->post('/admin/catalog/service', $data)->assertForbidden();
    $this->actingAs(businessStaff('editor'))->post('/admin/catalog/service', [...$data, 'status' => 'published', 'content_approved' => 1])->assertForbidden();
    $this->post('/admin/catalog/service', $data)->assertRedirect()->assertSessionHasNoErrors();
    $offering = Offering::sole();
    $this->post('/admin/add-ons', [])->assertForbidden();
    $this->post('/admin/catalog/service/categories', [])->assertForbidden();
    $this->delete('/admin/catalog/service/'.$offering->id, ['version' => 1])->assertForbidden();
    $this->get('/admin/enquiries')->assertForbidden();
    $this->actingAs(businessStaff())->put('/admin/catalog/service/'.$offering->id, [...$data, 'status' => 'published', 'content_approved' => 1, 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs(businessStaff('editor'))->put('/admin/catalog/service/'.$offering->id, [...$data, 'version' => 2])->assertForbidden();
});

it('requires category cover image approval content approval and scheduled time', function () {
    $data = offeringFixture('package');
    foreach ([['content_approved' => false], ['cover_id' => null], ['category_id' => null], ['status' => 'scheduled', 'published_at' => null]] as $invalid) {
        $this->post('/admin/catalog/package', [...$data, 'status' => 'published', 'content_approved' => true, ...$invalid])->assertSessionHasErrors();
    }
    OfferingCategory::first()->update(['active' => false]);
    $this->post('/admin/catalog/package', [...$data, 'status' => 'published', 'content_approved' => true])->assertSessionHasErrors('status');
    MediaAsset::first()->update(['client_approved' => false]);
    $this->post('/admin/catalog/package', $data)->assertSessionHasErrors('gallery');
    expect(Offering::count())->toBe(0);
});

it('resets draft approval for Editors and retains revoked media only for private repair', function () {
    $data = offeringFixture();
    $item = app(OfferingManager::class)->save('service', [...$data, 'content_approved' => true]);
    $this->actingAs(businessStaff('editor'))->put('/admin/catalog/service/'.$item->id, [...$data, 'version' => 1, 'content_approved' => 1])->assertRedirect()->assertSessionHasNoErrors();
    expect($item->fresh()->content_approved)->toBeFalse();
    MediaAsset::first()->update(['client_approved' => false]);
    $this->put('/admin/catalog/service/'.$item->id, [...$data, 'version' => 2])->assertRedirect()->assertSessionHasNoErrors();
    $this->actingAs(businessStaff())->put('/admin/catalog/service/'.$item->id, [...$data, 'version' => 3, 'status' => 'published', 'content_approved' => true])->assertSessionHasErrors('gallery');
});

it('validates precise money and never relabels or exposes hidden prices', function () {
    $data = offeringFixture('package');
    foreach (['12.345', '-1.00', '1e3', '100000000.00', 100.2] as $price) {
        $this->post('/admin/catalog/package', [...$data, 'base_price' => $price, 'price_mode' => 'exact'])->assertSessionHasErrors('base_price');
    }
    $this->post('/admin/catalog/package', [...$data, 'currency' => 'USD'])->assertSessionHasErrors('currency');
    $this->post('/admin/catalog/package', [...$data, 'price_mode' => 'exact'])->assertSessionHasErrors('base_price');
    $this->post('/admin/catalog/package', [...$data, 'price_mode' => 'starting', 'base_price' => '12345.67', 'currency' => 'SGD'])->assertRedirect()->assertSessionHasNoErrors();
    $item = Offering::sole();
    expect($item->base_price)->toBe('12345.67')->and($item->priceLabel())->toBe('Starting from SGD 12,345.67');
    expect(OfferingPrice::label('hidden', '12345.67', 'MYR'))->toBeNull()->and(OfferingPrice::label('quotation', '12345.67', 'SGD'))->toBe('Request quotation')->and(OfferingPrice::format('0.00', 'MYR'))->toBe('MYR 0.00');
});

it('rejects cross-kind categories malformed content and invalid relationships', function () {
    $data = offeringFixture();
    $category = OfferingCategory::create(['kind' => 'package', 'name' => 'Packages', 'slug' => 'packages']);
    $this->post('/admin/catalog/service', [...$data, 'category_id' => $category->id])->assertSessionHasErrors('category_id');
    foreach ([['gallery' => [['media_id' => $data['cover_id'], 'html' => 'bad']]], ['lists' => ['html' => ['bad']]], ['lists' => ['features' => [str_repeat('x', 501)]]], ['gallery' => ['bad' => ['media_id' => $data['cover_id']]]], ['base_price' => '42.00']] as $invalid) {
        $this->post('/admin/catalog/service', [...$data, ...$invalid])->assertSessionHasErrors();
    }
    $this->post('/admin/catalog/service', [...$data, 'name' => ['bad'], 'slug' => null])->assertSessionHasErrors('name');
    $draft = app(OfferingManager::class)->save('service', $data);
    $package = [...$data, 'name' => 'Package', 'slug' => 'package', 'category_id' => $category->id, 'currency' => 'MYR', 'price_mode' => 'quotation', 'service_ids' => [$draft->id]];
    $this->post('/admin/catalog/package', $package)->assertSessionHasErrors('service_ids');
});

it('manages categories and add-ons with optimistic versions and reference protection', function () {
    $data = offeringFixture('package');
    $category = ['name' => 'Additional', 'slug' => 'additional', 'description' => 'Notes', 'display_order' => 0, 'active' => true, 'version' => 0];
    $this->post('/admin/catalog/package/categories', $category)->assertRedirect()->assertSessionHasNoErrors();
    $id = OfferingCategory::where('slug', 'additional')->value('id');
    $this->put('/admin/catalog/package/categories/'.$id, [...$category, 'version' => 1, 'active' => false])->assertRedirect()->assertSessionHasNoErrors();
    $this->put('/admin/catalog/package/categories/'.$id, [...$category, 'version' => 1])->assertSessionHasErrors('version');
    $this->delete('/admin/catalog/package/categories/'.$id, ['version' => 2])->assertRedirect()->assertSessionHasNoErrors();
    $addon = ['name' => 'Synthetic optional addition', 'description' => 'No live offering', 'price' => '125.50', 'currency' => 'SGD', 'show_price' => true, 'active' => true, 'display_order' => 0, 'version' => 0];
    $this->post('/admin/add-ons', $addon)->assertRedirect()->assertSessionHasNoErrors();
    $addition = PackageAddon::sole();
    expect($addition->priceLabel())->toBe('SGD 125.50');
    $this->post('/admin/catalog/package', [...$data, 'addon_ids' => [$addition->id]])->assertRedirect()->assertSessionHasNoErrors();
    $this->delete('/admin/add-ons/'.$addition->id, ['version' => 1])->assertSessionHasErrors('addon');
    $this->put('/admin/add-ons/'.$addition->id, [...$addon, 'active' => false, 'show_price' => false, 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
    $this->put('/admin/add-ons/'.$addition->id, [...$addon, 'version' => 1])->assertSessionHasErrors('version');
    $this->delete('/admin/catalog/package/categories/'.$data['category_id'], ['version' => 1])->assertSessionHasErrors('category');
    $this->delete('/admin/catalog/package/'.Offering::sole()->id, ['version' => 1])->assertRedirect()->assertSessionHasNoErrors();
    $this->delete('/admin/add-ons/'.$addition->id, ['version' => 2])->assertRedirect()->assertSessionHasNoErrors();
});

it('protects attached media and prevents Editor changes to published offering images', function () {
    $data = offeringFixture();
    $item = app(OfferingManager::class)->save('service', [...$data, 'status' => 'published', 'content_approved' => true]);
    $this->actingAs(businessStaff('editor'))->patch('/admin/media/'.$data['cover_id'], ['title' => 'Changed', 'alt_text' => 'Changed', 'client_approved' => true])->assertForbidden();
    $this->actingAs(businessStaff());
    expect(fn () => app(MediaLibrary::class)->delete([$data['cover_id']]))->toThrow(ValidationException::class);
    $item->update(['status' => 'draft']);
    expect(fn () => app(MediaLibrary::class)->delete([$data['cover_id']]))->toThrow(ValidationException::class);
});

it('requires an amount for a displayed add-on and recovers its submitted form after validation', function () {
    $data = offeringFixture('package');
    $this->from('/admin/add-ons')->post('/admin/add-ons', ['name' => 'Retained addition', 'price' => null, 'currency' => 'SGD', 'show_price' => true, 'display_order' => 0, 'version' => 0])->assertSessionHasErrors('price');
    $this->get('/admin/add-ons')->assertOk()->assertSee('Retained addition')->assertSee('SGD</option>', false);
    expect(PackageAddon::count())->toBe(0);
});
