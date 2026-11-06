<?php

use App\Models\JournalCategory;
use App\Models\MediaAsset;
use App\Models\MediaReference;
use App\Models\Offering;
use App\Models\OfferingCategory;
use App\Models\User;
use App\Services\JournalManager;

it('keeps drafts previews authors and private editorial aids out of Journal public delivery', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    $a = app(JournalManager::class)->save($d);
    $this->get('/admin/journal/'.$a->id.'/preview')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertDontSee('Private pending author')->assertDontSee('Private pending biography');
    auth()->logout();
    $this->get('/admin/journal/'.$a->id.'/preview')->assertRedirect('/login');
    $this->get('/journal/'.$a->slug)->assertNotFound();
    $this->get('/journal')->assertOk()->assertDontSee($d['title']);
    $this->actingAs(businessStaff())->put('/admin/journal/'.$a->id, [...publishedJournal($d), 'version' => 1])->assertSessionHasNoErrors();
    auth()->logout();
    $response = $this->get('/journal/'.$a->slug)->assertOk()->assertHeader('Cache-Control', 'max-age=0, no-store, private')->assertSee('BlogPosting')->assertSee('TheLeyria')->assertSee('<strong>Considered</strong>', false)->assertDontSee('Private pending author')->assertDontSee('Private pending biography')->assertDontSee('Private target reader')->assertDontSee('Private editorial summary')->assertDontSee('Private suggested links');
    expect($response->getContent())->not->toContain('admin@example');
    $this->actingAs(businessStaff())->put('/admin/journal/'.$a->id, [...publishedJournal($d), 'version' => 2, 'author_approved' => true])->assertSessionHasNoErrors();
    $this->get('/journal/'.$a->slug)->assertSee('Private pending author')->assertSee('Private pending biography');
});
it('searches only visible Journal public title excerpt body and category with filters pagination', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    $manager = app(JournalManager::class);
    $a = $manager->save(publishedJournal($d));
    $manager->save([...$d, 'slug' => 'private-draft', 'title' => 'Private secret draft']);
    foreach (['planning', 'Considered', 'excerpt', 'Synthetic'] as $search) {
        $this->get('/journal?search='.urlencode($search))->assertOk()->assertSee($a->title)->assertDontSee('Private secret draft');
    }foreach (['Private target reader', 'Private pending author', 'Private editorial summary'] as $search) {
        $this->get('/journal?search='.urlencode($search))->assertDontSee($a->title)->assertSee('No published articles match');
    }
    $this->get('/journal?category=synthetic-planning&search=planning')->assertSee($a->title);
    $this->get('/journal?category=unknown')->assertDontSee($a->title);
    for ($i = 0; $i < 10; $i++) {
        $manager->save([...publishedJournal($d), 'title' => 'Pagination '.$i, 'slug' => 'pagination-'.$i]);
    }$this->get('/journal?search=Public&category=synthetic-planning')->assertSee('page=2', false)->assertSee('search=Public', false)->assertSee('category=synthetic-planning', false);
    $this->get('/journal?page=2')->assertOk()->assertSee('Pagination');
});
it('enforces Journal schedule category approval archive and future schema visibility at query time', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    $a = app(JournalManager::class)->save([...publishedJournal($d), 'status' => 'scheduled', 'published_at' => now()->addHour()]);
    $this->get('/journal/'.$a->slug)->assertNotFound();
    $this->travel(2)->hours();
    $this->get('/journal/'.$a->slug)->assertOk();
    JournalCategory::first()->update(['active' => false]);
    $this->get('/journal/'.$a->slug)->assertNotFound();
    JournalCategory::first()->update(['active' => true]);
    $a->update(['status' => 'archived']);
    $this->get('/journal/'.$a->slug)->assertNotFound();
    $a->update(['status' => 'published']);
    $a->blocks()->first()->update(['schema_version' => 2]);
    $this->get('/journal/'.$a->slug)->assertNotFound();
});
it('emits current Journal canonical SEO and sitemap and redirects reserved slugs only while visible', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    $manager = app(JournalManager::class);
    $a = $manager->save([...publishedJournal($d), 'seo_title' => 'Owner approved SEO', 'seo_description' => 'Owner approved description']);
    $this->get('/journal/'.$a->slug)->assertOk()->assertSee('Owner approved SEO')->assertSee('Owner approved description')->assertSee('rel="canonical" href="'.$a->publicUrl().'"', false)->assertSee('og:image', false)->assertSee('property="og:type" content="article"', false);
    $this->get('/sitemap.xml')->assertOk()->assertSee($a->publicUrl(), false);
    $manager->save([...publishedJournal($d), 'slug' => 'new-article', 'version' => 1], $a->id);
    $this->get('/journal/'.$d['slug'])->assertStatus(302)->assertRedirect('/journal/new-article')->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    $manager->save([...$d, 'slug' => 'new-article', 'version' => 2], $a->id);
    $this->get('/journal/'.$d['slug'])->assertNotFound();
    $this->get('/sitemap.xml')->assertDontSee('http://localhost/journal/new-article', false);
});
it('requires actual Journal attachment registry owner and approval for public derivatives and keeps masters private', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    $manager = app(JournalManager::class);
    $a = $manager->save(publishedJournal($d));
    $image = MediaAsset::find($d['cover_id']);
    $url = $image->editorialUrl('thumb');
    $this->get($url)->assertOk();
    $this->get('/photographs/'.$image->id.'/master')->assertNotFound();
    $this->get('/storage/media/'.$image->storage_key.'/original.jpg')->assertForbidden();
    MediaReference::where('journal_article_id', $a->id)->update(['owner_id' => $a->id + 1]);
    $this->get($url)->assertNotFound();
    MediaReference::where('journal_article_id', $a->id)->update(['owner_id' => $a->id]);
    $a->attachments()->delete();
    $this->get($url)->assertNotFound();
    $a->attachments()->create(['media_asset_id' => $image->id]);
    $this->get($url)->assertOk();
    $image->update(['client_approved' => false]);
    $this->get($url)->assertNotFound();
    $image->update(['client_approved' => true]);
    $other = $manager->save([...publishedJournal($d), 'slug' => 'shared-owner', 'title' => 'Other owner']);
    $manager->save([...$d, 'version' => 1], $a->id);
    $this->get($url)->assertOk();
    $manager->save([...$d, 'slug' => 'shared-owner', 'title' => 'Other owner', 'version' => 1], $other->id);
    $this->get($url)->assertNotFound();
});
it('uses typed visible Journal relations and hides withdrawn target labels without hiding source articles', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    $manager = app(JournalManager::class);
    $target = $manager->save([...publishedJournal($d), 'title' => 'Related public article', 'slug' => 'related-public']);
    $blocks = [...$d['blocks'], ['type' => 'link', 'schema_version' => 1, 'data' => ['label' => 'Contextual target label', 'target_type' => 'article', 'target_id' => $target->id]]];
    $source = $manager->save([...publishedJournal($d), 'blocks' => $blocks, 'relations' => [['kind' => 'article', 'target_id' => $target->id]]]);
    $this->get($source->publicUrl())->assertOk()->assertSee('Related public article')->assertSee('Contextual target label');
    $this->get('/journal?search=Contextual')->assertDontSee($source->title);
    expect($source->contentRelations()->where('related_article_id', $target->id)->count())->toBe(2);
    $target->update(['status' => 'draft']);
    $this->get($source->publicUrl())->assertOk()->assertDontSee('Related public article')->assertDontSee('Contextual target label');
    $this->post('/admin/journal', [...publishedJournal($d), 'slug' => 'invalid-target', 'relations' => [['kind' => 'article', 'target_id' => $target->id]]])->assertSessionHasErrors('relations');
    $manager->delete($target->id, 1);
    $this->put('/admin/journal/'.$source->id, [...publishedJournal($d), 'blocks' => $blocks, 'relations' => [['kind' => 'article', 'target_id' => $target->id]], 'version' => 1])->assertSessionHasNoErrors();
    $this->get($source->publicUrl())->assertOk()->assertDontSee('Contextual target label');
});
it('rejects Journal self associations and wrong-kind or nonexistent relations', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    $a = app(JournalManager::class)->save(publishedJournal($d));
    $this->put('/admin/journal/'.$a->id, [...publishedJournal($d), 'version' => 1, 'relations' => [['kind' => 'article', 'target_id' => $a->id]]])->assertSessionHasErrors('relations');
    $this->post('/admin/journal', [...$d, 'slug' => 'wrong', 'relations' => [['kind' => 'service', 'target_id' => 999]]])->assertSessionHasErrors('relations');
    $this->post('/admin/journal', [...$d, 'slug' => 'wrong', 'relations' => [['kind' => 'article', 'target_id' => $a->id], ['kind' => 'article', 'target_id' => $a->id]]])->assertSessionHasErrors('relations');
});
it('renders Journal admin and categories and maintains safe old input after validation', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    $a = app(JournalManager::class)->save($d);
    foreach (['/admin/journal', '/admin/journal?sort=title', '/admin/journal?sort=updated', '/admin/journal/create', '/admin/journal/'.$a->id.'/edit', '/admin/journal-categories'] as $url) {
        $this->get($url)->assertOk();
    }$this->from('/admin/journal/'.$a->id.'/edit')->put('/admin/journal/'.$a->id, [...$d, 'version' => 1, 'title' => ['bad'], 'blocks' => 'invalid', 'published_at' => '2028-01-02T08:30'])->assertSessionHasErrors();
    $this->get('/admin/journal/'.$a->id.'/edit')->assertOk()->assertSee('2028-01-02T08:30', false);
});
it('relates Journal to correctly typed services and packages without changing prices or snapshots', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    $ids = [];
    foreach (['service', 'package'] as $kind) {
        $category = OfferingCategory::create(['kind' => $kind, 'name' => 'Synthetic '.$kind, 'slug' => $kind]);
        $target = Offering::create(['kind' => $kind, 'name' => 'Related '.$kind, 'slug' => 'related-'.$kind, 'category_id' => $category->id, 'cover_id' => $d['cover_id'], 'status' => 'published', 'published_at' => now(), 'content_approved' => true, 'price_mode' => 'hidden', 'base_price' => '100.00', 'currency' => 'MYR']);
        $ids[$kind] = $target->id;
    }
    $data = [...publishedJournal($d), 'relations' => [['kind' => 'service', 'target_id' => $ids['service']], ['kind' => 'package', 'target_id' => $ids['package']]]];
    $article = app(JournalManager::class)->save($data);
    $this->get($article->publicUrl())->assertOk()->assertSee('Related service')->assertSee('Related package')->assertDontSee('100.00');
    expect($article->contentRelations()->pluck('offering_id')->all())->toBe(array_values($ids));
    $this->put('/admin/journal/'.$article->id, [...$data, 'version' => 1, 'relations' => [['kind' => 'package', 'target_id' => $ids['service']]]])->assertSessionHasErrors('relations');
    Offering::find($ids['service'])->update(['status' => 'draft']);
    $this->get($article->publicUrl())->assertOk()->assertDontSee('Related service')->assertSee('Related package');
    $this->actingAs(User::factory()->create())->get('/admin/journal/'.$article->id.'/preview')->assertForbidden();
});
