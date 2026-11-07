<?php

namespace App\Http\Controllers;

use App\Models\JournalArticle;
use App\Models\MediaAsset;
use App\Models\Offering;
use App\Models\PortfolioCategory;
use App\Models\PortfolioCollection;
use App\Models\PortfolioSlug;
use App\Models\Testimonial;
use App\Models\WeddingStory;
use App\Services\MediaProcessor;
use App\Services\PublicMediaAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PublicPortfolioController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['category' => 'nullable|string|max:180', 'page' => 'nullable|integer|min:1']);
        $categories = PortfolioCategory::where('active', true)->whereHas('collections', fn ($q) => $q->visible())->orderBy('display_order')->orderBy('id')->get();
        $collections = PortfolioCollection::visible()->with(['category', 'cover'])->when($request->filled('category'), fn ($q) => $q->whereHas('category', fn ($q) => $q->where('slug', $data['category'])))->editorialOrder()->paginate(12)->withQueryString();

        return $this->noStore(response()->view('frontend.pages.portfolio', compact('collections', 'categories')));
    }

    public function show(string $slug)
    {
        $entry = PortfolioSlug::where('slug', $slug)->firstOrFail();
        $collection = PortfolioCollection::visible()->with(['category', 'cover', 'socialImage', 'images.media'])->findOrFail($entry->portfolio_collection_id);
        if ($collection->slug !== $slug) {
            return $this->noStore(redirect()->route('portfolio.show', $collection->slug, 302));
        }
        $related = PortfolioCollection::visible()->with(['cover', 'category'])->where('category_id', $collection->category_id)->whereKeyNot($collection->id)->editorialOrder()->limit(3)->get();
        $previous = PortfolioCollection::visible()->where('id', '<', $collection->id)->orderByDesc('id')->first();
        $next = PortfolioCollection::visible()->where('id', '>', $collection->id)->orderBy('id')->first();

        $relatedStories = WeddingStory::visible()->with(['category', 'cover'])->where('portfolio_collection_id', $collection->id)->editorialOrder()->limit(3)->get();

        $testimonials = Testimonial::visible()->withPublicRelations()->where('portfolio_collection_id', $collection->id)->editorialOrder()->limit(3)->get();

        return $this->noStore(response()->view('frontend.portfolio.show', ['collection' => $collection, 'preview' => false, 'relatedStories' => $relatedStories, 'testimonials' => $testimonials, 'related' => $related, 'previous' => $previous, 'next' => $next]));
    }

    public function image(MediaAsset $media, string $variant, PublicMediaAccess $policy)
    {
        abort_unless(array_key_exists($variant, MediaProcessor::WIDTHS) && $policy->allows($media), 404);
        $info = $media->variants[$variant] ?? null;
        abort_unless($info && str_starts_with($info['path'], $media->storage_key.'/') && ! str_contains($info['path'], '..') && Storage::disk('media')->exists($info['path']), 404);

        return $this->noStore(Storage::disk('media')->response($info['path'], $variant.'.webp', ['Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; sandbox"]));
    }

    public function sitemap()
    {
        $collections = PortfolioCollection::visible()->select(['id', 'slug', 'updated_at'])->get();

        $stories = WeddingStory::visible()->get(['id', 'slug', 'updated_at']);
        $offerings = Offering::visible()->get(['id', 'kind', 'slug', 'updated_at']);

        $articles = JournalArticle::visible()->get(['id', 'slug', 'updated_at']);

        return $this->noStore(response()->view('frontend.portfolio.sitemap', compact('collections', 'stories', 'offerings', 'articles'))->header('Content-Type', 'application/xml; charset=UTF-8'));
    }

    private function noStore($response)
    {
        $response->headers->set('Cache-Control', 'no-store, max-age=0');
        $response->headers->set('Surrogate-Control', 'no-store');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
