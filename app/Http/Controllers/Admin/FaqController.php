<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\FaqRequest;
use App\Models\AuditEvent;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Offering;
use App\Services\FaqManager;
use Illuminate\Http\Request;

class FaqController extends CommunityContentController
{
    protected string $model = Faq::class;

    protected string $kind = 'faqs';

    protected string $titleField = 'question';

    protected function form($item)
    {
        $item->load(['category', 'offerings', 'placements']);

        return view('admin.community.faq-form', ['item' => $item, 'categories' => FaqCategory::orderBy('display_order')->get(), 'offerings' => Offering::visible()->orderBy('kind')->orderBy('name')->get(), 'history' => $item->exists ? AuditEvent::with('actor')->where('subject_type', 'Faq')->where('subject_id', $item->id)->latest('id')->limit(50)->get() : collect()]);
    }

    public function store(FaqRequest $request, FaqManager $manager)
    {
        $item = $manager->save($request->validated());

        return to_route('admin.faqs.edit', $item)->with('status', 'FAQ saved.');
    }

    public function update(FaqRequest $request, int $item, FaqManager $manager)
    {
        $manager->save($request->validated(), $item);

        return back()->with('status', 'FAQ saved.');
    }

    public function destroy(Request $request, int $item, FaqManager $manager)
    {
        $data = $request->validate(['version' => 'required|integer|min:1']);
        $manager->delete($item, (int) $data['version']);

        return to_route('admin.faqs.index')->with('status', 'FAQ deleted.');
    }

    public function preview(int $item)
    {
        return response()->view('admin.community.preview', ['kind' => 'faqs', 'item' => Faq::with('category')->findOrFail($item)])->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
