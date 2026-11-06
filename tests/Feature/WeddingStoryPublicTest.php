<?php

use App\Models\MediaAsset;
use App\Models\PortfolioCategory;
use App\Models\WeddingStoryCategory;
use App\Services\PortfolioManager;
use App\Services\StoryManager;

function allStoryBlocks(array $data): array
{
    $a = $data['cover_id'];
    $b = $data['blocks'][1]['data']['images'][1]['media_id'];

    return [
        ['type' => 'text', 'schema_version' => 1, 'data' => ['heading' => 'An editorial day', 'subheading' => 'Quiet moments', 'text' => '<script>bad()</script>', 'alignment' => 'center', 'quote' => 'A thoughtful note']],
        ['type' => 'image', 'schema_version' => 1, 'data' => ['images' => [['media_id' => $a, 'caption' => 'Full frame']]]],
        ['type' => 'pair', 'schema_version' => 1, 'data' => ['images' => [['media_id' => $a], ['media_id' => $b]], 'layout' => 'asymmetric']],
        ['type' => 'triple', 'schema_version' => 1, 'data' => ['images' => [['media_id' => $a], ['media_id' => $b], ['media_id' => testExtraStoryImage()]]]],
        ['type' => 'image_text', 'schema_version' => 1, 'data' => ['images' => [['media_id' => $a]], 'heading' => 'Together', 'text' => 'A day to remember', 'alignment' => 'left', 'layout' => 'image_right', 'cta_label' => 'Ask us', 'cta_path' => '/contact']],
        ['type' => 'video', 'schema_version' => 1, 'data' => ['video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'poster_id' => $a, 'caption' => 'Our film']],
        ['type' => 'quote', 'schema_version' => 1, 'data' => ['quote' => 'Remember this feeling', 'attribution' => 'Approved words']],
        ['type' => 'gallery', 'schema_version' => 1, 'data' => ['images' => [['media_id' => $b, 'caption' => 'Gallery first'], ['media_id' => $a]]]],
        ['type' => 'divider', 'schema_version' => 1, 'data' => ['spacing' => 'generous']],
    ];
}
function testExtraStoryImage(): int
{
    $media = uploadLibraryImage('third.jpg');
    $media->update(['client_approved' => true, 'alt_text' => 'Third synthetic image']);

    return $media->id;
}

it('renders every structured block and loads no film iframe before consent', function () {
    $this->actingAs(businessStaff());
    $data = storyFixture();
    $blocks = allStoryBlocks($data);
    $story = app(StoryManager::class)->save([...$data, 'blocks' => $blocks, 'status' => 'published', 'content_approved' => true, 'seo_title' => 'Approved story']);
    auth()->logout();
    $this->get('/stories')->assertOk()->assertSee('A story');
    $response = $this->get('/stories/'.$story->slug)->assertOk()->assertSee('Approved story')->assertSee('&lt;script&gt;bad()&lt;/script&gt;', false)->assertDontSee('<script>bad()</script>', false)->assertSee('Load film from YouTube')->assertSee('BlogPosting')->assertSee('Gallery first');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    $this->get('/photographs/'.$data['cover_id'].'/large')->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get('/photographs/'.$data['cover_id'].'/master')->assertNotFound();
    $this->get('/sitemap.xml')->assertOk()->assertSee('/stories/a-story');
});
it('keeps drafts and previews private and supports due scheduled stories', function () {
    $this->actingAs(businessStaff('editor'));
    $data = storyFixture();
    $story = app(StoryManager::class)->save($data);
    $this->get('/admin/stories/'.$story->id.'/preview')->assertOk()->assertSee('Private story preview')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    auth()->logout();
    $this->get('/admin/stories/'.$story->id.'/preview')->assertRedirect('/login');
    $this->get('/stories/a-story')->assertNotFound();
    $this->get('/photographs/'.$data['cover_id'].'/thumb')->assertNotFound();
    $this->actingAs(businessStaff())->put('/admin/stories/'.$story->id, [...$data, 'status' => 'scheduled', 'content_approved' => 1, 'published_at' => now()->addDay()->toIso8601String(), 'version' => 1])->assertSessionHasNoErrors();
    $this->get('/stories/a-story')->assertNotFound();
    $this->travel(2)->days();
    $this->get('/stories/a-story')->assertOk();
});
it('withdraws story pages sitemap and derivatives while permitting private repair after approval revocation', function () {
    $this->actingAs(businessStaff());
    $data = storyFixture();
    $story = app(StoryManager::class)->save([...$data, 'status' => 'published', 'content_approved' => true]);
    MediaAsset::find($data['cover_id'])->update(['client_approved' => false]);
    $this->get('/stories/a-story')->assertNotFound();
    $this->get('/photographs/'.$data['cover_id'].'/full')->assertNotFound();
    $this->get('/sitemap.xml')->assertDontSee('/stories/a-story');
    $this->put('/admin/stories/'.$story->id, [...$data, 'status' => 'draft', 'version' => 1])->assertSessionHasNoErrors();
    $this->put('/admin/stories/'.$story->id, [...$data, 'status' => 'published', 'content_approved' => 1, 'version' => 2])->assertSessionHasErrors('blocks');
});
it('keeps shared portfolio media public independently of story publication and links visible owners both ways', function () {
    $this->actingAs(businessStaff());
    $data = storyFixture();
    $category = PortfolioCategory::create(['name' => 'Portfolio', 'slug' => 'portfolio']);
    $portfolio = app(PortfolioManager::class)->save(['title' => 'Linked portfolio', 'slug' => 'linked-portfolio', 'category_id' => $category->id, 'cover_id' => $data['cover_id'], 'display_order' => 0, 'status' => 'published', 'version' => 0, 'gallery' => [['media_id' => $data['cover_id'], 'emphasis' => 'standard']]]);
    $story = app(StoryManager::class)->save([...$data, 'status' => 'published', 'content_approved' => true, 'portfolio_collection_id' => $portfolio->id]);
    $this->get('/stories/a-story')->assertSee('/portfolio/linked-portfolio');
    $this->get('/portfolio/linked-portfolio')->assertSee('/stories/a-story');
    app(StoryManager::class)->save([...$data, 'status' => 'draft', 'version' => 1, 'portfolio_collection_id' => $portfolio->id], $story->id);
    $this->get('/photographs/'.$data['cover_id'].'/thumb')->assertOk();
    expect($portfolio->fresh()->status)->toBe('published');
    $this->get('/portfolio/linked-portfolio')->assertDontSee('/stories/a-story');
    $portfolio->update(['status' => 'draft']);
    $this->get('/photographs/'.$data['cover_id'].'/thumb')->assertNotFound();
});
it('respects private structured fields and redacts their literal values from SEO and JSON-LD', function () {
    $this->actingAs(businessStaff());
    $data = storyFixture();
    $story = app(StoryManager::class)->save([...$data, 'status' => 'published', 'content_approved' => true, 'couple_names' => 'Hidden Couple', 'location' => 'Hidden Town', 'venue' => 'Hidden Venue', 'event_date' => '2027-02-03', 'seo_title' => 'Hidden Couple at Hidden Venue', 'seo_description' => 'Hidden Town on 2027-02-03']);
    $response = $this->get('/stories/a-story')->assertOk();
    $head = explode('</head>', $response->getContent())[0];
    expect($head)->not->toContain('Hidden Couple')->not->toContain('Hidden Town')->not->toContain('Hidden Venue')->not->toContain('2027-02-03');
    $this->get('/stories/a-story')->assertDontSee('Hidden Couple')->assertDontSee('Hidden Town');
    $this->put('/admin/stories/'.$story->id, [...$data, 'status' => 'published', 'content_approved' => 1, 'version' => 1, 'couple_names' => 'Approved Names', 'location' => 'Approved Place', 'show_couple' => 1, 'show_location' => 1])->assertSessionHasNoErrors();
    $this->get('/stories/a-story')->assertSee('Approved Names')->assertSee('Approved Place');
});
it('reserves former slugs and hides disabled categories archived and unsupported future blocks', function () {
    $this->actingAs(businessStaff());
    $data = storyFixture();
    $story = app(StoryManager::class)->save([...$data, 'status' => 'published', 'content_approved' => true]);
    app(StoryManager::class)->save([...$data, 'slug' => 'renamed-story', 'status' => 'published', 'content_approved' => true, 'version' => 1], $story->id);
    $this->get('/stories/a-story')->assertRedirect('/stories/renamed-story');
    $story->category->update(['active' => false]);
    $this->get('/stories/a-story')->assertNotFound();
    $story->category->update(['active' => true]);
    $story->blocks()->first()->update(['schema_version' => 2]);
    $this->get('/stories/renamed-story')->assertNotFound();
    $this->put('/admin/stories/'.$story->id, [...$data, 'version' => 2])->assertSessionHasErrors('blocks');
    expect($story->blocks()->first()->schema_version)->toBe(2);
});
it('renders editor category forms pagination filters and excludes empty categories', function () {
    $this->actingAs(businessStaff());
    $data = storyFixture();
    $this->get('/admin/stories/create')->assertOk();
    $this->get('/admin/stories')->assertOk();
    $this->get('/admin/story-categories')->assertOk();
    for ($i = 0; $i < 10; $i++) {
        app(StoryManager::class)->save([...$data, 'title' => 'Story '.$i, 'slug' => 'story-'.$i, 'status' => 'published', 'content_approved' => true, 'featured' => $i === 9]);
    }
    WeddingStoryCategory::create(['name' => 'Empty', 'slug' => 'empty', 'active' => true]);
    $this->get('/stories?category=test-stories')->assertOk()->assertViewHas('stories', fn ($items) => $items->count() === 9 && $items->first()->title === 'Story 9')->assertDontSee('Empty');
    $this->get('/stories?page=2')->assertViewHas('stories', fn ($items) => $items->count() === 1);
    $this->get('/stories?category=unknown')->assertDontSee('Story 9');
    $this->get('/stories/story-3')->assertViewHas('related', fn ($items) => $items->count() === 3)->assertViewHas('previous', fn ($item) => $item->slug === 'story-2')->assertViewHas('next', fn ($item) => $item->slug === 'story-4');
});
