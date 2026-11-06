<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\JournalRequest;
use App\Models\AuditEvent;
use App\Models\JournalArticle;
use App\Models\JournalCategory;
use App\Models\MediaAsset;
use App\Services\JournalManager;
use App\Services\JournalTargets;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JournalController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:200', 'status' => ['nullable', Rule::in(['draft', 'scheduled', 'published', 'archived'])], 'sort' => ['nullable', Rule::in(['editorial', 'updated', 'title'])]]);
        $q = JournalArticle::with(['category', 'cover'])->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%'.$data['search'].'%'))->when($request->filled('status'), fn ($q) => $q->where('status', $data['status']));
        match ($data['sort'] ?? 'editorial') {
            'updated' => $q->orderByDesc('updated_at')->orderByDesc('id'),'title' => $q->orderBy('title')->orderBy('id'),default => $q->editorialOrder()
        };

        return view('admin.journal.index', ['articles' => $q->paginate(20)->withQueryString()]);
    }

    public function create()
    {
        return $this->form(new JournalArticle(['status' => 'draft', 'review_status' => 'not_reviewed', 'display_order' => 0, 'version' => 0]));
    }

    public function edit(JournalArticle $article)
    {
        return $this->form($article);
    }

    private function form(JournalArticle $article)
    {
        $article->load(['blocks', 'attachments.media', 'cover', 'socialImage', 'contentRelations']);
        $blocks = $article->blocks->map(fn ($b) => $b->only(['type', 'schema_version', 'data']))->all();
        $old = old('blocks');
        $decoded = is_string($old) ? json_decode($old, true) : $old;
        if (is_array($decoded) && array_is_list($decoded)) {
            $blocks = array_slice($decoded, 0, 50);
        }
        $ids = $article->attachments->pluck('media_asset_id')->all();
        foreach ($blocks as $b) {
            if (is_array($b) && is_array($b['data'] ?? null)) {
                foreach (is_array($b['data']['images'] ?? null) ? $b['data']['images'] : [] as $i) {
                    if (is_array($i) && is_scalar($i['media_id'] ?? null)) {
                        $ids[] = (int) $i['media_id'];
                    }
                }if (is_scalar($b['data']['poster_id'] ?? null)) {
                    $ids[] = (int) $b['data']['poster_id'];
                }
            }
        }
        $cover = filter_var(old('cover_id', $article->cover_id), FILTER_VALIDATE_INT) ?: null;
        $social = filter_var(old('social_image_id', $article->social_image_id), FILTER_VALIDATE_INT) ?: null;
        $ids = [...$ids, $cover, $social];
        $media = MediaAsset::whereIn('id', array_filter($ids))->get()->mapWithKeys(fn ($m) => [$m->id => $m->pickerData()]);
        $relations = $article->contentRelations->filter(fn ($r) => str_starts_with($r->slot, 'related-'))->map(fn ($r) => ['kind' => $r->kind, 'target_id' => $r->target_id])->values()->all();
        $old = old('relations');
        $decoded = is_string($old) ? json_decode($old, true) : $old;
        if (is_array($decoded) && array_is_list($decoded)) {
            $relations = array_slice($decoded, 0, 20);
        }
        $choices = [];
        $targets = app(JournalTargets::class);
        foreach (JournalTargets::TYPES as $kind) {
            foreach ($targets->query($kind)->when($kind === 'article' && $article->exists, fn ($q) => $q->whereKeyNot($article->id))->orderBy(in_array($kind, ['service', 'package']) ? 'name' : 'title')->get() as $t) {
                $choices[$kind.':'.$t->id] = ucfirst($kind).' · '.($t->title ?? $t->name);
            }
        }
        foreach ($article->contentRelations as $r) {
            $choices[$r->kind.':'.$r->target_id] ??= ucfirst($r->kind).' · Existing selection (unavailable publicly)';
        }

        return view('admin.journal.form', compact('article', 'blocks', 'media', 'cover', 'social', 'relations', 'choices') + ['categories' => JournalCategory::orderBy('display_order')->get(), 'history' => $article->exists ? AuditEvent::with('actor')->where('subject_type', 'JournalArticle')->where('subject_id', $article->id)->latest('id')->limit(50)->get() : collect()]);
    }

    public function store(JournalRequest $request, JournalManager $manager)
    {
        $article = $manager->save($request->validated());

        return to_route('admin.journal.edit', $article)->with('status', 'Article saved.');
    }

    public function update(JournalRequest $request, JournalArticle $article, JournalManager $manager)
    {
        $manager->save($request->validated(), $article->id);

        return back()->with('status', 'Article saved.');
    }

    public function destroy(Request $request, JournalArticle $article, JournalManager $manager)
    {
        $data = $request->validate(['version' => 'required|integer|min:1']);
        $manager->delete($article->id, (int) $data['version']);

        return to_route('admin.journal.index')->with('status', 'Article deleted. Photographs remain in the Media library.');
    }

    public function preview(JournalArticle $article)
    {
        $article->load(['category', 'cover', 'socialImage', 'blocks', 'attachments.media', 'contentRelations' => fn ($q) => $q->withVisibleTargets()]);

        return response()->view('frontend.journal.show', compact('article') + ['preview' => true, 'related' => collect(), 'previous' => null, 'next' => null])->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
