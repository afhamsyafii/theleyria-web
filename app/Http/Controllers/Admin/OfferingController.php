<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PublicOfferingController;
use App\Http\Requests\OfferingRequest;
use App\Models\AuditEvent;
use App\Models\MediaAsset;
use App\Models\Offering;
use App\Models\OfferingCategory;
use App\Models\PackageAddon;
use App\Models\PortfolioCollection;
use App\Models\WeddingStory;
use App\Services\OfferingManager;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OfferingController extends Controller
{
    public function index(Request $request, string $kind)
    {
        $data = $request->validate(['search' => 'nullable|string|max:200', 'status' => ['nullable', Rule::in(['draft', 'scheduled', 'published', 'archived'])]]);
        $offerings = Offering::where('kind', $kind)->with('category')->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$data['search'].'%'))->when($request->filled('status'), fn ($q) => $q->where('status', $data['status']))->editorialOrder()->paginate(20)->withQueryString();

        return view('admin.offerings.index', compact('offerings', 'kind'));
    }

    public function create(string $kind)
    {
        return $this->form(new Offering(['kind' => $kind, 'status' => 'draft', 'version' => 0, 'display_order' => 0, 'price_mode' => 'quotation', 'currency' => 'MYR']));
    }

    public function edit(string $kind, int $offering)
    {
        return $this->form(Offering::where('kind', $kind)->findOrFail($offering));
    }

    private function form(Offering $offering)
    {
        $offering->load(['cover', 'images.media', 'features', 'services', 'addons', 'portfolios', 'stories']);
        $gallery = $offering->images->map(fn ($image) => ['media_id' => $image->media_asset_id, 'caption' => $image->caption])->all();
        $lists = collect(Offering::FEATURE_GROUPS)->mapWithKeys(fn ($group) => [$group => $offering->items($group)->all()])->all();
        foreach (['gallery', 'lists'] as $field) {
            $old = old($field);
            if (is_string($old)) {
                $old = json_decode($old, true);
            }
            if (is_array($old)) {
                if ($field === 'gallery') {
                    $gallery = array_slice($old, 0, 100);
                } else {
                    $lists = array_intersect_key($old, $lists);
                }
            }
        }
        $ids = collect($gallery)->filter(fn ($image) => is_array($image) && is_scalar($image['media_id'] ?? null))->pluck('media_id')->all();
        $cover = filter_var(old('cover_id', $offering->cover_id), FILTER_VALIDATE_INT) ?: null;
        $ids[] = $cover;
        $media = MediaAsset::whereIn('id', array_filter($ids))->get()->mapWithKeys(fn ($image) => [$image->id => $image->pickerData()]);

        return view('admin.offerings.form', compact('offering', 'gallery', 'lists', 'media', 'cover') + [
            'kind' => $offering->kind, 'categories' => OfferingCategory::where('kind', $offering->kind)->orderBy('display_order')->get(),
            'services' => Offering::where('kind', 'service')->visible()->orderBy('name')->get(),
            'addons' => PackageAddon::where('active', true)->orderBy('display_order')->get(),
            'portfolios' => PortfolioCollection::visible()->orderBy('title')->get(), 'stories' => WeddingStory::visible()->orderBy('title')->get(),
            'history' => $offering->exists ? AuditEvent::with('actor')->where('subject_type', 'Offering')->where('subject_id', $offering->id)->latest('id')->limit(50)->get() : collect(),
        ]);
    }

    public function store(OfferingRequest $request, string $kind, OfferingManager $manager)
    {
        $offering = $manager->save($kind, $request->validated());

        return to_route('admin.offerings.edit', [$kind, $offering])->with('status', 'Content saved.');
    }

    public function update(OfferingRequest $request, string $kind, int $offering, OfferingManager $manager)
    {
        $manager->save($kind, $request->validated(), $offering);

        return back()->with('status', 'Content saved.');
    }

    public function destroy(Request $request, string $kind, int $offering, OfferingManager $manager)
    {
        $data = $request->validate(['version' => 'required|integer|min:1']);
        $manager->delete($kind, $offering, (int) $data['version']);

        return to_route('admin.offerings.index', $kind)->with('status', 'Content deleted. Photography and historical enquiry snapshots are retained.');
    }

    public function preview(string $kind, int $offering)
    {
        $offering = Offering::where('kind', $kind)->with(['category', 'cover', 'images.media', 'features'])->findOrFail($offering);

        return app(PublicOfferingController::class)->render($offering, true)->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'no-store, private');
    }
}
