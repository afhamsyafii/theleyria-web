<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\PortfolioCategory;
use App\Models\PortfolioCollection;
use App\Models\PortfolioSlug;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PortfolioManager
{
    public function save(array $data, ?int $id = null): PortfolioCollection
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                if (! $id && DB::connection()->getDriverName() === 'sqlite') {
                    DB::table('portfolio_categories')->where('id', $data['category_id'] ?? 0)->update(['version' => DB::raw('version')]);
                }
                $collection = $id ? $this->lock($id) : new PortfolioCollection;
                if ($id && (int) $data['version'] !== $collection->version) {
                    $this->fail('version', 'This collection changed in another session. Reload before saving.');
                }
                if (! Gate::allows('publish-portfolio') && (($collection->exists && $collection->status !== 'draft') || $data['status'] !== 'draft')) {
                    abort(403);
                }
                $reserved = PortfolioSlug::where('slug', $data['slug'])->first();
                if ($reserved && (! $id || $reserved->portfolio_collection_id !== $id)) {
                    $this->fail('slug', 'This slug is already used or reserved by a previous collection.');
                }
                $gallery = $data['gallery'] ?? [];
                $ids = array_values(array_unique(array_filter([...array_column($gallery, 'media_id'), $data['cover_id'] ?? null, $data['social_image_id'] ?? null])));
                sort($ids);
                $library = app(MediaLibrary::class);
                $assets = [];
                $oldRefs = $collection->exists ? $collection->mediaReferences()->get() : collect();
                // Lock all old and new media in consistent order before changing references.
                $lockIds = array_values(array_unique([...$ids, ...$oldRefs->pluck('media_asset_id')->all()]));
                sort($lockIds);
                foreach ($lockIds as $mediaId) {
                    $assets[$mediaId] = $library->lock($mediaId);
                }
                foreach ($ids as $mediaId) {
                    if ((! $assets[$mediaId]->client_approved || ! $assets[$mediaId]->alt_text) && ($data['status'] === 'published' || ! $oldRefs->contains('media_asset_id', $mediaId))) {
                        $this->fail('gallery', 'Selected media must have recorded client approval and alternative text. Update it in the Media library first.');
                    }
                }
                if ($data['status'] === 'published') {
                    if (empty($data['cover_id']) || ! $gallery || empty($data['category_id']) || ! PortfolioCategory::whereKey($data['category_id'])->where('active', true)->exists()) {
                        $this->fail('status', 'Publishing requires an active category, an approved cover, and at least one approved gallery photograph.');
                    }
                    $data['published_at'] = $data['published_at'] ?? now();
                }
                $previous = $collection->status;
                $collection->fill(collect($data)->except(['gallery', 'version'])->all());
                if (! $collection->exists) {
                    $collection->created_by = auth()->id();
                }
                $collection->updated_by = auth()->id();
                $collection->version = $collection->exists ? $collection->version + 1 : 1;
                $collection->save();
                PortfolioSlug::firstOrCreate(['slug' => $collection->slug], ['portfolio_collection_id' => $collection->id]);
                foreach ($oldRefs as $ref) {
                    $library->unreference($ref->media_asset_id, 'portfolio', $collection->id, $ref->slot);
                }
                $collection->images()->delete();
                foreach ($gallery as $position => $item) {
                    $collection->images()->create(['media_asset_id' => $item['media_id'], 'position' => $position, 'caption' => $item['caption'] ?? null, 'emphasis' => $item['emphasis'] ?? 'standard']);
                    $library->reference($item['media_id'], 'portfolio', $collection->id, 'gallery');
                }
                foreach (['cover_id' => 'cover', 'social_image_id' => 'social'] as $field => $slot) {
                    if ($collection->$field) {
                        $library->reference($collection->$field, 'portfolio', $collection->id, $slot);
                    }
                }
                $collection->mediaReferences()->update(['portfolio_collection_id' => $collection->id]);
                AuditEvent::record($id ? 'portfolio.updated' : 'portfolio.created', $collection, ['version' => $collection->version]);
                if ($previous !== $collection->status) {
                    AuditEvent::record('portfolio.publication_changed', $collection, ['before' => $previous, 'after' => $collection->status, 'published_at' => $collection->published_at?->toIso8601String()]);
                }

                return $collection;
            }, 3);
        } catch (QueryException $e) {
            if (in_array($e->getCode(), ['23000', '23505', '23503'])) {
                $this->fail('slug', 'A conflicting slug or attachment was saved. Reload and review the collection.');
            }
            throw $e;
        }
    }

    public function lock(int $id): PortfolioCollection
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::table('portfolio_collections')->where('id', $id)->update(['version' => DB::raw('version')]);
        }

        return PortfolioCollection::lockForUpdate()->findOrFail($id);
    }

    public function delete(int $id, int $version): void
    {
        Gate::authorize('publish-portfolio');
        DB::transaction(function () use ($id, $version) {
            $collection = $this->lock($id);
            if ($collection->version !== $version) {
                $this->fail('version', 'The collection changed. Reload before deleting.');
            }
            foreach ($collection->mediaReferences()->orderBy('media_asset_id')->get() as $ref) {
                app(MediaLibrary::class)->unreference($ref->media_asset_id, 'portfolio', $id, $ref->slot);
            }
            AuditEvent::record('portfolio.deleted', $collection);
            $collection->delete();
        }, 3);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
