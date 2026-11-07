<?php

namespace App\Services;

use App\Models\JournalArticle;
use App\Models\MediaAsset;
use App\Models\Offering;
use App\Models\PortfolioCollection;
use App\Models\Testimonial;
use App\Models\WeddingStory;

class PublicMediaAccess
{
    // Each owner resolver requires actual visible content and a real attachment/reference.
    // A client-approved flag or an orphan registry reference alone grants no access.
    public function allows(MediaAsset $media): bool
    {
        if (! $media->client_approved || ! $media->alt_text) {
            return false;
        }

        $portfolio = PortfolioCollection::visible()->where(fn ($q) => $q->where('cover_id', $media->id)->orWhere('social_image_id', $media->id)->orWhereHas('images', fn ($q) => $q->where('media_asset_id', $media->id)))
            ->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id)->whereColumn('portfolio_collection_id', 'portfolio_collections.id'))->exists();

        if ($portfolio) {
            return true;
        }

        $story = WeddingStory::visible()->whereHas('attachments', fn ($q) => $q->where('media_asset_id', $media->id))->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id)->whereColumn('wedding_story_id', 'wedding_stories.id'))->exists();

        $offering = $story || Offering::visible()->where(fn ($q) => $q->where('cover_id', $media->id)->orWhereHas('images', fn ($q) => $q->where('media_asset_id', $media->id)))
            ->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id)->whereColumn('owner_type', 'offerings.kind')->whereColumn('owner_id', 'offerings.id'))->exists();

        $testimonial = $offering || Testimonial::visible()->where(fn ($q) => $q->where(fn ($q) => $q->where('show_client_photo', true)->where('client_photo_id', $media->id))->orWhere(fn ($q) => $q->where('show_cover_photo', true)->where('cover_id', $media->id)))
            ->whereHas('mediaAttachments', fn ($q) => $q->where('media_asset_id', $media->id))
            ->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id)->where('owner_type', 'testimonial')->whereColumn('owner_id', 'testimonials.id'))->exists();

        return $testimonial || app(SiteAssets::class)->allows($media) || JournalArticle::visible()->whereHas('attachments', fn ($q) => $q->where('media_asset_id', $media->id))->whereHas('mediaReferences', fn ($q) => $q->where('media_asset_id', $media->id)->where('owner_type', 'journal')->whereColumn('owner_id', 'journal_articles.id'))->exists();
    }
}
