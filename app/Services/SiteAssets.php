<?php

namespace App\Services;

use App\Models\ContentRevision;
use App\Models\MediaAsset;
use App\Models\MediaReference;
use App\Models\SiteAsset;
use App\Models\SiteSetting;

class SiteAssets
{
    public const BRAND_SLOTS = ['logo_id', 'logo_dark_id', 'logo_light_id', 'favicon_id', 'seo_image_id'];

    public function attach(SiteSetting|ContentRevision $owner, array $slots): void
    {
        $column = $owner instanceof SiteSetting ? 'site_setting_id' : 'content_revision_id';
        $type = $owner instanceof SiteSetting ? 'site_setting' : 'page_revision';
        $old = SiteAsset::where($column, $owner->id)->get();
        $ids = array_unique([...array_values(array_filter($slots)), ...$old->pluck('media_asset_id')->all()]);
        sort($ids);
        $library = app(MediaLibrary::class);
        $media = [];
        foreach ($ids as $id) {
            $media[$id] = $library->lock((int) $id);
        }
        foreach (array_filter($slots) as $id) {
            if (! $media[$id]->client_approved || ! trim($media[$id]->alt_text ?? '')) {
                CommunityPublishing::fail('assets', 'Public assets need current client approval and alternative text.');
            }
        }
        if ($owner instanceof SiteSetting) {
            foreach (array_filter($slots) as $slot => $id) {
                $ratio = $media[$id]->width / max(1, $media[$id]->height);
                if ((str_starts_with($slot, 'logo') && ($ratio < 1 / 3 || $ratio > 2)) || ($slot === 'favicon_id' && $media[$id]->width !== $media[$id]->height)) {
                    CommunityPublishing::fail('assets', 'Use a logo with aspect ratio between 1:3 and 2:1 for the fixed header, and a square favicon.');
                }
            }
        }
        foreach ($old as $asset) {
            $library->unreference($asset->media_asset_id, $type, $owner->id, $asset->slot);
        }
        SiteAsset::where($column, $owner->id)->delete();
        foreach (array_filter($slots) as $slot => $id) {
            SiteAsset::create([$column => $owner->id, 'media_asset_id' => $id, 'slot' => $slot]);
            $library->reference($id, $type, $owner->id, $slot);
            MediaReference::where(['owner_type' => $type, 'owner_id' => $owner->id, 'slot' => $slot, 'media_asset_id' => $id])->update([$column => $owner->id]);
        }
    }

    public function publishedOwnerQuery(int $mediaId)
    {
        return SiteAsset::where('media_asset_id', $mediaId)->where(fn ($q) => $q->where('site_setting_id', 1)->orWhereHas('revision', fn ($q) => $q->where('schema_version', 1)->whereNotNull('approved_at')->whereHas('page', fn ($q) => $q->whereColumn('published_revision_id', 'content_revisions.id'))));
    }

    public function allows(MediaAsset $media): bool
    {
        if (! $media->client_approved || ! trim($media->alt_text ?? '')) {
            return false;
        }
        foreach ($this->publishedOwnerQuery($media->id)->get() as $asset) {
            $type = $asset->site_setting_id ? 'site_setting' : 'page_revision';
            $column = $asset->site_setting_id ? 'site_setting_id' : 'content_revision_id';
            $id = $asset->$column;
            $data = $asset->site_setting_id ? SiteSetting::find(1)?->data : ContentRevision::find($id)?->data;
            if ((int) ($data[$asset->slot] ?? 0) !== $media->id) {
                continue;
            }
            if (MediaReference::where(['media_asset_id' => $media->id, 'owner_type' => $type, 'owner_id' => $id, 'slot' => $asset->slot, $column => $id])->exists()) {
                return true;
            }
        }

        return false;
    }
}
