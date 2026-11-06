<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\PortfolioCollection;
use App\Models\WeddingStory;
use App\Models\WeddingStoryCategory;
use App\Models\WeddingStorySlug;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class StoryManager
{
    public function save(array $data, ?int $id = null): WeddingStory
    {
        $data = ['cover_id' => null, 'social_image_id' => null, 'portfolio_collection_id' => null, 'video_url' => null, ...$data];
        $schema = app(StoryBlockSchema::class);
        $blocks = $schema->validate($data['blocks'] ?? []);
        try {
            return DB::transaction(function () use ($data, $blocks, $schema, $id) {
                if (! $id && DB::connection()->getDriverName() === 'sqlite') {
                    DB::table('wedding_story_categories')->where('id', $data['category_id'] ?? 0)->update(['version' => DB::raw('version')]);
                }
                $story = $id ? $this->lock($id) : new WeddingStory;
                if ($id && (int) $data['version'] !== $story->version) {
                    $this->fail('version', 'This story changed in another session. Reload before saving.');
                }
                if (! Gate::allows('publish-stories')) {
                    if (($story->exists && $story->status !== 'draft') || $data['status'] !== 'draft') {
                        abort(403);
                    }
                    $data['content_approved'] = false;
                }
                if ($story->exists && $story->blocks()->where(fn ($q) => $q->where('schema_version', '!=', 1)->orWhereNotIn('type', StoryBlockSchema::TYPES))->exists()) {
                    $this->fail('blocks', 'This story contains a newer block schema. Upgrade the editor before saving; its existing content has been preserved.');
                }
                $reserved = WeddingStorySlug::where('slug', $data['slug'])->first();
                if ($reserved && (! $id || $reserved->wedding_story_id !== $id)) {
                    $this->fail('slug', 'This story slug is used or reserved.');
                }
                if (! empty($data['portfolio_collection_id']) && $data['portfolio_collection_id'] != $story->portfolio_collection_id && ! PortfolioCollection::visible()->whereKey($data['portfolio_collection_id'])->exists()) {
                    $this->fail('portfolio_collection_id', 'Choose a currently published portfolio collection.');
                }
                if (! empty($data['video_url'])) {
                    $video = StoryVideo::parse($data['video_url']);
                    if (! $video) {
                        $this->fail('video_url', 'Choose a valid HTTPS YouTube or Vimeo video.');
                    }$data['video_url'] = $video['url'];
                }
                $ids = array_values(array_unique(array_filter([...$schema->mediaIds($blocks), $data['cover_id'] ?? null, $data['social_image_id'] ?? null])));
                sort($ids);
                $old = $story->exists ? $story->mediaReferences()->get() : collect();
                $lockIds = array_unique([...$ids, ...$old->pluck('media_asset_id')->all()]);
                sort($lockIds);
                $library = app(MediaLibrary::class);
                $assets = [];
                foreach ($lockIds as $mediaId) {
                    $assets[$mediaId] = $library->lock($mediaId);
                }
                $publishing = in_array($data['status'], ['published', 'scheduled'], true);
                foreach ($ids as $mediaId) {
                    if ((! $assets[$mediaId]->client_approved || ! $assets[$mediaId]->alt_text) && ($publishing || ! $old->contains('media_asset_id', $mediaId))) {
                        $this->fail('blocks', 'New photographs must have client approval and alternative text. All photographs must be approved to publish.');
                    }
                }
                if ($publishing) {
                    if (empty($data['content_approved']) || empty($data['cover_id']) || ! $blocks || empty($data['category_id']) || ! WeddingStoryCategory::whereKey($data['category_id'])->where('active', true)->exists()) {
                        $this->fail('status', 'Publication requires Admin content/privacy approval, an active category, an approved cover and valid story blocks.');
                    }
                    if ($data['status'] === 'scheduled' && empty($data['published_at'])) {
                        $this->fail('published_at', 'A scheduled story needs a publication date.');
                    }
                    $data['published_at'] = $data['published_at'] ?? now();
                }
                $before = $story->status;
                $story->fill(collect($data)->except(['blocks', 'version'])->all());
                if (! $story->exists) {
                    $story->author_id = auth()->id();
                }$story->updated_by = auth()->id();
                $story->version = $story->exists ? $story->version + 1 : 1;
                $story->save();
                WeddingStorySlug::firstOrCreate(['slug' => $story->slug], ['wedding_story_id' => $story->id]);
                foreach ($old as $ref) {
                    $library->unreference($ref->media_asset_id, 'story', $story->id, $ref->slot);
                }
                $story->blocks()->delete();
                $story->attachments()->delete();
                foreach ($blocks as $position => $block) {
                    $story->blocks()->create([...$block, 'position' => $position]);
                }
                foreach ($ids as $mediaId) {
                    $story->attachments()->create(['media_asset_id' => $mediaId]);
                    $library->reference($mediaId, 'story', $story->id, 'editorial');
                }
                $story->mediaReferences()->update(['wedding_story_id' => $story->id]);
                AuditEvent::record($id ? 'story.updated' : 'story.created', $story, ['version' => $story->version]);
                if ($before !== $story->status) {
                    AuditEvent::record('story.publication_changed', $story, ['before' => $before, 'after' => $story->status, 'published_at' => $story->published_at?->toIso8601String()]);
                }

                return $story;
            }, 3);
        } catch (QueryException $error) {
            if (in_array($error->getCode(), ['23000', '23505', '23503'])) {
                $this->fail('slug', 'A conflicting slug or attachment was saved. Reload and review.');
            }throw $error;
        }
    }

    public function lock(int $id): WeddingStory
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::table('wedding_stories')->where('id', $id)->update(['version' => DB::raw('version')]);
        }

        return WeddingStory::lockForUpdate()->findOrFail($id);
    }

    public function delete(int $id, int $version): void
    {
        Gate::authorize('publish-stories');
        DB::transaction(function () use ($id, $version) {
            $story = $this->lock($id);
            if ($story->version !== $version) {
                $this->fail('version', 'Story changed. Reload before deleting.');
            }foreach ($story->mediaReferences()->orderBy('media_asset_id')->get() as $ref) {
                app(MediaLibrary::class)->unreference($ref->media_asset_id, 'story', $id, $ref->slot);
            }AuditEvent::record('story.deleted', $story);
            $story->delete();
        }, 3);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
