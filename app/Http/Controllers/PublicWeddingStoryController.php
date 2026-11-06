<?php

namespace App\Http\Controllers;

use App\Models\PortfolioCollection;
use App\Models\Testimonial;
use App\Models\WeddingStory;
use App\Models\WeddingStoryCategory;
use App\Models\WeddingStorySlug;
use Illuminate\Http\Request;

class PublicWeddingStoryController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['category' => 'nullable|string|max:180', 'page' => 'nullable|integer|min:1']);
        $categories = WeddingStoryCategory::where('active', true)->whereHas('stories', fn ($q) => $q->visible())->orderBy('display_order')->get();
        $stories = WeddingStory::visible()->with(['category', 'cover'])->when($request->filled('category'), fn ($q) => $q->whereHas('category', fn ($q) => $q->where('slug', $data['category'])))->editorialOrder()->paginate(9)->withQueryString();

        return $this->noStore(response()->view('frontend.pages.stories', compact('stories', 'categories')));
    }

    public function show(string $slug)
    {
        $entry = WeddingStorySlug::where('slug', $slug)->firstOrFail();
        $story = WeddingStory::visible()->with(['category', 'cover', 'socialImage', 'blocks', 'attachments.media'])->findOrFail($entry->wedding_story_id);
        if ($story->slug !== $slug) {
            return $this->noStore(redirect()->route('stories.show', $story->slug, 302));
        }
        $related = WeddingStory::visible()->with(['category', 'cover'])->where('category_id', $story->category_id)->whereKeyNot($story->id)->editorialOrder()->limit(3)->get();
        $previous = WeddingStory::visible()->where('id', '<', $story->id)->orderByDesc('id')->first();
        $next = WeddingStory::visible()->where('id', '>', $story->id)->orderBy('id')->first();
        $portfolio = $story->portfolio_collection_id ? PortfolioCollection::visible()->with(['category', 'cover'])->find($story->portfolio_collection_id) : null;

        $testimonials = Testimonial::visible()->withPublicRelations()->where('wedding_story_id', $story->id)->editorialOrder()->limit(3)->get();

        return $this->noStore(response()->view('frontend.stories.show', compact('story', 'related', 'previous', 'next', 'portfolio', 'testimonials') + ['preview' => false]));
    }

    private function noStore($response)
    {
        $response->headers->set('Cache-Control', 'no-store, max-age=0');
        $response->headers->set('Surrogate-Control', 'no-store');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
