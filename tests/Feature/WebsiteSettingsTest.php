<?php

use App\Models\AuditEvent;
use App\Models\MediaAsset;
use App\Models\MediaReference;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\MediaLibrary;
use App\Services\PublicMediaAccess;
use App\Services\WebsiteSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('saves approved typed settings and refreshes cached public values with optimistic version checks', function () {
    $this->actingAs(businessStaff());
    $manager = app(WebsiteSettings::class);
    expect($manager->publicValues())->toBe([]);
    $manager->save('general', ['business_name' => 'Synthetic Studio'], 1, true);
    expect($manager->publicValues()['business_name'])->toBe('Synthetic Studio');
    $this->put('/admin/website-settings/general', ['version' => 1, 'approved' => true, 'values' => ['business_name' => 'Stale']])->assertSessionHasErrors('version');
    $manager->save('general', ['business_name' => 'Revised Studio'], 2, true);
    expect($manager->publicValues()['business_name'])->toBe('Revised Studio');
    $manager->save('general', ['business_name' => null], 3, true);
    expect($manager->publicValues()['business_name'])->toBeNull();
    expect(AuditEvent::latest('id')->first()->changes)->not->toHaveKey('business_name');
});
it('restricts website settings and integrations by role', function () {
    $payload = ['version' => 1, 'approved' => true, 'values' => ['business_name' => 'Synthetic']];
    $this->put('/admin/website-settings/general', $payload)->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/admin/website-settings')->assertForbidden();
    $this->actingAs(businessStaff('editor'))->put('/admin/website-settings/general', $payload)->assertForbidden();
    $this->actingAs(businessStaff())->put('/admin/website-settings/integrations', ['version' => 1, 'approved' => true, 'values' => ['ga4_id' => 'G-TEST1234']])->assertForbidden();
    $this->get('/admin/website-settings?group=integrations')->assertNotFound();
    $this->actingAs(businessStaff('super-admin'))->put('/admin/website-settings/integrations', ['version' => 1, 'approved' => true, 'values' => ['google_verification' => 'Synthetic_Public_Token123', 'ga4_id' => 'G-TEST1234']])->assertSessionHasNoErrors();
});
it('rejects arbitrary settings unsafe URLs snippets and malformed tracking identifiers', function ($group, $values) {
    $this->actingAs(businessStaff('super-admin'))->put('/admin/website-settings/'.$group, ['version' => 1, 'approved' => true, 'values' => $values])->assertSessionHasErrors();
    expect(SiteSetting::find(1)->version)->toBe(1);
})->with([
    ['general', ['smtp_password' => 'never-store']], ['general', ['business_name' => '<script>bad</script>']], ['social', ['instagram_url' => 'javascript:alert(1)']], ['social', ['instagram_url' => 'https://instagram.com.evil.test/a']], ['social', ['instagram_url' => 'https://user@instagram.com/a']], ['contact', ['maps_url' => 'http://maps.google.com/a']], ['integrations', ['ga4_id' => 'G-1234<script>']], ['integrations', ['gtm_id' => 'https://evil.test']], ['integrations', ['google_verification' => '<meta name=bad>']], ['integrations', ['analytics_enabled' => true, 'ga4_id' => 'G-TEST1234']],
]);
it('requires explicit public asset approval and real brand references without exposing unrelated masters', function () {
    Storage::fake('media');
    $this->actingAs(businessStaff());
    $photos = app(MediaLibrary::class)->upload([UploadedFile::fake()->image('brand.jpg'), UploadedFile::fake()->image('private.jpg')]);
    foreach ($photos as $p) {
        $p->update(['client_approved' => true, 'alt_text' => 'Synthetic approved asset']);
    }$this->put('/admin/website-settings/branding', ['version' => 1, 'values' => ['logo_id' => $photos[0]->id]])->assertSessionHasErrors('approved');
    app(WebsiteSettings::class)->save('branding', ['logo_id' => $photos[0]->id], 1, true);
    expect(app(PublicMediaAccess::class)->allows($photos[0]))->toBeTrue()->and(app(PublicMediaAccess::class)->allows($photos[1]))->toBeFalse();
    $this->get($photos[0]->editorialUrl('thumb'))->assertOk();
    $this->get('/photographs/'.$photos[0]->id.'/master')->assertNotFound();
    $this->delete('/admin/media', ['ids' => [$photos[0]->id]])->assertSessionHasErrors('media');
    $this->actingAs(businessStaff('editor'))->patch('/admin/media/'.$photos[0]->id, ['title' => 'Changed', 'alt_text' => 'Changed', 'client_approved' => false])->assertForbidden();
    MediaReference::where('site_setting_id', 1)->update(['owner_id' => 999]);
    expect(app(PublicMediaAccess::class)->allows($photos[0]))->toBeFalse();
    MediaReference::where('site_setting_id', 1)->update(['owner_id' => 1]);
    $photos[0]->update(['client_approved' => false]);
    expect(app(PublicMediaAccess::class)->allows($photos[0]->fresh()))->toBeFalse();
    $this->actingAs(businessStaff());
    app(WebsiteSettings::class)->save('branding', [], 2, true);
    expect(MediaReference::where('site_setting_id', 1)->count())->toBe(0)->and(MediaAsset::count())->toBe(2);
});
it('rejects credential-bearing public URLs and generic Google redirect destinations', function () {
    $this->actingAs(businessStaff());
    foreach (['https://maps.google.com/?key=private', 'https://www.google.com/url?q=https://evil.test'] as $url) {
        $this->put('/admin/website-settings/contact', ['version' => 1, 'approved' => true, 'values' => ['maps_url' => $url]])->assertSessionHasErrors();
    }expect(SiteSetting::find(1)->version)->toBe(1);
});
it('bounds brand dimensions to protect the fixed header and requires a square custom favicon', function () {
    Storage::fake('media');
    $this->actingAs(businessStaff());
    $image = app(MediaLibrary::class)->upload([UploadedFile::fake()->image('wide-brand.jpg', 900, 100)])[0];
    $image->update(['client_approved' => true, 'alt_text' => 'Synthetic wide brand']);
    foreach (['logo_id', 'favicon_id'] as $slot) {
        $this->put('/admin/website-settings/branding', ['version' => 1, 'approved' => true, 'values' => [$slot => $image->id]])->assertSessionHasErrors('assets');
    }expect(SiteSetting::find(1)->version)->toBe(1)->and(MediaReference::where('site_setting_id', 1)->count())->toBe(0);
});
it('keeps untouched contact fallbacks but hides explicitly cleared optional public details', function () {
    $this->get('/')->assertOk()->assertSee('info@theleyria.com')->assertSee('WhatsApp Us');
    $this->actingAs(businessStaff());
    app(WebsiteSettings::class)->save('contact', [], 1, true);
    $this->get('/')->assertOk()->assertDontSee('mailto:info@theleyria.com', false)->assertDontSee('WhatsApp Us')->assertDontSee('+60 123 456 789');
    $this->get('/contact')->assertOk()->assertSee('privacy_consent')->assertSee('enquiry privacy notice');
});
it('rejects unknown and dotted settings groups before resolving configuration keys', function () {
    $this->actingAs(businessStaff());
    foreach (['unknown', 'general.business_name', 'integrations.google_verification'] as $group) {
        $this->put('/admin/website-settings/'.$group, ['version' => 1, 'approved' => true, 'values' => []])->assertNotFound();
    }expect(SiteSetting::find(1)->version)->toBe(1);
});
