<?php

// Disposable Phase 3E.2 fixtures only. Never an application/customer seed.
use App\Models\ContentPage;
use App\Models\Enquiry;
use App\Models\FaqCategory;
use App\Models\JournalCategory;
use App\Models\Offering;
use App\Models\OfferingCategory;
use App\Models\PortfolioCollection;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\WeddingStory;
use App\Services\FaqManager;
use App\Services\JournalManager;
use App\Services\OfferingManager;
use App\Services\PagePublishing;
use App\Services\StoryManager;
use App\Services\TestimonialManager;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$database = config('database.connections.sqlite.database');
if (getenv('THELEYRIA_QA') !== '1' || ! app()->environment('testing') || config('database.default') !== 'sqlite'
    || ! str_contains($database, '/readiness-qa/') || basename($database) !== 'phase3e2.sqlite') {
    throw new RuntimeException('Isolated Phase 3E.2 database required');
}
auth()->setUser(User::where('email', 'admin@example.test')->sole());
$mode = $argv[1] ?? 'seed';
$pages = app(PagePublishing::class);
$publishLegal = function (string $key) use ($pages) {
    $page = ContentPage::where('key', $key)->sole();
    $revision = $pages->save($page->id, ['title' => 'Synthetic '.$key.' policy', 'sections' => [['heading' => 'Synthetic test policy', 'text' => 'Synthetic fixture only, not owner legal wording. [Contact](/contact). [Cookie details](/cookie-policy).']]], $page->version, now('Asia/Kuala_Lumpur')->format('Y-m-d'));
    $pages->publish($page->id, $revision->id, $page->fresh()->version, true);
};
if ($mode === 'seed') {
    if (WeddingStory::where('slug', 'navigation-story')->exists()) {
        throw new RuntimeException('Navigation fixtures already exist');
    }
    $storyData = ['title' => 'Synthetic navigation story', 'slug' => 'navigation-story', 'category_id' => 1, 'cover_id' => 1, 'display_order' => 0, 'status' => 'published', 'content_approved' => true, 'version' => 0, 'portfolio_collection_id' => 1, 'blocks' => [['type' => 'text', 'schema_version' => 1, 'data' => ['text' => 'Synthetic narrative only.', 'alignment' => 'left']]]];
    $story = app(StoryManager::class)->save($storyData);
    app(StoryManager::class)->save([...$storyData, 'title' => 'PRIVATE NAVIGATION STORY', 'slug' => 'private-navigation-story', 'status' => 'draft', 'content_approved' => false]);
    $offers = [];
    foreach (['service', 'package'] as $kind) {
        $data = ['name' => 'Synthetic navigation '.$kind, 'slug' => 'navigation-'.$kind, 'category_id' => OfferingCategory::where('kind', $kind)->firstOrFail()->id, 'cover_id' => 1, 'excerpt' => 'Synthetic navigation fixture only.', 'description' => 'Synthetic test description.', 'gallery' => [], 'lists' => ['features' => ['Synthetic coverage']], 'display_order' => 0, 'status' => 'published', 'content_approved' => true, 'version' => 0, 'price_mode' => 'exact', 'currency' => 'MYR', 'base_price' => '5000.00', 'story_ids' => [$story->id], 'portfolio_ids' => [1]];
        if ($kind === 'package') {
            $data['service_ids'] = [$offers['service']->id];
        }
        $offers[$kind] = app(OfferingManager::class)->save($kind, $data);
        app(OfferingManager::class)->save($kind, [...$data, 'name' => 'PRIVATE NAVIGATION '.$kind, 'slug' => 'private-navigation-'.$kind, 'status' => 'draft', 'content_approved' => false]);
    }
    app(TestimonialManager::class)->save(['client_name' => 'PRIVATE NAVIGATION CLIENT', 'partner_name' => 'PRIVATE NAVIGATION PARTNER', 'title' => 'Synthetic navigation testimonial', 'internal_notes' => 'PRIVATE NAVIGATION NOTES', 'review' => 'Synthetic navigation testimonial with fixture consent.', 'status' => 'published', 'content_approved' => true, 'consent_status' => 'granted', 'consent_recorded_at' => now()->subDay()->format('Y-m-d H:i:s'), 'consent_reference' => 'PRIVATE NAVIGATION CONSENT', 'show_client_name' => false, 'show_client_photo' => false, 'version' => 0, 'display_order' => 0, 'portfolio_collection_id' => 1, 'wedding_story_id' => $story->id, 'service_id' => $offers['service']->id, 'package_id' => $offers['package']->id]);
    app(FaqManager::class)->save(['question' => 'Synthetic navigation question?', 'answer' => '[Contact the studio](/contact) or [view packages](/packages).', 'category_id' => FaqCategory::firstOrFail()->id, 'offering_ids' => [], 'active' => true, 'content_approved' => true, 'status' => 'published', 'display_order' => 0, 'version' => 0]);
    $article = ['title' => 'Synthetic navigation article', 'slug' => 'navigation-article', 'excerpt' => 'Synthetic navigation article excerpt.', 'category_id' => JournalCategory::firstOrFail()->id, 'cover_id' => 1, 'display_order' => 0, 'status' => 'published', 'review_status' => 'approved', 'content_approved' => true, 'author_approved' => false, 'version' => 0, 'blocks' => [['type' => 'link', 'schema_version' => 1, 'data' => ['label' => 'Synthetic story context', 'target_type' => 'story', 'target_id' => $story->id]]], 'relations' => [['kind' => 'package', 'target_id' => $offers['package']->id], ['kind' => 'story', 'target_id' => $story->id]]];
    app(JournalManager::class)->save($article);
    app(JournalManager::class)->save([...$article, 'title' => 'PRIVATE NAVIGATION ARTICLE', 'slug' => 'private-navigation-article', 'status' => 'draft', 'content_approved' => false, 'review_status' => 'not_reviewed']);
    $publishLegal('privacy');
} elseif ($mode === 'publish-cookies') {
    $publishLegal('cookies');
} elseif ($mode === 'withdraw') {
    // Deliberate synthetic states; UI authoring/permissions remain covered by existing suites.
    WeddingStory::where('slug', 'navigation-story')->update(['status' => 'draft']);
    Offering::whereIn('slug', ['navigation-service', 'navigation-package'])->update(['status' => 'draft']);
    PortfolioCollection::whereKey(1)->update(['status' => 'draft']);
} elseif ($mode === 'legal-cta') {
    foreach (['home' => ['cta_1_path' => '/cookie-policy'], 'shared' => ['cta_path' => '/cookie-policy']] as $key => $values) {
        $page = ContentPage::where('key', $key)->sole();
        $revision = $pages->save($page->id, $values, $page->version);
        $pages->publish($page->id, $revision->id, $page->fresh()->version, true);
    }
} elseif ($mode === 'clear-whatsapp') {
    $settings = SiteSetting::findOrFail(1);
    $settings->update(['data' => [...($settings->data ?? []), 'whatsapp' => null], 'version' => $settings->version + 1]);
} elseif ($mode === 'journey-check') {
    $enquiry = Enquiry::where('full_name', 'Synthetic Navigation Journey')->sole();
    if ($enquiry->offering_snapshot['package']['name'] !== 'Synthetic navigation package' || $enquiry->status !== 'new') {
        throw new RuntimeException('Package journey snapshot mismatch');
    }
} else {
    throw new RuntimeException('Unknown navigation fixture operation');
}
echo json_encode(['mode' => $mode, 'synthetic_only' => true]).PHP_EOL;
