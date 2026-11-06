<?php

use App\Models\JournalArticle;
use App\Models\JournalCategory;
use App\Models\JournalSlug;
use App\Models\MediaAsset;
use App\Models\MediaReference;
use App\Models\User;
use App\Services\JournalBlockSchema;
use App\Services\JournalManager;
use App\Services\MediaLibrary;
use App\Services\StoryBlockSchema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function journalFixture(): array
{
    Storage::fake('media');
    $category = JournalCategory::create(['name' => 'Synthetic planning', 'slug' => 'synthetic-planning']);
    $media = app(MediaLibrary::class)->upload([UploadedFile::fake()->image('journal.jpg')])[0];
    $media->update(['client_approved' => true, 'alt_text' => 'Synthetic Journal photograph']);

    return ['title' => 'Synthetic article', 'slug' => 'synthetic-article', 'excerpt' => 'Public planning excerpt', 'category_id' => $category->id, 'cover_id' => $media->id, 'display_order' => 0, 'status' => 'draft', 'review_status' => 'not_reviewed', 'version' => 0, 'public_author' => 'Private pending author', 'author_bio' => 'Private pending biography', 'author_approved' => false, 'content_approved' => false, 'target_reader' => 'Private target reader', 'editorial_summary' => 'Private editorial summary', 'suggested_links' => 'Private suggested links', 'relations' => [], 'blocks' => [['type' => 'text', 'schema_version' => 1, 'data' => ['heading' => 'A heading', 'text' => 'Public planning advice.', 'alignment' => 'left']], ['type' => 'rich_text', 'schema_version' => 1, 'data' => ['markdown' => '**Considered** photography. [Explore](/journal)', 'alignment' => 'left']], ['type' => 'list', 'schema_version' => 1, 'data' => ['style' => 'bullet', 'items' => ['First point', 'Second point']]]]];
}
function publishedJournal(array $data): array
{
    return [...$data, 'status' => 'published', 'content_approved' => true, 'review_status' => 'approved'];
}
it('creates and edits Journal drafts with real media owners and rejects stale updates', function () {
    $this->actingAs(businessStaff('editor'));
    $d = journalFixture();
    $this->post('/admin/journal', $d)->assertSessionHasNoErrors();
    $a = JournalArticle::sole();
    expect($a->version)->toBe(1)->and($a->mediaReferences()->sole()->journal_article_id)->toBe($a->id)->and($a->attachments()->count())->toBe(1)->and($a->reading_minutes)->toBe(1)->and($a->search_text)->toContain('Considered photography.');
    $this->put('/admin/journal/'.$a->id, [...$d, 'version' => 1, 'blocks' => array_reverse($d['blocks'])])->assertSessionHasNoErrors();
    $this->put('/admin/journal/'.$a->id, [...$d, 'version' => 1])->assertSessionHasErrors('version');
    expect($a->fresh()->version)->toBe(2);
});
it('enforces Journal guest ordinary and Editor boundaries and resets both approvals', function () {
    $d = journalFixture();
    $this->post('/admin/journal', $d)->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->post('/admin/journal', $d)->assertForbidden();
    $this->actingAs(businessStaff('editor'))->post('/admin/journal', publishedJournal($d))->assertForbidden();
    $this->post('/admin/journal', [...publishedJournal($d), 'status' => 'draft', 'author_approved' => true])->assertSessionHasNoErrors();
    $a = JournalArticle::sole();
    expect($a->author_approved)->toBeFalse()->and($a->content_approved)->toBeFalse()->and($a->review_status)->toBe('not_reviewed');
    $this->get('/admin/enquiries')->assertForbidden();
    $this->post('/admin/journal-categories', [])->assertForbidden();
    $this->delete('/admin/journal/'.$a->id, ['version' => 1])->assertForbidden();
});
it('requires approved review active category photography and content for Journal publication', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    foreach ([['content_approved' => false], ['review_status' => 'in_review'], ['blocks' => []], ['cover_id' => null]] as $invalid) {
        $this->post('/admin/journal', [...publishedJournal($d), ...$invalid])->assertSessionHasErrors('status');
    }
    MediaAsset::first()->update(['client_approved' => false]);
    $this->post('/admin/journal', publishedJournal($d))->assertSessionHasErrors('blocks');
    expect(JournalArticle::count())->toBe(0);
});
it('keeps referenced Journal photos deletion protected and old slugs reserved after deletion', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    $a = app(JournalManager::class)->save($d);
    $this->delete('/admin/media', ['ids' => [$d['cover_id']]])->assertSessionHasErrors('media');
    $this->put('/admin/journal/'.$a->id, [...$d, 'slug' => 'renamed-article', 'version' => 1])->assertSessionHasNoErrors();
    $this->delete('/admin/journal/'.$a->id, ['version' => 1])->assertSessionHasErrors('version');
    $this->delete('/admin/journal/'.$a->id, ['version' => 2])->assertSessionHasNoErrors();
    expect(MediaAsset::count())->toBe(1)->and(MediaReference::count())->toBe(0)->and(JournalSlug::count())->toBe(2);
    $this->post('/admin/journal', $d)->assertSessionHasErrors('slug');
});
it('rejects malformed executable and future Journal blocks without overwriting drafts', function (array $block) {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    $a = app(JournalManager::class)->save($d);
    $this->put('/admin/journal/'.$a->id, [...$d, 'version' => 1, 'blocks' => [$block]])->assertSessionHasErrors();
    expect($a->fresh()->version)->toBe(1)->and($a->blocks()->count())->toBe(3);
})->with([
    [['type' => 'script', 'schema_version' => 1, 'data' => ['html' => 'bad']]],
    [['type' => 'text', 'schema_version' => 2, 'data' => ['text' => 'future', 'alignment' => 'left']]],
    [['type' => 'rich_text', 'schema_version' => 1, 'data' => ['markdown' => '<script>alert(1)</script>', 'alignment' => 'left']]],
    [['type' => 'rich_text', 'schema_version' => 1, 'data' => ['markdown' => '[Unsafe](javascript:alert(1))', 'alignment' => 'left']]],
    [['type' => 'rich_text', 'schema_version' => 1, 'data' => ['markdown' => '![Image](https://example.test/a.jpg)', 'alignment' => 'left']]],
    [['type' => 'rich_text', 'schema_version' => 1, 'data' => ['markdown' => '[External](https://example.test)', 'alignment' => 'left']]],
    [['type' => 'list', 'schema_version' => 1, 'data' => ['style' => 'numbered', 'items' => ['a'], 'html' => 'bad']]],
    [['type' => 'video', 'schema_version' => 1, 'data' => ['video_url' => 'https://evil.example/embed/1']]],
    [['type' => 'link', 'schema_version' => 1, 'data' => ['label' => 'Unsafe', 'target_type' => 'url', 'target_id' => 1]]],
]);
it('preserves unsupported stored Journal versions and permits heading-only shared blocks', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    $a = app(JournalManager::class)->save($d);
    $a->blocks()->first()->update(['schema_version' => 2, 'data' => ['future' => 'keep']]);
    $this->put('/admin/journal/'.$a->id, [...$d, 'version' => 1])->assertSessionHasErrors('blocks');
    expect($a->blocks()->first()->data)->toBe(['future' => 'keep']);
    $block = ['type' => 'text', 'schema_version' => 1, 'data' => ['heading' => 'Heading only', 'alignment' => 'left']];
    expect(app(StoryBlockSchema::class)->validate([$block]))->toHaveCount(1)->and(app(JournalBlockSchema::class)->validate([$block]))->toHaveCount(1);
});
it('allows private withdrawal retaining revoked Journal photos and Editors cannot edit published articles', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    $a = app(JournalManager::class)->save(publishedJournal($d));
    $this->actingAs(businessStaff('editor'))->put('/admin/journal/'.$a->id, [...$d, 'version' => 1])->assertForbidden();
    $this->patch('/admin/media/'.$d['cover_id'], ['title' => 'Changed', 'alt_text' => 'Changed', 'client_approved' => false])->assertForbidden();
    MediaAsset::first()->update(['client_approved' => false]);
    $this->actingAs(businessStaff())->put('/admin/journal/'.$a->id, [...$d, 'version' => 1])->assertSessionHasNoErrors();
    expect($a->fresh()->status)->toBe('draft')->and($a->attachments()->count())->toBe(1);
});
it('stores Journal MYT schedules in UTC and rejects missing schedule timestamps', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    $this->post('/admin/journal', [...publishedJournal($d), 'status' => 'scheduled'])->assertSessionHasErrors('published_at');
    $this->post('/admin/journal', [...publishedJournal($d), 'status' => 'scheduled', 'published_at' => '2028-01-02T08:30'])->assertSessionHasNoErrors();
    expect(JournalArticle::sole()->published_at->format('Y-m-d H:i:s'))->toBe('2028-01-02 00:30:00');
});
it('prevents destructive and stale Journal category changes', function () {
    $this->actingAs(businessStaff());
    $d = journalFixture();
    app(JournalManager::class)->save($d);
    $this->delete('/admin/journal-categories/'.$d['category_id'], ['version' => 1])->assertSessionHasErrors('category');
    $c = ['name' => 'Changed', 'slug' => 'changed', 'active' => false, 'display_order' => 1, 'version' => 1];
    $this->put('/admin/journal-categories/'.$d['category_id'], $c)->assertSessionHasNoErrors();
    $this->put('/admin/journal-categories/'.$d['category_id'], $c)->assertSessionHasErrors('version');
    $this->post('/admin/journal-categories', [...$c, 'name' => 'Unused', 'slug' => 'unused', 'version' => 0])->assertSessionHasNoErrors();
    $this->delete('/admin/journal-categories/2', ['version' => 1])->assertSessionHasNoErrors();
});
it('bounds Journal text and block counts while allowing incomplete private drafts', function () {
    $this->actingAs(businessStaff('editor'));
    $d = journalFixture();
    $this->post('/admin/journal', [...$d, 'blocks' => [], 'cover_id' => null, 'category_id' => null])->assertSessionHasNoErrors();
    $a = JournalArticle::sole();
    expect($a->blocks()->count())->toBe(0)->and($a->mediaReferences()->count())->toBe(0);
    $large = ['type' => 'text', 'schema_version' => 1, 'data' => ['text' => str_repeat('word ', 2400), 'alignment' => 'left']];
    $this->put('/admin/journal/'.$a->id, [...$d, 'version' => 1, 'blocks' => array_fill(0, 9, $large)])->assertSessionHasErrors();
    $this->put('/admin/journal/'.$a->id, [...$d, 'version' => 1, 'blocks' => array_fill(0, 51, $d['blocks'][0])])->assertSessionHasErrors('blocks');
    expect($a->fresh()->version)->toBe(1);
    expect(app(JournalBlockSchema::class)->readingMinutes(str_repeat('word ', 401)))->toBe(3);
});
