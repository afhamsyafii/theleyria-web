<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ContactController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PublicCommunityController;
use App\Http\Controllers\PublicHomepageController;
use App\Http\Controllers\PublicJournalController;
use App\Http\Controllers\PublicOfferingController;
use App\Http\Controllers\PublicPortfolioController;
use App\Http\Controllers\PublicWeddingStoryController;
use App\Models\AuditEvent;
use App\Models\ContentPage;
use App\Models\ContentRevision;
use App\Models\MediaAsset;
use App\Services\PagePublishing;
use App\Services\SiteContent;
use Illuminate\Http\Request;

class WebsiteContentController extends Controller
{
    public function index()
    {
        return view('admin.website.pages', ['pages' => ContentPage::with('publishedRevision')->withCount('revisions')->get()]);
    }

    public function edit(ContentPage $page)
    {
        abort_unless(config('website-content.'.$page->key), 404);
        $page->load(['revisions', 'publishedRevision']);
        $draft = $page->revisions->first();
        $data = $draft?->data ?? [];
        $assets = [];
        foreach (config('website-content.'.$page->key.'.fields') as $key => $field) {
            if ($field['type'] === 'asset') {
                $assets[$key] = MediaAsset::find(filter_var(old('values.'.$key, $data[$key] ?? null), FILTER_VALIDATE_INT) ?: null);
            }
        }

        return view('admin.website.page-form', compact('page', 'draft', 'data', 'assets') + ['spec' => config('website-content.'.$page->key), 'history' => AuditEvent::with('actor')->where('subject_type', 'ContentPage')->where('subject_id', $page->id)->latest('id')->limit(50)->get()]);
    }

    public function store(Request $request, ContentPage $page, PagePublishing $manager)
    {
        if (is_string($request->input('values.sections'))) {
            $request->merge(['values' => [...$request->input('values', []), 'sections' => json_decode($request->input('values.sections'), true)]]);
        }
        $data = $request->validate(['values' => 'present|array', 'version' => 'required|integer|min:1', 'effective_date' => 'nullable|date_format:Y-m-d']);
        $manager->save($page->id, $data['values'], (int) $data['version'], $data['effective_date'] ?? null);

        return back()->with('status', 'Page draft saved. Public content is unchanged until an Admin approves a revision.');
    }

    public function publish(Request $request, ContentPage $page, PagePublishing $manager)
    {
        $data = $request->validate(['revision' => 'required|integer|min:1', 'version' => 'required|integer|min:1', 'approved' => 'required|accepted']);
        $manager->publish($page->id, (int) $data['revision'], (int) $data['version'], true);

        return back()->with('status', 'Approved revision published.');
    }

    public function reset(Request $request, ContentPage $page, PagePublishing $manager)
    {
        $data = $request->validate(['version' => 'required|integer|min:1']);
        $manager->reset($page->id, (int) $data['version']);

        return back()->with('status', 'Original fallback content restored. Revision history retained.');
    }

    public function preview(ContentPage $page, ContentRevision $revision, SiteContent $content)
    {
        abort_unless($revision->content_page_id === $page->id && $revision->schema_version === 1, 404);
        $content->preview($page->key, $revision->data);
        if (config('website-content.'.$page->key.'.legal')) {
            $response = response()->view('frontend.pages.legal', compact('page', 'revision') + ['preview' => true]);
        } else {
            $response = match ($page->key) {
                'home' => app()->call([app(PublicHomepageController::class), '__invoke']),'about' => app(PublicCommunityController::class)->about(),'experience' => response()->view('frontend.pages.experience'),'contact' => app(ContactController::class)->index(request()),'portfolio' => app(PublicPortfolioController::class)->index(request()),'stories' => app(PublicWeddingStoryController::class)->index(request()),'journal' => app(PublicJournalController::class)->index(request()),'faq' => app(PublicCommunityController::class)->faq(request()),'services' => app(PublicOfferingController::class)->services(request()),'packages' => app(PublicOfferingController::class)->packages(request()),'shared' => response()->view('admin.website.cta-preview'),default => abort(404)
            };
        }

        return $response->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
