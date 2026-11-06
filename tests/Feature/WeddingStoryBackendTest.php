<?php

use App\Models\MediaAsset;
use App\Models\MediaReference;
use App\Models\User;
use App\Models\WeddingStory;
use App\Models\WeddingStoryCategory;
use App\Services\MediaLibrary;
use App\Services\StoryManager;
use App\Services\StoryVideo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function storyFixture(): array
{
    Storage::fake('media');
    $category = WeddingStoryCategory::create(['name' => 'Test stories', 'slug' => 'test-stories', 'active' => true]);
    $media = app(MediaLibrary::class)->upload([UploadedFile::fake()->image('story.jpg'), UploadedFile::fake()->image('pair.jpg')]);
    foreach ($media as $image) {
        $image->update(['client_approved' => true, 'alt_text' => 'Synthetic story photograph']);
    }

    return ['title' => 'A story', 'slug' => 'a-story', 'category_id' => $category->id, 'cover_id' => $media[0]->id, 'display_order' => 0, 'status' => 'draft', 'version' => 0, 'content_approved' => false,
        'blocks' => [['type' => 'text', 'schema_version' => 1, 'data' => ['heading' => 'The day', 'text' => 'A thoughtful celebration.', 'alignment' => 'left']], ['type' => 'pair', 'schema_version' => 1, 'data' => ['layout' => 'balanced', 'images' => array_map(fn ($image) => ['media_id' => $image->id, 'caption' => 'Synthetic'], $media)]]]];
}
it('creates versioned story drafts and atomically registers all image owners', function () {
    $this->actingAs(businessStaff('editor'));
    $data = storyFixture();
    $this->post('/admin/stories', $data)->assertSessionHasNoErrors();
    $story = WeddingStory::sole();
    expect($story->blocks->pluck('type')->all())->toBe(['text', 'pair'])->and($story->attachments()->count())->toBe(2)->and($story->mediaReferences()->where('wedding_story_id', $story->id)->count())->toBe(2)->and($story->content_approved)->toBeFalse();
});
it('prevents guest ordinary-user and Editor publication or business access', function () {
    $data = storyFixture();
    $this->post('/admin/stories', $data)->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->post('/admin/stories', $data)->assertForbidden();
    $this->actingAs(businessStaff('editor'))->post('/admin/stories', [...$data, 'status' => 'published', 'content_approved' => true])->assertForbidden();
    $this->get('/admin/enquiries')->assertForbidden();
    $this->post('/admin/story-categories', [])->assertForbidden();
});
it('requires Admin privacy approval and approved photography to publish', function () {
    $this->actingAs(businessStaff());
    $data = storyFixture();
    $this->post('/admin/stories', [...$data, 'status' => 'published'])->assertSessionHasErrors('status');
    $this->post('/admin/stories', [...$data, 'status' => 'published', 'content_approved' => true])->assertSessionHasNoErrors();
    $story = WeddingStory::sole();
    $this->actingAs(businessStaff('editor'))->put('/admin/stories/'.$story->id, [...$data, 'version' => 1])->assertForbidden();
    $this->patch('/admin/media/'.$data['cover_id'], ['title' => 'Changed', 'alt_text' => 'Changed', 'client_approved' => false])->assertForbidden();
});
it('persists block reorder duplication and edits while rejecting stale saves', function () {
    $this->actingAs(businessStaff('editor'));
    $data = storyFixture();
    $this->post('/admin/stories', $data);
    $story = WeddingStory::sole();
    $blocks = array_reverse($data['blocks']);
    $blocks[] = $data['blocks'][0];
    $blocks[2]['data']['heading'] = 'Duplicate edit';
    $this->put('/admin/stories/'.$story->id, [...$data, 'blocks' => $blocks, 'version' => 1])->assertSessionHasNoErrors();
    expect($story->fresh()->blocks->pluck('type')->all())->toBe(['pair', 'text', 'text']);
    $this->put('/admin/stories/'.$story->id, [...$data, 'version' => 1])->assertSessionHasErrors('version');
    expect($story->fresh()->version)->toBe(2);
});
it('protects story references and safely releases them without deleting photography', function () {
    $this->actingAs(businessStaff());
    $data = storyFixture();
    $story = app(StoryManager::class)->save($data);
    $this->delete('/admin/media', ['ids' => [$data['cover_id']]])->assertSessionHasErrors('media');
    $this->delete('/admin/stories/'.$story->id, ['version' => 1])->assertSessionHasNoErrors();
    expect(WeddingStory::count())->toBe(0)->and(MediaReference::count())->toBe(0)->and(MediaAsset::count())->toBe(2);
    $this->post('/admin/stories', $data)->assertSessionHasErrors('slug');
});
it('rejects executable block data invalid schemas unsafe videos and image counts', function (array $block) {
    $this->actingAs(businessStaff());
    $data = storyFixture();
    $this->post('/admin/stories', [...$data, 'blocks' => [$block]])->assertSessionHasErrors();
    expect(WeddingStory::count())->toBe(0)->and(MediaReference::count())->toBe(0);
})->with([
    [['type' => 'script', 'schema_version' => 1, 'data' => ['html' => '<script>bad</script>']]],
    [['type' => 'text', 'schema_version' => 2, 'data' => ['text' => 'Future', 'alignment' => 'left']]],
    [['type' => 'text', 'schema_version' => 1, 'data' => ['text' => 'Safe', 'alignment' => 'left', 'html' => '<script>bad</script>']]],
    [['type' => 'video', 'schema_version' => 1, 'data' => ['video_url' => 'https://evil.example/embed/123']]],
    [['type' => 'video', 'schema_version' => 1, 'data' => ['video_url' => 'javascript:alert(1)']]],
    [['type' => 'pair', 'schema_version' => 1, 'data' => ['images' => [], 'layout' => 'balanced']]],
]);
it('validates supported YouTube and Vimeo URLs without fetching remote content', function () {
    expect(StoryVideo::parse('https://www.youtube.com/watch?v=dQw4w9WgXcQ')['embed'])->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ');
    expect(StoryVideo::parse('https://vimeo.com/123456')['embed'])->toBe('https://player.vimeo.com/video/123456?dnt=1');
    foreach (['https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ', 'https://user@youtube.com/watch?v=dQw4w9WgXcQ', 'https://youtube.com:8080/watch?v=dQw4w9WgXcQ', 'http://youtu.be/dQw4w9WgXcQ'] as $url) {
        expect(StoryVideo::parse($url))->toBeNull();
    }
});

