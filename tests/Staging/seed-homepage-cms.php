<?php

// Disposable homepage integration fixtures. Never a customer/application seed.
use App\Models\Enquiry;
use App\Models\MediaAsset;
use App\Models\Offering;
use App\Models\OfferingCategory;
use App\Models\PortfolioCategory;
use App\Models\PortfolioCollection;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\WeddingStory;
use App\Models\WeddingStoryCategory;
use App\Services\MediaLibrary;
use App\Services\OfferingManager;
use App\Services\PortfolioManager;
use App\Services\StoryManager;
use App\Services\TestimonialManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require_once __DIR__.'/../Support/phase3f-guard.php';
$database = config('database.connections.sqlite.database');
$root = phase3fEnvironment() ? getenv('PHASE3F_ROOT') : dirname($database);
if (! phase3fEnvironment() && (getenv('THELEYRIA_QA') !== '1' || ! app()->environment('local', 'testing') || config('database.default') !== 'sqlite'
    || basename($root) !== 'homepage-cms' || basename($database) !== 'homepage-cms.sqlite'
    || config('filesystems.disks.media.root') !== $root.'/media' || config('mail.default') !== 'array'
    || config('communications.live_delivery'))) {
    throw new RuntimeException('Explicit disposable homepage CMS database/media and disabled live mail required');
}
$mode = $argv[1] ?? '';
$result = ['mode' => $mode, 'synthetic_only' => true];
if ($mode !== 'seed' && User::where('email', 'homepage-admin@example.test')->where('admin_role', 'super-admin')->count() !== 1) {
    throw new RuntimeException('Generated synthetic homepage fixture owner required');
}
if ($mode === 'seed') {
    if (User::exists() || MediaAsset::exists()) {
        throw new RuntimeException('Seed requires the empty isolated fixture database');
    }
    if (strlen(getenv('QA_PASSWORD') ?: '') < 20) {
        throw new RuntimeException('Supply a generated private synthetic password');
    }
    $admin = User::factory()->create(['name' => 'Synthetic homepage administrator', 'email' => 'homepage-admin@example.test', 'password' => bcrypt(getenv('QA_PASSWORD'))]);
    $admin->forceFill(['admin_role' => 'super-admin'])->save();
    auth()->setUser($admin);
    $storyCategory = WeddingStoryCategory::create(['name' => 'Synthetic stories', 'slug' => 'home-stories', 'active' => true]);
    $portfolioCategory = PortfolioCategory::create(['name' => 'Synthetic collections', 'slug' => 'home-collections', 'active' => true]);
    $packageCategory = OfferingCategory::create(['kind' => 'package', 'name' => 'Synthetic packages', 'slug' => 'home-packages', 'active' => true]);
    $images = [];
    foreach (range(0, 7) as $i) {
        // Patterned generated graphics only; do not associate stock or real client photography with synthetic people.
        $im = imagecreatetruecolor(1600, 1067);
        for ($y = 0; $y < 1067; $y += 5) {
            for ($x = 0; $x < 1600; $x += 5) {
                $color = imagecolorallocate($im, ($x + $i * 29) % 180, ($y + $i * 43) % 180, ($x + $y + $i * 31) % 180);
                imagefilledrectangle($im, $x, $y, $x + 4, $y + 4, $color);
            }
        }
        $path = $root.'/synthetic-upload-'.$i.'.jpg';
        imagejpeg($im, $path, 90);
        imagedestroy($im);
        try {
            $image = app(MediaLibrary::class)->upload([new UploadedFile($path, 'synthetic-'.$i.'.jpg', 'image/jpeg', null, true)])[0];
        } finally {
            @unlink($path);
        }
        $image->update(['alt_text' => 'Synthetic geometric photograph '.$i, 'client_approved' => true]);
        $images[] = $image;
    }
    foreach (range(0, 5) as $i) {
        $story = ['title' => 'Synthetic homepage story '.$i, 'slug' => 'home-story-'.$i, 'excerpt' => 'Synthetic public narrative for isolated CMS validation.', 'couple_names' => 'PRIVATE HOME COUPLE '.$i, 'location' => 'PRIVATE HOME LOCATION '.$i, 'event_date' => '2026-09-18', 'category_id' => $storyCategory->id, 'cover_id' => $images[$i]->id, 'status' => 'published', 'content_approved' => true, 'featured' => $i === 0, 'display_order' => $i, 'version' => 0, 'blocks' => [['type' => 'image', 'schema_version' => 1, 'data' => ['images' => [['media_id' => $images[6]->id, 'caption' => 'Synthetic secondary image']]]]]];
        app(StoryManager::class)->save($story);
        app(PortfolioManager::class)->save(['title' => 'Synthetic homepage collection '.$i, 'slug' => 'home-collection-'.$i, 'description' => 'Synthetic public collection description.', 'category_id' => $portfolioCategory->id, 'cover_id' => $images[$i]->id, 'status' => 'published', 'display_order' => $i, 'featured' => $i === 0, 'version' => 0, 'location' => 'PRIVATE COLLECTION LOCATION '.$i, 'gallery' => [['media_id' => $images[$i]->id, 'emphasis' => 'standard']]]);
        app(OfferingManager::class)->save('package', ['name' => 'Synthetic homepage package '.$i, 'slug' => 'home-package-'.$i, 'excerpt' => 'Synthetic package summary.', 'description' => 'Synthetic package description for isolated testing only.', 'category_id' => $packageCategory->id, 'cover_id' => $images[$i]->id, 'status' => 'published', 'content_approved' => true, 'featured' => $i === 0, 'display_order' => $i, 'version' => 0, 'gallery' => [], 'lists' => ['inclusions' => ['Synthetic inclusion']], 'price_mode' => ['exact', 'starting', 'quotation', 'hidden', 'exact', 'exact'][$i], 'base_price' => ['1288.25', '2388.50', '8765.43', '7654.32', '999.00', '888.00'][$i], 'currency' => $i === 1 ? 'SGD' : 'MYR']);
        app(TestimonialManager::class)->save(['title' => 'Synthetic review '.$i, 'review' => 'Synthetic consented homepage review '.$i.'. These are isolated test words.', 'client_name' => 'PRIVATE HOME CLIENT '.$i, 'partner_name' => 'PRIVATE HOME PARTNER '.$i, 'internal_notes' => 'PRIVATE HOME NOTES', 'consent_reference' => 'PRIVATE HOME CONSENT', 'consent_recorded_at' => now()->subDay()->format('Y-m-d H:i:s'), 'consent_status' => 'granted', 'content_approved' => true, 'status' => 'published', 'display_order' => $i, 'featured' => $i === 0, 'version' => 0, 'cover_id' => $images[$i]->id, 'show_cover_photo' => true]);
    }
    app(StoryManager::class)->save([...$story, 'title' => 'PRIVATE DRAFT STORY', 'slug' => 'private-home-story', 'status' => 'draft', 'content_approved' => false]);
} elseif (in_array($mode, ['empty', 'one', 'two', 'full', 'withdrawn', 'hidden-price'], true)) {
    // Deliberate, reversible synthetic states; publication managers/permissions covered in PHP tests.
    $count = ['empty' => 0, 'one' => 1, 'two' => 2, 'full' => 6, 'withdrawn' => 0, 'hidden-price' => 6][$mode];
    foreach ([PortfolioCollection::class, Offering::class, WeddingStory::class] as $class) {
        $class::where('slug', 'like', 'home-%')->update(['status' => 'draft']);
        $class::where('slug', 'like', 'home-%')->where('display_order', '<', $count)->update(['status' => 'published', 'published_at' => now()->subMinute()]);
    }
    Testimonial::query()->update(['consent_status' => 'withdrawn']);
    Testimonial::where('display_order', '<', $count)->update(['consent_status' => 'granted']);
    Offering::where('slug', 'home-package-0')->update(['price_mode' => $mode === 'hidden-price' ? 'hidden' : 'exact']);
} elseif ($mode === 'realistic') {
    // Labelled synthetic, realistic-length public copy; no real client identities or promises.
    foreach (WeddingStory::where('slug', 'like', 'home-story-%')->get() as $row) {
        $row->update(['title' => 'Synthetic staging story '.$row->id.': a quiet celebration with the people who matter', 'excerpt' => 'Synthetic editorial copy for staging only. '.str_repeat('Unposed moments and the spaces between them give this fictional celebration its rhythm. ', 3)]);
    }
    foreach (PortfolioCollection::where('slug', 'like', 'home-collection-%')->get() as $row) {
        $row->update(['title' => 'Synthetic staging collection '.$row->id.': a garden celebration and an evening reception', 'description' => 'Synthetic staging description only. '.str_repeat('A sequence of candid moments, thoughtful details and shared celebrations. ', 3)]);
    }
    foreach (Offering::where('slug', 'like', 'home-package-%')->get() as $row) {
        $row->update(['name' => 'Synthetic staging photography and film collection '.$row->id, 'excerpt' => 'Synthetic package text for layout verification only. '.str_repeat('Details would be confirmed in an owner-approved written proposal. ', 3)]);
    }
    Testimonial::query()->update(['review' => 'Synthetic consent fixture, never a real client review. '.str_repeat('This fictional account describes time spent with family and friends, quiet observations and a celebration remembered through photographs. ', 6)]);
} elseif ($mode === 'journey-count') {
    $result['count'] = Enquiry::where('full_name', 'Synthetic Homepage CMS Journey')->count();
} elseif ($mode === 'journey-check') {
    $query = Enquiry::where('full_name', 'Synthetic Homepage CMS Journey');
    if (! isset($argv[2]) || ! ctype_digit($argv[2]) || $query->count() !== (int) $argv[2] + 1) {
        throw new RuntimeException('Exactly one new synthetic journey enquiry required');
    }
    $enquiry = $query->latest('id')->firstOrFail();
    if ($enquiry->status !== 'new' || ($enquiry->offering_snapshot['package']['displayed_price'] ?? null) !== 'MYR 1,288.25') {
        throw new RuntimeException('Historical package snapshot mismatch');
    }
} else {
    throw new RuntimeException('Unknown fixture mode');
}
echo json_encode($result).PHP_EOL;
