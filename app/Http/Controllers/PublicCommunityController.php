<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PublicCommunityController extends Controller
{
    public function about()
    {
        $testimonials = Testimonial::visible()->withPublicRelations()->editorialOrder()->limit(6)->get();

        return $this->noStore(response()->view('frontend.pages.about', compact('testimonials')));
    }

    public function faq(Request $request)
    {
        $validator = Validator::make($request->query(), ['q' => 'nullable|string|max:200', 'category' => 'nullable|string|max:180', 'page' => 'nullable|integer|min:1|max:100000']);
        abort_if($validator->fails(), 422, 'Invalid FAQ search or page.');
        $data = $validator->validated();
        $search = trim($data['q'] ?? '');
        $category = $data['category'] ?? '';
        $faqs = Faq::visible()->with('category')->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('question', 'like', '%'.$search.'%')->orWhere('answer_text', 'like', '%'.$search.'%')->orWhereHas('category', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))))->when($category !== '', fn ($q) => $q->whereHas('category', fn ($q) => $q->where('slug', $category)))->editorialOrder()->paginate(20)->withQueryString();
        if ($request->expectsJson()) {
            return $this->noStore(response()->json(['html' => view('frontend.community.faq-results', compact('faqs', 'search', 'category'))->render(), 'total' => $faqs->total(), 'page' => $faqs->currentPage(), 'lastPage' => $faqs->lastPage()]));
        }
        $categories = FaqCategory::where('active', true)->whereHas('faqs', fn ($q) => $q->visible())->orderBy('display_order')->get();

        return $this->noStore(response()->view('frontend.pages.faq', compact('faqs', 'categories', 'search', 'category')));
    }

    private function noStore($response)
    {
        $response->headers->set('Cache-Control', 'no-store, max-age=0');
        $response->headers->set('Surrogate-Control', 'no-store');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
