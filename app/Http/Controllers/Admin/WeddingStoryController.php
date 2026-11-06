<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\WeddingStoryRequest;
use App\Models\AuditEvent;
use App\Models\MediaAsset;
use App\Models\PortfolioCollection;
use App\Models\WeddingStory;
use App\Models\WeddingStoryCategory;
use App\Services\StoryManager;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WeddingStoryController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:200', 'status' => ['nullable', Rule::in(['draft', 'published', 'scheduled', 'archived'])]]);
        $stories = WeddingStory::with(['category', 'cover'])->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%'.$data['search'].'%'))->when($request->filled('status'), fn ($q) => $q->where('status', $data['status']))->editorialOrder()->paginate(20)->withQueryString();

        return view('admin.stories.index', compact('stories'));
    }

    public function create()
    {
        return $this->form(new WeddingStory(['status' => 'draft', 'display_order' => 0, 'version' => 0]));
    }

    public function edit(WeddingStory $story)
    {
        return $this->form($story);
    }

    private function form(WeddingStory $story)
    {
        $story->load(['cover', 'socialImage', 'blocks', 'attachments.media', 'author']);
        $blocks = $story->blocks->map(fn ($block) => $block->only(['type', 'schema_version', 'data']))->values()->all();
        $old = old('blocks');
        if ($old !== null) {
            $decoded = is_string($old) ? json_decode($old, true) : $old;
            if (is_array($decoded)) {
                $blocks = array_slice($decoded, 0, 50);
            }
        }
        $ids = [];
        foreach ($blocks as $block) {
            if (is_array($block) && is_array($block['data'] ?? null)) {
                foreach (is_array($block['data']['images'] ?? null) ? $block['data']['images'] : [] as $image) {
                    if (is_array($image) && is_scalar($image['media_id'] ?? null)) {
                        $ids[] = (int) $image['media_id'];
                    }
                }if (is_scalar($block['data']['poster_id'] ?? null)) {
                    $ids[] = (int) $block['data']['poster_id'];
                }
            }
        }
        $cover = filter_var(old('cover_id', $story->cover_id), FILTER_VALIDATE_INT);
        $social = filter_var(old('social_image_id', $story->social_image_id), FILTER_VALIDATE_INT);
        $ids[] = $cover;
        $ids[] = $social;
        $media = MediaAsset::whereIn('id', array_filter($ids))->get()->mapWithKeys(fn ($item) => [$item->id => $item->pickerData()]);

        return view('admin.stories.form', ['story' => $story, 'blocks' => $blocks, 'media' => $media, 'cover' => $cover ?: null, 'social' => $social ?: null, 'categories' => WeddingStoryCategory::orderBy('display_order')->get(),
            'portfolios' => PortfolioCollection::visible()->orderBy('title')->get(['id', 'title']), 'history' => $story->exists ? AuditEvent::with('actor')->where('subject_type', 'WeddingStory')->where('subject_id', $story->id)->latest('id')->limit(50)->get() : collect()]);
    }

    public function store(WeddingStoryRequest $request, StoryManager $manager)
    {
        $story = $manager->save($request->validated());

        return to_route('admin.stories.edit', $story)->with('status', 'Story saved.');
    }

    public function update(WeddingStoryRequest $request, WeddingStory $story, StoryManager $manager)
    {
        $manager->save($request->validated(), $story->id);

        return back()->with('status', 'Story saved.');
    }

    public function destroy(Request $request, WeddingStory $story, StoryManager $manager)
    {
        $data = $request->validate(['version' => 'required|integer|min:1']);
        $manager->delete($story->id, (int) $data['version']);

        return to_route('admin.stories.index')->with('status', 'Story deleted. Its photographs remain in the Media library.');
    }

    public function preview(WeddingStory $story)
    {
        $story->load(['cover', 'socialImage', 'category', 'blocks', 'attachments.media']);

        return response()->view('frontend.stories.show', ['story' => $story, 'preview' => true, 'related' => collect(), 'previous' => null, 'next' => null, 'portfolio' => null])->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