it('saves empty drafts but requires a complete approved story before publishing', function () {
    $this->actingAs(businessStaff('editor'));
    $data = storyFixture();
    $this->post('/admin/stories', [...$data, 'blocks' => [], 'cover_id' => null])->assertSessionHasNoErrors();
    $story = WeddingStory::sole();
    expect($story->attachments()->count())->toBe(0);
    $this->actingAs(businessStaff())->put('/admin/stories/'.$story->id, [...$data, 'blocks' => [], 'status' => 'published', 'content_approved' => true, 'version' => 1])->assertSessionHasErrors('status');
});
it('manages story categories safely and resets approval when an Editor changes a draft', function () {
    $this->actingAs(businessStaff());
    $data = storyFixture();
    $story = app(StoryManager::class)->save([...$data, 'content_approved' => true]);
    $this->actingAs(businessStaff('editor'))->put('/admin/stories/'.$story->id, [...$data, 'content_approved' => true, 'version' => 1])->assertSessionHasNoErrors();
    expect($story->fresh()->content_approved)->toBeFalse();
    $this->actingAs(businessStaff())->put('/admin/story-categories/'.$data['category_id'], ['name' => 'Changed', 'slug' => 'test-stories', 'description' => 'New description', 'active' => 0, 'display_order' => 2, 'version' => 1])->assertSessionHasNoErrors();
    $this->delete('/admin/story-categories/'.$data['category_id'], ['version' => 2])->assertSessionHasErrors('category');
    $this->put('/admin/story-categories/'.$data['category_id'], ['name' => 'Stale', 'slug' => 'test-stories', 'active' => 1, 'display_order' => 0, 'version' => 1])->assertSessionHasErrors('version');
});

it('rejects unsafe CTAs and non-list blocks without losing existing story content', function () {
    $this->actingAs(businessStaff());
    $data = storyFixture();
    $story = app(StoryManager::class)->save($data);
    $block = ['type' => 'image_text', 'schema_version' => 1, 'data' => ['images' => [['media_id' => $data['cover_id']]], 'heading' => 'Safe', 'alignment' => 'left', 'layout' => 'image_left', 'cta_label' => 'Click', 'cta_path' => 'javascript:alert(1)']];
    $this->put('/admin/stories/'.$story->id, [...$data, 'version' => 1, 'blocks' => [$block]])->assertSessionHasErrors('blocks.0');
    $this->put('/admin/stories/'.$story->id, [...$data, 'version' => 1, 'blocks' => ['bad' => $data['blocks'][0]]])->assertSessionHasErrors('blocks');
    expect($story->fresh()->blocks()->count())->toBe(2)->and($story->fresh()->version)->toBe(1);
});
it('can remove an editorial block and replace a gallery without leaving stale references', function () {
    $this->actingAs(businessStaff('editor'));
    $data = storyFixture();
    $story = app(StoryManager::class)->save($data);
    $this->put('/admin/stories/'.$story->id, [...$data, 'version' => 1, 'blocks' => [$data['blocks'][0]]])->assertSessionHasNoErrors();
    expect($story->fresh()->blocks()->count())->toBe(1)->and($story->fresh()->attachments()->count())->toBe(1)->and($story->fresh()->mediaReferences()->count())->toBe(1);
});
