<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PortfolioRequest;
use App\Models\AuditEvent;
use App\Models\MediaAsset;
use App\Models\PortfolioCategory;
use App\Models\PortfolioCollection;
use App\Services\PortfolioManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PortfolioController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:200', 'status' => ['nullable', Rule::in(['draft', 'published', 'archived'])]]);
        $collections = PortfolioCollection::with(['category', 'cover'])->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%'.$data['search'].'%'))->when($request->filled('status'), fn ($q) => $q->where('status', $data['status']))->editorialOrder()->paginate(20)->withQueryString();

        return view('admin.portfolio.index', compact('collections'));
    }

    public function create()
    {
        return $this->form(new PortfolioCollection(['status' => 'draft', 'display_order' => 0, 'version' => 0]));
    }

    public function edit(PortfolioCollection $collection)
    {
        return $this->form($collection);
    }

    private function form(PortfolioCollection $collection)
    {
        $collection->load(['images.media', 'cover', 'socialImage']);
        $gallery = $collection->images->map(fn ($item) => ['media_id' => $item->media_asset_id, 'caption' => $item->caption ?? '', 'emphasis' => $item->emphasis, 'title' => $item->media->title, 'thumbnail' => $item->media->variantUrl()])->values()->all();

        $oldGallery = old('gallery');
        if ($oldGallery !== null) {
            $items = is_string($oldGallery) ? json_decode($oldGallery, true) : $oldGallery;
            $gallery = [];
            foreach (is_array($items) ? array_slice($items, 0, 200) : [] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $id = filter_var($item['media_id'] ?? null, FILTER_VALIDATE_INT);
                $media = $id ? MediaAsset::find($id) : null;
                $gallery[] = ['media_id' => $id ?: 0, 'caption' => is_string($item['caption'] ?? null) ? $item['caption'] : '',
                    'emphasis' => in_array($item['emphasis'] ?? null, ['standard', 'wide', 'pair'], true) ? $item['emphasis'] : 'standard',
                    'title' => $media?->title ?? 'Unavailable image', 'thumbnail' => $media?->variantUrl() ?? asset('img/logo png hitam-01.png')];
            }
        }
        foreach (['cover_id' => 'cover', 'social_image_id' => 'socialImage'] as $field => $relation) {
            if (session()->hasOldInput($field)) {
                $id = filter_var(old($field), FILTER_VALIDATE_INT);
                $collection->setRelation($relation, $id ? MediaAsset::find($id) : null);
            }
        }

        return view('admin.portfolio.form', ['collection' => $collection, 'categories' => PortfolioCategory::orderBy('display_order')->get(), 'gallery' => $gallery, 'history' => $collection->exists ? AuditEvent::with('actor')->where('subject_type', 'PortfolioCollection')->where('subject_id', $collection->id)->latest('id')->limit(50)->get() : collect()]);
    }

    public function store(PortfolioRequest $request, PortfolioManager $manager)
    {
        $collection = $manager->save($request->validated());

        return to_route('admin.portfolio.edit', $collection)->with('status', 'Collection saved.');
    }

    public function update(PortfolioRequest $request, PortfolioCollection $collection, PortfolioManager $manager)
    {
        $manager->save($request->validated(), $collection->id);

        return back()->with('status', 'Collection saved.');
    }

    public function destroy(Request $request, PortfolioCollection $collection, PortfolioManager $manager)
    {
        Gate::authorize('publish-portfolio');
        $data = $request->validate(['version' => 'required|integer|min:1']);
        $manager->delete($collection->id, (int) $data['version']);

        return to_route('admin.portfolio.index')->with('status', 'Collection deleted. Its photographs remain in the Media library.');
    }

    public function preview(PortfolioCollection $collection)
    {
        $collection->load(['category', 'cover', 'socialImage', 'images.media']);

        return response()->view('frontend.portfolio.show', ['collection' => $collection, 'preview' => true, 'related' => collect(), 'previous' => null, 'next' => null])
            ->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'no-store, private');
    }
}
