<?php

namespace App\Http\Controllers;

use App\Models\Offering;
use App\Models\OfferingCategory;
use App\Models\OfferingSlug;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PublicOfferingController extends Controller
{
    public function services(Request $request)
    {
        return $this->index($request, 'service');
    }

    public function packages(Request $request)
    {
        return $this->index($request, 'package');
    }

    private function index(Request $request, string $kind)
    {
        $validator = Validator::make($request->query(), ['category' => 'nullable|string|max:180', 'page' => 'nullable|integer|min:1', 'compare' => 'sometimes|array|list|min:2|max:3', 'compare.*' => 'integer|distinct']);
        abort_if($validator->fails(), 422, 'Invalid category, page or comparison selection. Choose two or three published packages.');
        $data = $validator->validated();
        $items = Offering::where('kind', $kind)->visible()->with(['category', 'cover', 'features'])->when($request->filled('category'), fn ($q) => $q->whereHas('category', fn ($q) => $q->where('slug', $data['category'])))->editorialOrder()->paginate(9)->withQueryString();
        $categories = OfferingCategory::where('kind', $kind)->where('active', true)->whereHas('offerings', fn ($q) => $q->visible())->orderBy('display_order')->get();
        $comparison = collect();
        if ($kind === 'package' && isset($data['compare'])) {
            $comparison = Offering::where('kind', 'package')->visible()->with('features')->whereIn('id', $data['compare'])->editorialOrder()->get();
            abort_unless($comparison->count() === count($data['compare']), 404);
        }

        return $this->noStore(response()->view('frontend.offerings.index', compact('items', 'categories', 'comparison', 'kind')));
    }

    public function service(string $slug)
    {
        return $this->show('service', $slug);
    }

    public function package(string $slug)
    {
        return $this->show('package', $slug);
    }

    private function show(string $kind, string $slug)
    {
        $entry = OfferingSlug::where(['kind' => $kind, 'slug' => $slug])->firstOrFail();
        $offering = Offering::where('kind', $kind)->visible()->with(['category', 'cover', 'images.media', 'features'])->findOrFail($entry->offering_id);
        if ($offering->slug !== $slug) {
            return $this->noStore(redirect($offering->publicUrl(), 302));
        }

        return $this->render($offering);
    }

    public function render(Offering $offering, bool $preview = false)
    {
        $services = $offering->services()->visible()->with(['category', 'cover'])->editorialOrder()->get();
        $packages = $offering->packages()->visible()->with(['category', 'cover', 'features'])->editorialOrder()->limit(6)->get();
        $addons = $offering->addons()->where('active', true)->orderBy('display_order')->get();
        $portfolios = $offering->portfolios()->visible()->with(['category', 'cover'])->editorialOrder()->limit(3)->get();
        $stories = $offering->stories()->visible()->with(['category', 'cover'])->editorialOrder()->limit(3)->get();

        $faqs = $preview ? collect() : $offering->faqs()->visible()->with('category')->editorialOrder()->limit(6)->get();
        $testimonials = $preview ? collect() : Testimonial::visible()->withPublicRelations()->where($offering->kind.'_id', $offering->id)->editorialOrder()->limit(3)->get();

        return $this->noStore(response()->view('frontend.offerings.show', compact('offering', 'preview', 'services', 'packages', 'addons', 'portfolios', 'stories', 'faqs', 'testimonials')));
    }

    private function noStore($response)
    {
        $response->headers->set('Cache-Control', 'no-store, max-age=0');
        $response->headers->set('Surrogate-Control', 'no-store');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
