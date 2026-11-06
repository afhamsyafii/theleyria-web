<?php

namespace App\Http\Controllers;

use App\Models\JournalArticle;
use App\Models\JournalCategory;
use App\Models\JournalSlug;
use Illuminate\Http\Request;

class PublicJournalController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:200', 'category' => 'nullable|string|max:180', 'page' => 'nullable|integer|min:1']);
        $categories = JournalCategory::where('active', true)->whereHas('articles', fn ($q) => $q->visible())->orderBy('display_order')->orderBy('name')->get();
        $articles = JournalArticle::visible()->with(['category', 'cover'])->when($request->filled('category'), fn ($q) => $q->whereHas('category', fn ($q) => $q->where('slug', $data['category'])))->when($request->filled('search'), function ($q) use ($data) {
            $needle = '%'.$data['search'].'%';
            $q->where(fn ($q) => $q->where('title', 'like', $needle)->orWhere('excerpt', 'like', $needle)->orWhere('search_text', 'like', $needle)->orWhereHas('category', fn ($q) => $q->where('name', 'like', $needle)));
        })->editorialOrder()->paginate(9)->withQueryString();

        return $this->noStore(response()->view('frontend.journal.index', compact('articles', 'categories')));
    }

    public function show(string $slug)
    {
        $entry = JournalSlug::where('slug', $slug)->firstOrFail();
        $article = JournalArticle::visible()->with(['category', 'cover', 'socialImage', 'blocks', 'attachments.media', 'contentRelations' => fn ($q) => $q->withVisibleTargets()])->findOrFail($entry->journal_article_id);
        if ($article->slug !== $slug) {
            return $this->noStore(redirect()->route('journal.show', $article->slug, 302));
        }
        $related = JournalArticle::visible()->with(['category', 'cover'])->whereKeyNot($article->id)->where('category_id', $article->category_id)->editorialOrder()->limit(3)->get();
        $previous = JournalArticle::visible()->where(fn ($q) => $q->where('published_at', '<', $article->published_at)->orWhere(fn ($q) => $q->where('published_at', $article->published_at)->where('id', '<', $article->id)))->orderByDesc('published_at')->orderByDesc('id')->first();
        $next = JournalArticle::visible()->where(fn ($q) => $q->where('published_at', '>', $article->published_at)->orWhere(fn ($q) => $q->where('published_at', $article->published_at)->where('id', '>', $article->id)))->orderBy('published_at')->orderBy('id')->first();

        return $this->noStore(response()->view('frontend.journal.show', compact('article', 'related', 'previous', 'next') + ['preview' => false]));
    }

    private function noStore($response)
    {
        $response->headers->set('Cache-Control', 'no-store, max-age=0');
        $response->headers->set('Surrogate-Control', 'no-store');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
