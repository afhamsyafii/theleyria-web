<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\JournalArticle;
use App\Models\JournalCategory;
use App\Models\JournalSlug;
use App\Models\MediaReference;
use App\Models\Offering;
use App\Models\PortfolioCollection;
use App\Models\WeddingStory;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class JournalManager
{
    public function save(array $data, ?int $id = null): JournalArticle
    {
        Gate::authorize('manage-journal');
        $schema = app(JournalBlockSchema::class);
        $blocks = $schema->validate($data['blocks']);
        $text = $schema->text($blocks);
        try {
            return DB::transaction(function () use ($data, $id, $schema, $blocks, $text) {
                if (! $id && DB::connection()->getDriverName() === 'sqlite') {
                    DB::table('journal_categories')->where('id', $data['category_id'] ?? 0)->update(['version' => DB::raw('version')]);
                }
                $item = $id ? $this->lock($id) : new JournalArticle;
                CommunityPublishing::checkVersion($item, (int) $data['version']);
                if (! Gate::allows('publish-journal')) {
                    abort_if(($item->exists && $item->status !== 'draft') || $data['status'] !== 'draft', 403);
                    $data['content_approved'] = false;
                    $data['author_approved'] = false;
                    $data['review_status'] = 'not_reviewed';
                }
                if ($item->exists && $item->blocks()->where(fn ($q) => $q->where('schema_version', '!=', 1)->orWhereNotIn('type', JournalBlockSchema::TYPES))->exists()) {
                    CommunityPublishing::fail('blocks', 'This article contains unsupported future blocks. Upgrade the editor; stored content has been preserved.');
                }
                $reserved = JournalSlug::where('slug', $data['slug'])->first();
                if ($reserved && (! $id || $reserved->journal_article_id !== $id)) {
                    CommunityPublishing::fail('slug', 'This article slug is used or reserved.');
                }
                $targets = app(JournalTargets::class);
                $relations = $targets->selections($data['relations'] ?? [], $blocks);
                $oldRelations = $item->exists ? $item->contentRelations()->get() : collect();
                $oldKeys = $oldRelations->map(fn ($r) => $r->kind.':'.$r->target_id)->all();
                $relatedKeys = collect($data['relations'] ?? [])->map(fn ($r) => $r['kind'].':'.$r['target_id']);
                if ($relatedKeys->unique()->count() !== $relatedKeys->count()) {
                    CommunityPublishing::fail('relations', 'Related selections must be unique.');
                }
                foreach ($relations as $relation) {
                    if ($relation['kind'] === 'article' && $id && (int) $relation['target_id'] === $id) {
                        CommunityPublishing::fail('relations', 'An article cannot relate to itself.');
                    }
                    if (! in_array($relation['kind'].':'.$relation['target_id'], $oldKeys, true) && ! $targets->query($relation['kind'])->whereKey($relation['target_id'])->exists()) {
                        CommunityPublishing::fail('relations', 'New related targets must be currently published content of the selected type.');
                    }
                }
                $data = ['cover_id' => null, 'social_image_id' => null, ...$data];
                $ids = array_values(array_unique(array_filter([$data['cover_id'], $data['social_image_id'], ...$schema->mediaIds($blocks)])));
                $old = $item->exists ? $item->mediaReferences()->get() : collect();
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
                        CommunityPublishing::fail('blocks', 'New photos need client approval and alt text; all attached photos must be approved to publish.');
                    }
                }
                if ($publishing) {
                    if (empty($data['content_approved']) || $data['review_status'] !== 'approved' || empty($data['cover_id']) || ! $blocks || empty($data['category_id']) || ! JournalCategory::whereKey($data['category_id'])->where('active', true)->exists()) {
                        CommunityPublishing::fail('status', 'Publication requires completed Admin review/content approval, active category, approved cover and valid editorial blocks.');
                    }
                    if ($data['status'] === 'scheduled' && empty($data['published_at'])) {
                        CommunityPublishing::fail('published_at', 'Scheduled articles need a publication time.');
                    }$data['published_at'] ??= now();
                }
                $before = $item->status;
                $item->fill(collect($data)->except(['blocks', 'relations', 'version', 'created_by', 'updated_by', 'search_text', 'reading_minutes'])->all());
                if (! $item->exists) {
                    $item->created_by = auth()->id();
                }$item->updated_by = auth()->id();
                $item->version = $item->exists ? $item->version + 1 : 1;
                $item->search_text = $text;
                $item->reading_minutes = $schema->readingMinutes($text);
                $item->save();
                JournalSlug::firstOrCreate(['slug' => $item->slug], ['journal_article_id' => $item->id]);
                foreach ($old as $ref) {
                    $library->unreference($ref->media_asset_id, 'journal', $item->id, $ref->slot);
                }
                $item->attachments()->delete();
                $item->blocks()->delete();
                foreach ($blocks as $position => $block) {
                    $item->blocks()->create([...$block, 'position' => $position]);
                }
                foreach ($ids as $mediaId) {
                    $item->attachments()->create(['media_asset_id' => $mediaId]);
                    $library->reference($mediaId, 'journal', $item->id, 'editorial');
                }
                MediaReference::where('owner_type', 'journal')->where('owner_id', $item->id)->update(['journal_article_id' => $item->id]);
                $item->contentRelations()->delete();
                foreach ($relations as $relation) {
                    $column = $targets->column($relation['kind']);
                    $model = match ($relation['kind']) {
                        'service','package' => Offering::class,'portfolio' => PortfolioCollection::class,'story' => WeddingStory::class,'article' => JournalArticle::class
                    };
                    $targetExists = $model::whereKey($relation['target_id'])->exists();
                    $item->contentRelations()->create([...$relation, $column => $targetExists ? $relation['target_id'] : null]);
                }
                AuditEvent::record($id ? 'journal.updated' : 'journal.created', $item, ['version' => $item->version]);
                if ($before !== $item->status) {
                    AuditEvent::record('journal.publication_changed', $item, ['before' => $before, 'after' => $item->status]);
                }

                return $item;
            }, 3);
        } catch (QueryException $error) {
            if (in_array($error->getCode(), ['23000', '23503', '23505'])) {
                CommunityPublishing::fail('slug', 'A conflicting slug or reference was saved. Reload and review.');
            }throw $error;
        }
    }

    public function lock(int $id): JournalArticle
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::table('journal_articles')->where('id', $id)->update(['version' => DB::raw('version')]);
        }

        return JournalArticle::lockForUpdate()->findOrFail($id);
    }

    public function delete(int $id, int $version): void
    {
        Gate::authorize('publish-journal');
        DB::transaction(function () use ($id, $version) {
            $item = $this->lock($id);
            CommunityPublishing::checkVersion($item, $version);
            foreach ($item->mediaReferences()->orderBy('media_asset_id')->get() as $ref) {
                app(MediaLibrary::class)->unreference($ref->media_asset_id, 'journal', $id, $ref->slot);
            }AuditEvent::record('journal.deleted', $item);
            $item->delete();
        }, 3);
    }
}
