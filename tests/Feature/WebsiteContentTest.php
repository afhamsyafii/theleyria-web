<?php

use App\Models\ContentPage;
use App\Models\ContentRevision;
use App\Models\MediaReference;
use App\Models\SiteAsset;
use App\Models\User;
use App\Services\MediaLibrary;
use App\Services\PagePublishing;
use App\Services\StoryManager;
use App\Services\WebsiteSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function sitePage(string $key = 'home'): ContentPage
{
    return ContentPage::where('key', $key)->firstOrFail();
}
function legalDraft(string $key = 'privacy'): ContentRevision
{
    return app(PagePublishing::class)->save(sitePage($key)->id, ['title' => 'Synthetic '.ucfirst($key), 'sections' => [['heading' => 'Synthetic test section', 'text' => 'Synthetic **approved** wording. [Contact](/contact)']]], sitePage($key)->version, now('Asia/Kuala_Lumpur')->format('Y-m-d'));
}
it('preserves homepage fallbacks and applies only approved immutable fixed-key revisions', function () {
    $this->get('/')->assertOk()->assertSee('The moments between')->assertSee('the moments')->assertSee('you planned.');
    $this->actingAs(businessStaff('editor'));
    $p = sitePage();
    $m = app(PagePublishing::class);
    $r = $m->save($p->id, ['hero_h1_1' => 'Synthetic approved headline'], 1);
    $this->get('/')->assertDontSee('Synthetic approved headline');
    $this->get('/admin/website-content/'.$p->id.'/preview/'.$r->id)->assertOk()->assertSee('Synthetic approved headline')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->post('/admin/website-content/'.$p->id.'/publish', ['revision' => $r->id, 'version' => 2, 'approved' => true])->assertForbidden();
    $this->actingAs(businessStaff())->post('/admin/website-content/'.$p->id.'/publish', ['revision' => $r->id, 'version' => 2, 'approved' => true])->assertSessionHasNoErrors();
    $this->get('/')->assertSee('Synthetic approved headline');
    $next = $m->save($p->id, ['hero_h1_1' => 'Later private text'], 3);
    $this->get('/')->assertDontSee('Later private text')->assertSee('Synthetic approved headline');
    expect($r->fresh()->data)->toBe(['hero_h1_1' => 'Synthetic approved headline']);
    $m->publish($p->id, $next->id, 4, true);
    $this->get('/')->assertSee('Later private text');
    $m->publish($p->id, $r->id, 5, true);
    $this->get('/')->assertSee('Synthetic approved headline');
    $m->reset($p->id, 6);
    $this->get('/')->assertDontSee('Synthetic approved headline')->assertSee('The moments between');
    expect($p->revisions()->count())->toBe(2);
});
it('rejects unknown fields executable input unsafe destinations and stale content edits', function () {
    $this->actingAs(businessStaff());
    $p = sitePage();
    foreach ([['html' => '<script>bad</script>'], ['hero_h1_1' => '<img src=x onerror=bad()>'], ['cta_1_path' => 'https://evil.test'], ['canonical_path' => '/login']] as $values) {
        $this->post('/admin/website-content/'.$p->id, ['values' => $values, 'version' => 1])->assertSessionHasErrors();
    }$r = app(PagePublishing::class)->save($p->id, ['hero_h1_1' => 'Safe'], 1);
    $this->post('/admin/website-content/'.$p->id, ['values' => ['hero_h1_1' => 'Stale'], 'version' => 1])->assertSessionHasErrors('version');
    $this->post('/admin/website-content/'.$p->id.'/publish', ['revision' => $r->id, 'version' => 1, 'approved' => true])->assertSessionHasErrors('version');
    expect($p->revisions()->count())->toBe(1);
    DB::table('content_revisions')->where('id', $r->id)->update(['schema_version' => 2]);
    $this->post('/admin/website-content/'.$p->id, ['values' => ['hero_h1_1' => 'Overwrite'], 'version' => 2])->assertSessionHasErrors();
    expect($r->fresh()->data['hero_h1_1'])->toBe('Safe');
});
it('requires owner approval effective date and supported legal sections and preserves public revision history', function () {
    $this->get('/privacy-policy')->assertNotFound();
    $this->actingAs(businessStaff('editor'));
    $r = legalDraft();
    $p = sitePage('privacy');
    $this->get('/admin/website-content/'.$p->id.'/preview/'.$r->id)->assertOk()->assertSee('Synthetic Privacy');
    auth()->logout();
    $this->get('/admin/website-content/'.$p->id.'/preview/'.$r->id)->assertRedirect('/login');
    $this->get('/privacy-policy')->assertNotFound();
    $this->actingAs(businessStaff());
    $this->post('/admin/website-content/'.$p->id.'/publish', ['revision' => $r->id, 'version' => 2])->assertSessionHasErrors('approved');
    app(PagePublishing::class)->publish($p->id, $r->id, 2, true);
    $this->get('/privacy-policy')->assertOk()->assertSee('<strong>approved</strong>', false)->assertSee('Effective');
    $this->get('/sitemap.xml')->assertSee('/privacy-policy');
    $this->get('/contact')->assertOk()->assertSee('href="'.route('privacy').'"', false)->assertDontSee('full studio privacy policy is awaiting owner approval');
    $this->get('/about')->assertSee('Privacy Policy');
    $this->post('/admin/website-content/'.$p->id.'/reset', ['version' => 3])->assertForbidden();
    $future = app(PagePublishing::class)->save($p->id, ['title' => 'Future legal', 'sections' => [['heading' => 'Test', 'text' => 'Synthetic only']]], 3, '2099-01-01');
    $this->post('/admin/website-content/'.$p->id.'/publish', ['revision' => $future->id, 'version' => 4, 'approved' => true])->assertSessionHasErrors('effective_date');
    $this->get('/privacy-policy')->assertDontSee('Future legal')->assertSee('Synthetic Privacy');
});
it('keeps page media private in drafts protects all revisions and grants only current real published owners', function () {
    Storage::fake('media');
    $this->actingAs(businessStaff());
    $photo = app(MediaLibrary::class)->upload([UploadedFile::fake()->image('page.jpg')])[0];
    $photo->update(['alt_text' => 'Synthetic asset', 'client_approved' => true]);
    $p = sitePage('about');
    $m = app(PagePublishing::class);
    $r = $m->save($p->id, ['social_image_id' => $photo->id], 1);
    $url = $photo->editorialUrl('large');
    $this->get($url)->assertNotFound();
    $m->publish($p->id, $r->id, 2, true);
    $this->get($url)->assertOk();
    $this->get('/about')->assertSee($url, false);
    $this->actingAs(businessStaff('editor'))->patch('/admin/media/'.$photo->id, ['title' => 'x', 'alt_text' => 'x', 'client_approved' => false])->assertForbidden();
    $this->actingAs(businessStaff());
    MediaReference::where('content_revision_id', $r->id)->update(['owner_type' => 'journal']);
    $this->get($url)->assertNotFound();
    MediaReference::where('content_revision_id', $r->id)->update(['owner_type' => 'page_revision']);
    $m->reset($p->id, 3);
    $this->get($url)->assertNotFound();
    $this->delete('/admin/media', ['ids' => [$photo->id]])->assertSessionHasErrors('media');
    expect(SiteAsset::count())->toBe(1);
    $m->publish($p->id, $r->id, 4, true);
    $photo->update(['client_approved' => false]);
    $this->get($url)->assertNotFound();
    $this->get('/about')->assertDontSee($url, false);
});
it('keeps settings and page SEO hierarchy and public contact details consistent without changing enquiry rules', function () {
    $this->actingAs(businessStaff('super-admin'));
    $manager = app(WebsiteSettings::class);
    $manager->save('integrations', ['seo_title' => 'Global title', 'seo_description' => 'Global description', 'google_verification' => 'Synthetic_Public_Token123'], 1, true);
    $this->get('/')->assertSee('Global title')->assertSee('Synthetic_Public_Token123');
    $this->get('/about')->assertSee('About TheLeyria')->assertDontSee('<title>Global title', false);
    $p = sitePage('about');
    $r = app(PagePublishing::class)->save($p->id, ['seo_title' => 'Specific owner title', 'seo_description' => 'Specific owner description'], 1);
    app(PagePublishing::class)->publish($p->id, $r->id, 2, true);
    $this->get('/about')->assertSee('Specific owner title')->assertSee('Specific owner description');
    $manager->save('contact', ['email' => 'synthetic@example.test', 'phone' => '+60123456789', 'whatsapp' => '60123456789', 'address' => 'Synthetic address', 'hours' => 'Synthetic hours', 'maps_url' => 'https://maps.google.com/?q=synthetic'], 2, true);
    foreach (['/', '/about', '/contact'] as $url) {
        $this->get($url)->assertOk()->assertSee('synthetic@example.test');
    }$this->get('/contact')->assertSee('privacy_consent')->assertSee('honeypot')->assertSee('enquiry privacy notice')->assertSee('service_id')->assertSee('package_id');
});
it('does not load configured analytics until enabled with approved legal policies and visitor consent controls', function () {
    $this->actingAs(businessStaff('super-admin'));
    $settings = app(WebsiteSettings::class);
    $settings->save('integrations', ['ga4_id' => 'G-TEST1234'], 1, true);
    $this->get('/about')->assertDontSee('Analytics is optional.')->assertDontSee('gtag/js');
    foreach (['privacy', 'cookies'] as $key) {
        $r = legalDraft($key);
        app(PagePublishing::class)->publish($r->content_page_id, $r->id, 2, true);
    }$settings->save('integrations', ['ga4_id' => 'G-TEST1234', 'analytics_enabled' => true], 2, true);
    $this->get('/about')->assertSee('Analytics is optional.')->assertSee('Use essential only')->assertDontSee('<script src="https://www.googletagmanager.com', false);
    DB::table('content_revisions')->where('id', sitePage('cookies')->published_revision_id)->update(['schema_version' => 2]);
    $this->get('/about')->assertDontSee('Analytics is optional.');
});
it('renders settings page content revision previews and rejects ordinary staff privilege escalation', function () {
    $this->actingAs(businessStaff('super-admin'));
    foreach (['/admin/website-settings', '/admin/website-settings?group=branding', '/admin/website-settings?group=contact', '/admin/website-settings?group=social', '/admin/website-settings?group=integrations', '/admin/website-content'] as $url) {
        $this->get($url)->assertOk();
    }foreach (ContentPage::all() as $p) {
        $this->get('/admin/website-content/'.$p->id.'/edit')->assertOk();
        if (! config('website-content.'.$p->key.'.legal')) {
            $r = app(PagePublishing::class)->save($p->id, [], 1);
            $this->get('/admin/website-content/'.$p->id.'/preview/'.$r->id)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }
    }$this->actingAs(User::factory()->create())->get('/admin/website-content')->assertForbidden();
});
it('publishes fixed landing heroes without duplicating existing CMS content and retains duplicate process headings', function () {
    $this->actingAs(businessStaff());
    $manager = app(PagePublishing::class);
    foreach (['about', 'experience', 'contact', 'portfolio', 'stories', 'services', 'packages', 'journal', 'faq'] as $key) {
        $p = sitePage($key);
        $r = $manager->save($p->id, ['hero_title' => 'Synthetic '.$key.' hero'], 1);
        $manager->publish($p->id, $r->id, 2, true);
        $this->get(config('website-content.'.$key.'.path'))->assertOk()->assertSee('Synthetic '.$key.' hero');
    }
    $p = sitePage('experience');
    $r = $manager->save($p->id, ['fixed_item_1_title' => 'Same heading', 'fixed_item_2_title' => 'Same heading'], 3);
    $manager->publish($p->id, $r->id, 4, true);
    $html = $this->get('/experience')->assertOk()->getContent();
    expect(substr_count($html, 'Same heading'))->toBe(2)->and(substr_count($html, 'class="editorial-split border-t border-border py-9"'))->toBe(8);
});
it('retains saved revision bodies and never accepts arbitrary template mutation', function () {
    $this->actingAs(businessStaff());
    $r = app(PagePublishing::class)->save(sitePage()->id, ['hero_h1_1' => 'Original immutable draft'], 1);
    expect(fn () => $r->update(['data' => ['hero_h1_1' => 'Overwrite']]))->toThrow(LogicException::class);
    expect(fn () => $r->fresh()->delete())->toThrow(LogicException::class);
    expect($r->fresh()->data['hero_h1_1'])->toBe('Original immutable draft');
    $this->post('/admin/website-content/'.sitePage()->id, ['values' => ['layout' => 'arbitrary-template'], 'version' => 2])->assertSessionHasErrors();
});
it('never loads analytics on existing CMS private previews', function () {
    $this->actingAs(businessStaff('super-admin'));
    foreach (['privacy', 'cookies'] as $key) {
        $revision = legalDraft($key);
        app(PagePublishing::class)->publish($revision->content_page_id, $revision->id, 2, true);
    }app(WebsiteSettings::class)->save('integrations', ['analytics_enabled' => true, 'ga4_id' => 'G-TEST1234'], 1, true);
    $story = app(StoryManager::class)->save(storyFixture());
    $this->get('/about')->assertSee('Analytics is optional.');
    $this->get('/admin/stories/'.$story->id.'/preview')->assertOk()->assertDontSee('Analytics is optional.')->assertDontSee('G-TEST1234');
});
