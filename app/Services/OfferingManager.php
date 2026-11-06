<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\MediaReference;
use App\Models\Offering;
use App\Models\OfferingCategory;
use App\Models\OfferingSlug;
use App\Models\PackageAddon;
use App\Models\PortfolioCollection;
use App\Models\WeddingStory;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class OfferingManager
{
    public function save(string $kind, array $data, ?int $id = null): Offering
    {
        Gate::authorize('manage-offerings');
        abort_unless(in_array($kind, Offering::KINDS, true), 404);
        try {
            return DB::transaction(function () use ($kind, $data, $id) {
                if (! $id && DB::connection()->getDriverName() === 'sqlite') {
                    DB::table('offering_categories')->where('id', $data['category_id'] ?? 0)->update(['version' => DB::raw('version')]);
                }
                $offering = $id ? $this->lock($kind, $id) : new Offering(['kind' => $kind]);
                if ($id && (int) $data['version'] !== $offering->version) {
                    $this->fail('version', 'This content changed in another session. Reload before saving.');
                }
                if (! Gate::allows('publish-offerings')) {
                    abort_if(($offering->exists && $offering->status !== 'draft') || $data['status'] !== 'draft', 403);
                    $data['content_approved'] = false;
                }
                $reserved = OfferingSlug::where(['kind' => $kind, 'slug' => $data['slug']])->first();
                if ($reserved && (! $id || $reserved->offering_id !== $id)) {
                    $this->fail('slug', 'This slug is used or reserved.');
                }
                if (! empty($data['category_id']) && ! OfferingCategory::whereKey($data['category_id'])->where('kind', $kind)->exists()) {
                    $this->fail('category_id', 'Choose a category for this content type.');
                }
                $this->checkRelations($offering, $data, $kind);
                $gallery = $data['gallery'];
                $ids = array_values(array_unique(array_filter([$data['cover_id'] ?? null, ...array_column($gallery, 'media_id')])));
                $old = $offering->exists ? $offering->mediaReferences()->get() : collect();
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
                        $this->fail('gallery', 'New photographs need client approval and alt text. All photographs must be approved to publish.');
                    }
                }
                if ($publishing) {
                    if (empty($data['content_approved']) || empty($data['cover_id']) || empty($data['category_id']) || ! OfferingCategory::whereKey($data['category_id'])->where('kind', $kind)->where('active', true)->exists()) {
                        $this->fail('status', 'Publication requires Admin approval, an active category and an approved cover.');
                    }
                    if ($data['status'] === 'scheduled' && empty($data['published_at'])) {
                        $this->fail('published_at', 'Scheduled content needs a publication date.');
                    }
                    $data['published_at'] ??= now();
                }
                $before = $offering->status;
                $offering->fill(collect($data)->except(['gallery', 'lists', 'service_ids', 'addon_ids', 'portfolio_ids', 'story_ids', 'version', 'kind'])->all());
                $offering->cover_id = $data['cover_id'] ?? null;
                if (! $offering->exists) {
                    $offering->created_by = auth()->id();
                }
                $offering->updated_by = auth()->id();
                $offering->version = $offering->exists ? $offering->version + 1 : 1;
                $offering->save();
                OfferingSlug::firstOrCreate(['kind' => $kind, 'slug' => $offering->slug], ['offering_id' => $offering->id]);
                foreach ($old as $ref) {
                    $library->unreference($ref->media_asset_id, $kind, $offering->id, $ref->slot);
                }
                $offering->images()->delete();
                foreach ($gallery as $position => $image) {
                    $offering->images()->create(['position' => $position, 'media_asset_id' => $image['media_id'], 'caption' => $image['caption'] ?? null]);
                }
                foreach ($ids as $mediaId) {
                    $library->reference($mediaId, $kind, $offering->id, 'editorial');
                }
                MediaReference::where('owner_type', $kind)->where('owner_id', $offering->id)->update(['offering_id' => $offering->id]);
                $offering->features()->delete();
                foreach ($data['lists'] as $group => $labels) {
                    foreach ($labels as $position => $label) {
                        $offering->features()->create(compact('group', 'label', 'position'));
                    }
                }
                $offering->portfolios()->sync($data['portfolio_ids'] ?? []);
                $offering->stories()->sync($data['story_ids'] ?? []);
                if ($kind === 'package') {
                    $offering->services()->sync($data['service_ids'] ?? []);
                    $offering->addons()->sync($data['addon_ids'] ?? []);
                }
                AuditEvent::record($id ? 'offering.updated' : 'offering.created', $offering, ['kind' => $kind, 'version' => $offering->version]);
                if ($before !== $offering->status) {
                    AuditEvent::record('offering.publication_changed', $offering, ['before' => $before, 'after' => $offering->status]);
                }

                return $offering;
            }, 3);
        } catch (QueryException $error) {
            if (in_array($error->getCode(), ['23000', '23505', '23503'])) {
                $this->fail('slug', 'A conflicting slug or relation was saved. Reload and review.');
            }
            throw $error;
        }
    }

    private function checkRelations(Offering $offering, array $data, string $kind): void
    {
        $relations = ['portfolio_ids' => ['portfolios', PortfolioCollection::class], 'story_ids' => ['stories', WeddingStory::class]];
        if ($kind === 'package') {
            $relations['service_ids'] = ['services', Offering::class];
        }
        foreach ($relations as $field => [$relation, $model]) {
            $existing = $offering->exists ? $offering->$relation()->pluck($model === Offering::class ? 'offerings.id' : (new $model)->getTable().'.id')->all() : [];
            $new = array_diff($data[$field] ?? [], $existing);
            $query = $model::visible()->whereIn((new $model)->getTable().'.id', $new);
            if ($model === Offering::class) {
                $query->where('kind', 'service');
            }
            if ($query->count() !== count($new)) {
                $this->fail($field, 'New relationships must use currently published content. Existing withdrawn links may be retained privately.');
            }
        }
        if ($kind === 'package') {
            $old = $offering->exists ? $offering->addons()->pluck('package_addons.id')->all() : [];
            $new = array_diff($data['addon_ids'] ?? [], $old);
            if (PackageAddon::whereIn('id', $new)->where('active', true)->count() !== count($new)) {
                $this->fail('addon_ids', 'Choose active add-ons.');
            }
        }
    }

    public function lock(string $kind, int $id): Offering
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::table('offerings')->where('id', $id)->update(['version' => DB::raw('version')]);
        }

        return Offering::where('kind', $kind)->lockForUpdate()->findOrFail($id);
    }

    public function delete(string $kind, int $id, int $version): void
    {
        Gate::authorize('publish-offerings');
        DB::transaction(function () use ($kind, $id, $version) {
            $offering = $this->lock($kind, $id);
            if ($offering->version !== $version) {
                $this->fail('version', 'Content changed. Reload before deleting.');
            }
            foreach ($offering->mediaReferences()->orderBy('media_asset_id')->get() as $ref) {
                app(MediaLibrary::class)->unreference($ref->media_asset_id, $kind, $id, $ref->slot);
            }
            AuditEvent::record('offering.deleted', $offering, ['kind' => $kind]);
            $offering->delete();
        }, 3);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
