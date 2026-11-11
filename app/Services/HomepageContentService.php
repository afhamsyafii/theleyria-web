<?php

namespace App\Services;

use App\Models\MediaAsset;
use App\Models\Offering;
use App\Models\PortfolioCollection;
use App\Models\Testimonial;
use App\Models\WeddingStory;

class HomepageContentService
{
    // Query afresh on every request: publication/consent withdrawal needs no cache invalidation.
    public function content(): array
    {
        $stories = WeddingStory::visible()->with(['category', 'cover'])
            ->editorialOrder()->limit(4)->get();
        $stories->first()?->load(['attachments' => fn ($q) => $q->orderBy('id'), 'attachments.media']);
        $portfolios = PortfolioCollection::visible()->with(['category', 'cover'])
            ->editorialOrder()->limit(3)->get();
        $packages = Offering::visible()->where('kind', 'package')->editorialOrder()->limit(3)->get();
        $testimonials = Testimonial::visible()->with(['cover', 'clientPhoto'])->editorialOrder()->limit(3)->get();

        return [
            'featured' => $stories->first() ? $this->story($stories->first()) : null,
            'stories' => $stories->slice(1)->map(fn ($story) => $this->story($story))->values()->all(),
            'portfolios' => $portfolios->map(fn ($item) => [
                'id' => $item->id, 'title' => $item->title, 'excerpt' => $item->description,
                'category' => $item->category->name, 'location' => $item->show_location ? $item->location : null,
                'url' => route('portfolio.show', $item->slug), 'image' => $this->image($item->cover),
            ])->all(),
            'packages' => $packages->map(fn ($item) => [
                'id' => $item->id, 'name' => $item->name, 'excerpt' => $item->excerpt,
                'description' => $item->description, 'price' => $item->priceLabel(), 'url' => $item->publicUrl(),
            ])->all(),
            'testimonials' => $testimonials->map(fn ($item) => [
                'id' => $item->id, 'review' => $item->review, 'rating' => $item->rating,
                'identity' => implode(' & ', array_filter([
                    $item->show_client_name ? $item->client_name : null,
                    $item->show_partner_name ? $item->partner_name : null,
                ])) ?: 'Shared with permission',
                'details' => implode(' · ', array_filter([
                    $item->show_event_type ? $item->event_type : null,
                    $item->show_location ? $item->location : null,
                    $item->show_event_date ? $item->event_date?->format('d F Y') : null,
                ])),
                'image' => $this->image($item->show_cover_photo ? $item->cover : ($item->show_client_photo ? $item->clientPhoto : null)),
            ])->all(),
        ];
    }

    private function story(WeddingStory $story): array
    {
        $secondary = $story->relationLoaded('attachments')
            ? $story->attachments->first(fn ($attachment) => $attachment->media_asset_id !== $story->cover_id)?->media : null;

        return [
            'id' => $story->id, 'title' => $story->title, 'excerpt' => $story->excerpt,
            'couple' => $story->show_couple ? $story->couple_names : null,
            'details' => implode(' · ', array_filter([
                $story->show_location ? $story->location : null,
                $story->show_date ? $story->event_date?->format('d F Y') : null,
            ])),
            'category' => $story->category->name, 'url' => route('stories.show', $story->slug),
            'image' => $this->image($story->cover), 'secondary' => $this->image($secondary),
        ];
    }

    private function image(?MediaAsset $image): ?array
    {
        if (! $image) {
            return null;
        }

        // Only presentation fields; storage paths, private masters and raw models never reach the view.
        // Delivery still rechecks PublicMediaAccess on every /photographs request.
        return ['src' => $image->editorialUrl('large'), 'srcset' => $image->editorialSrcset(),
            'width' => $image->width, 'height' => $image->height, 'alt' => $image->alt_text];
    }
}
