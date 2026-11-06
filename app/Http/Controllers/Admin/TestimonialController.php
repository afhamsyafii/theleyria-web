<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\TestimonialRequest;
use App\Models\AuditEvent;
use App\Models\MediaAsset;
use App\Models\Offering;
use App\Models\PortfolioCollection;
use App\Models\Testimonial;
use App\Models\WeddingStory;
use App\Services\TestimonialManager;
use Illuminate\Http\Request;

class TestimonialController extends CommunityContentController
{
    protected string $model = Testimonial::class;

    protected string $kind = 'testimonials';

    protected string $titleField = 'title';

    protected function form($item)
    {
        $item->load(['clientPhoto', 'cover', 'portfolio', 'story', 'service', 'package']);
        $ids = [];
        foreach (['client_photo_id', 'cover_id'] as $field) {
            $ids[] = filter_var(old($field, $item->$field), FILTER_VALIDATE_INT) ?: null;
        }

        return view('admin.community.testimonial-form', ['item' => $item, 'media' => MediaAsset::whereIn('id', array_filter($ids))->get()->mapWithKeys(fn ($image) => [$image->id => $image->pickerData()]), 'portfolios' => PortfolioCollection::visible()->orderBy('title')->get(), 'stories' => WeddingStory::visible()->orderBy('title')->get(), 'services' => Offering::visible()->where('kind', 'service')->orderBy('name')->get(), 'packages' => Offering::visible()->where('kind', 'package')->orderBy('name')->get(), 'history' => $item->exists ? AuditEvent::with('actor')->where('subject_type', 'Testimonial')->where('subject_id', $item->id)->latest('id')->limit(50)->get() : collect()]);
    }

    public function store(TestimonialRequest $request, TestimonialManager $manager)
    {
        $item = $manager->save($request->validated());

        return to_route('admin.testimonials.edit', $item)->with('status', 'Testimonial saved.');
    }

    public function update(TestimonialRequest $request, int $item, TestimonialManager $manager)
    {
        $manager->save($request->validated(), $item);

        return back()->with('status', 'Testimonial saved.');
    }

    public function destroy(Request $request, int $item, TestimonialManager $manager)
    {
        $data = $request->validate(['version' => 'required|integer|min:1']);
        $manager->delete($item, (int) $data['version']);

        return to_route('admin.testimonials.index')->with('status', 'Testimonial deleted. Photographs remain in the Media library.');
    }

    public function preview(int $item)
    {
        $item = Testimonial::withPublicRelations()->findOrFail($item);

        return response()->view('admin.community.preview', ['kind' => 'testimonials', 'item' => $item])->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
