<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\MediaReference;
use App\Models\Offering;
use App\Models\PortfolioCollection;
use App\Models\Testimonial;
use App\Models\WeddingStory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TestimonialManager
{
    public function save(array $data, ?int $id = null): Testimonial
    {
        Gate::authorize('manage-community');

        return DB::transaction(function () use ($data, $id) {
            if (! $id && DB::connection()->getDriverName() === 'sqlite') {
                DB::table('testimonials')->where('id', 0)->update(['version' => DB::raw('version')]);
            }
            $item = $id ? CommunityPublishing::lock(Testimonial::class, $id) : new Testimonial;
            CommunityPublishing::checkVersion($item, (int) $data['version']);
            if (! Gate::allows('publish-community')) {
                abort_if(($item->exists && $item->status !== 'draft') || $data['status'] !== 'draft', 403);
                $data['content_approved'] = false;
                foreach (['consent_status' => 'not_recorded', 'consent_recorded_at' => null, 'consent_reference' => null] as $field => $default) {
                    $data[$field] = $item->exists ? $item->$field : $default;
                }
            }
            $data = ['client_photo_id' => null, 'cover_id' => null, 'portfolio_collection_id' => null, 'wedding_story_id' => null, 'service_id' => null, 'package_id' => null, ...$data];
            foreach (['portfolio_collection_id' => PortfolioCollection::class, 'wedding_story_id' => WeddingStory::class, 'service_id' => Offering::class, 'package_id' => Offering::class] as $field => $model) {
                if (! $data[$field] || $data[$field] == $item->$field) {
                    continue;
                }
                $q = $model::visible()->whereKey($data[$field]);
                if ($model === Offering::class) {
                    $q->where('kind', $field === 'service_id' ? 'service' : 'package');
                }
                if (! $q->exists()) {
                    CommunityPublishing::fail($field, 'New relationships must use currently published content.');
                }
            }
            if ($data['consent_status'] !== 'granted') {
                $data['content_approved'] = false;
                if (in_array($data['status'], ['published', 'scheduled'], true)) {
                    if (! $item->exists || $item->consent_status !== 'granted') {
                        CommunityPublishing::fail('consent_status', 'Publication requires recorded client permission.');
                    }
                    $data['status'] = 'draft';
                }
            }
            $old = $item->exists ? $item->mediaReferences()->get() : collect();
            $ids = array_values(array_unique(array_filter([$data['client_photo_id'], $data['cover_id']])));
            $locks = array_unique([...$ids, ...$old->pluck('media_asset_id')->all()]);
            sort($locks);
            $library = app(MediaLibrary::class);
            $assets = [];
            foreach ($locks as $mediaId) {
                $assets[$mediaId] = $library->lock($mediaId);
            }
            $publishing = in_array($data['status'], ['published', 'scheduled'], true);
            foreach ($ids as $mediaId) {
                if ((! $assets[$mediaId]->client_approved || ! $assets[$mediaId]->alt_text) && ($publishing || ! $old->contains('media_asset_id', $mediaId))) {
                    CommunityPublishing::fail('media', 'New photos need client approval and alt text; all attached photos must be approved to publish.');
                }
            }
            if ($publishing) {
                if (empty($data['content_approved']) || $data['consent_status'] !== 'granted' || empty($data['consent_recorded_at']) || empty($data['consent_reference'])) {
                    CommunityPublishing::fail('status', 'Publication requires Admin content approval and recorded, referenced client consent.');
                }
                if ($data['status'] === 'scheduled' && empty($data['published_at'])) {
                    CommunityPublishing::fail('published_at', 'Scheduled content needs a publication time.');
                }
                $data['published_at'] ??= now();
            }
            $before = $item->status;
            $consent = $item->consent_status;
            $item->fill(collect($data)->except(['version'])->all());
            if (! $item->exists) {
                $item->created_by = auth()->id();
            }
            $item->updated_by = auth()->id();
            $item->version = $item->exists ? $item->version + 1 : 1;
            $item->save();
            foreach ($old as $ref) {
                $library->unreference($ref->media_asset_id, 'testimonial', $item->id, $ref->slot);
            }
            $item->mediaAttachments()->delete();
            foreach (['client' => $data['client_photo_id'], 'cover' => $data['cover_id']] as $slot => $mediaId) {
                if (! $mediaId) {
                    continue;
                }
                $item->mediaAttachments()->create(['media_asset_id' => $mediaId, 'slot' => $slot]);
                $library->reference($mediaId, 'testimonial', $item->id, $slot);
            }
            MediaReference::where('owner_type', 'testimonial')->where('owner_id', $item->id)->update(['testimonial_id' => $item->id]);
            AuditEvent::record($id ? 'testimonial.updated' : 'testimonial.created', $item, ['version' => $item->version]);
            if ($before !== $item->status) {
                AuditEvent::record('testimonial.publication_changed', $item, ['before' => $before, 'after' => $item->status]);
            }
            if ($consent !== $item->consent_status) {
                AuditEvent::record('testimonial.consent_changed', $item, ['before' => $consent, 'after' => $item->consent_status]);
            }

            return $item;
        }, 3);
    }

    public function delete(int $id, int $version): void
    {
        Gate::authorize('publish-community');
        DB::transaction(function () use ($id, $version) {
            $item = CommunityPublishing::lock(Testimonial::class, $id);
            CommunityPublishing::checkVersion($item, $version);
            foreach ($item->mediaReferences()->orderBy('media_asset_id')->get() as $ref) {
                app(MediaLibrary::class)->unreference($ref->media_asset_id, 'testimonial', $id, $ref->slot);
            }
            AuditEvent::record('testimonial.deleted', $item);
            $item->delete();
        }, 3);
    }
}
