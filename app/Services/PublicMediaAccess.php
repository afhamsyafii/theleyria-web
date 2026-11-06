<?php

namespace App\Services;

use App\Models\MediaAsset;
use App\Models\PortfolioCollection;

class PublicMediaAccess
{
    // Add a real published-owner resolver here when the Wedding Stories CMS exists.
    // A client-approved flag or an orphan registry reference alone grants no access.
    public function allows(MediaAsset $media): bool
    {
        if (! $media->client_approved || ! $media->alt_text) {
            return false;
        }

        return PortfolioCollection::visible()->where(fn ($q) => $q->where('cover_id', $media->id)->orWhere('social_image_id', $media->id)->orWhereHas('images', fn ($q) => $q->where('media_asset_id', $media->id)))
            ->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id)->whereColumn('portfolio_collection_id', 'portfolio_collections.id'))->exists();
    }
}
