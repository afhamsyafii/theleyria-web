<?php

// Synthetic isolated fixtures only.
use App\Models\CalendarEntry;
use App\Models\ContentPage;
use App\Models\Enquiry;
use App\Models\FaqCategory;
use App\Models\JournalCategory;
use App\Models\OfferingCategory;
use App\Models\PortfolioCategory;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\WeddingStoryCategory;
use App\Services\MediaLibrary;
use App\Services\PortfolioManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require_once __DIR__.'/../Support/phase3f-guard.php';
if (! phase3fEnvironment() && (getenv('THELEYRIA_QA') !== '1' || app()->isProduction() || config('database.default') !== 'sqlite' || ! str_contains(config('database.connections.sqlite.database'), '/readiness-qa/'))) {
    throw new RuntimeException('Isolated readiness QA only');
}
if (strlen((string) getenv('SITE_TEST_PASSWORD')) < 12) {
    throw new RuntimeException('Supply a private synthetic QA password of at least twelve characters');
}
if (($argv[1] ?? '') === 'reset-journey') {
    $ids = Enquiry::where('full_name', 'Synthetic Full Journey Couple')->pluck('id');
    CalendarEntry::whereIn('enquiry_id', $ids)->delete();
    Enquiry::whereIn('id', $ids)->delete();
    exit;
}
if (($argv[1] ?? '') === 'reset-home') {
    SiteSetting::where('id', 1)->update(['data' => [], 'version' => DB::raw('version + 1')]);
    ContentPage::whereIn('key', ['home', 'shared'])->update(['published_revision_id' => null, 'version' => DB::raw('version + 1')]);
    exit;
}
if (($argv[1] ?? 'initial') === 'initial') {
    foreach (['admin' => 'super-admin', 'editor' => 'editor', 'manager' => 'admin'] as $name => $role) {
        $u = User::factory()->create(['name' => 'Synthetic '.$name, 'email' => $name.'@example.test', 'password' => bcrypt(getenv('SITE_TEST_PASSWORD'))]);
        $u->forceFill(['admin_role' => $role])->save();
    }
    auth()->setUser(User::where('email', 'admin@example.test')->sole());
    PortfolioCategory::create(['name' => 'QA Weddings', 'slug' => 'qa-weddings', 'active' => true]);
    WeddingStoryCategory::create(['name' => 'QA Stories', 'slug' => 'qa-stories', 'active' => true]);
    foreach (['service' => 'QA Services', 'package' => 'QA Packages'] as $kind => $name) {
        OfferingCategory::create(['kind' => $kind, 'name' => $name, 'slug' => 'qa-'.$kind.'s', 'active' => true]);
    }
    foreach (['QA Central Questions' => 'qa-central', 'QA Timeline Questions' => 'qa-timeline'] as $name => $slug) {
        FaqCategory::create(['name' => $name, 'slug' => $slug, 'active' => true]);
    }JournalCategory::create(['name' => 'QA Journal', 'slug' => 'qa-journal', 'active' => true]);
    Enquiry::create(['full_name' => 'QA Couple', 'email' => 'couple@example.test', 'phone' => '123456789', 'event_date' => '2027-06-12', 'event_type' => 'Wedding', 'venue' => 'Synthetic venue', 'service' => 'Wedding Photography', 'message' => 'Synthetic QA enquiry only.', 'consented_at' => now()]);
}
auth()->setUser(User::where('email', 'admin@example.test')->sole());
$ids = [];
for ($i = 0; $i < (($argv[1] ?? 'initial') === 'initial' ? 3 : 2); $i++) {
    $media = app(MediaLibrary::class)->upload([UploadedFile::fake()->image('synthetic.jpg', 1200, 1000)])[0];
    $media->update(['title' => 'Synthetic photo '.$media->id, 'alt_text' => 'Synthetic QA photograph', 'client_approved' => true]);
    $ids[] = $media->id;
}
if (($argv[1] ?? 'initial') === 'initial') {
    app(PortfolioManager::class)->save(['title' => 'QA Linked Collection', 'slug' => 'qa-linked-collection', 'category_id' => 1, 'cover_id' => 1, 'display_order' => 0, 'status' => 'published', 'version' => 0, 'gallery' => [['media_id' => 1, 'emphasis' => 'standard']]]);
}
echo json_encode(['synthetic_media' => $ids]);
