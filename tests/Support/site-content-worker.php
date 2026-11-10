<?php

use App\Models\ContentPage;
use App\Models\Enquiry;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\JournalCategory;
use App\Models\Offering;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\JournalManager;
use App\Services\MediaLibrary;
use App\Services\PagePublishing;
use App\Services\WebsiteSettings;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $argv[1], 'database.connections.sqlite.busy_timeout' => 10000, 'filesystems.disks.media.root' => dirname($argv[1]).'/files']);
DB::purge('sqlite');
require __DIR__.'/mysql-audit-connection.php';

if ($argv[2] === 'seed') {
    $u = User::factory()->create();
    $u->admin_role = 'admin';
    $u->save();
    auth()->setUser($u);
    $image = app(MediaLibrary::class)->upload([UploadedFile::fake()->image('synthetic.jpg')])[0];
    $image->update(['client_approved' => true, 'alt_text' => 'Synthetic photograph']);
    FaqCategory::create(['name' => 'Synthetic category', 'slug' => 'synthetic']);
    JournalCategory::create(['name' => 'Journal category', 'slug' => 'journal']);
    Faq::forceCreate(['question' => 'Preserved question', 'answer' => 'Preserved answer', 'answer_text' => 'Preserved answer', 'public_key' => (string) Str::ulid()]);
    Testimonial::create(['client_name' => 'Synthetic', 'title' => 'Preserved', 'review' => 'Preserved review']);
    Offering::create(['kind' => 'service', 'name' => 'Preserved prior offering', 'slug' => 'preserved', 'status' => 'draft']);
    Enquiry::create(['full_name' => 'Preserved enquiry', 'email' => 'qa@example.test', 'phone' => '+60 12345678', 'event_date' => '2027-06-13', 'event_type' => 'Wedding', 'venue' => 'QA venue', 'service' => 'Wedding Photography', 'message' => 'Synthetic rollback check', 'consented_at' => now(), 'service_id' => 1, 'offering_snapshot' => ['service' => ['name' => 'Preserved selection']]]);
} else {
    auth()->setUser(User::first());
}
$kind = $argv[4];
$manager = $kind === 'settings' ? app(WebsiteSettings::class) : app(PagePublishing::class);
if ($argv[2] === 'seed') {
    $journal = app(JournalManager::class)->save(['title' => 'Preserved Journal', 'slug' => 'preserved-journal', 'status' => 'draft', 'category_id' => 1, 'cover_id' => 1, 'review_status' => 'not_reviewed', 'display_order' => 0, 'version' => 0, 'blocks' => []]);
    echo 'seeded';
    exit;
}
$barrier = $argv[3];
$worker = $argv[2];
file_put_contents($barrier.'.ready.'.$worker, 'ready');
$deadline = microtime(true) + 10;
while (! file_exists($barrier)) {
    if (microtime(true) > $deadline) {
        exit(2);
    }usleep(10000);
}
try {
    if ($kind === 'settings') {
        $manager->save('branding', ['logo_id' => 1, 'copyright' => 'Synthetic worker '.$worker], 1, true);
    } else {
        $page = ContentPage::where('key', $kind === 'legal' ? 'privacy' : 'home')->firstOrFail();
        $values = $kind === 'legal' ? ['title' => 'Synthetic policy '.$worker, 'sections' => [['heading' => 'Test', 'text' => 'Synthetic wording']]] : ['hero_h1_1' => 'Synthetic worker '.$worker, 'social_image_id' => 1];
        $manager->save($page->id, $values, 1, '2026-11-07');
    }
    echo 'saved';
} catch (ValidationException) {
    echo 'stale';
}
