<?php

use App\Models\Enquiry;
use App\Models\OfferingCategory;
use App\Models\User;
use App\Services\MediaLibrary;
use App\Services\OfferingManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $argv[1], 'database.connections.sqlite.busy_timeout' => 10000, 'filesystems.disks.media.root' => dirname($argv[1]).'/files']);
DB::purge('sqlite');
require __DIR__.'/mysql-audit-connection.php';
$kind = $argv[4];
if ($argv[2] === 'seed') {
    $user = User::factory()->create();
    $user->admin_role = 'admin';
    $user->save();
    auth()->setUser($user);
    $category = OfferingCategory::create(['kind' => $kind, 'name' => 'QA', 'slug' => 'qa']);
    $media = app(MediaLibrary::class)->upload([UploadedFile::fake()->image('qa.jpg')])[0];
    $media->update(['alt_text' => 'Synthetic', 'client_approved' => true]);
    app(OfferingManager::class)->save($kind, ['name' => 'Initial', 'slug' => 'initial', 'category_id' => $category->id, 'cover_id' => $media->id, 'display_order' => 0, 'status' => 'draft', 'version' => 0, 'gallery' => [], 'lists' => [], ...($kind === 'package' ? ['price_mode' => 'quotation', 'currency' => 'MYR'] : [])]);
    Enquiry::create(['full_name' => 'Preserved QA enquiry', 'email' => 'qa@example.test', 'phone' => '+60 12345678', 'event_date' => '2027-06-13', 'event_type' => 'Wedding', 'venue' => 'QA venue', 'service' => 'Wedding Photography', 'message' => 'Synthetic rollback preservation', 'consented_at' => now(), $kind.'_id' => 1, 'offering_snapshot' => ['schema_version' => 1, $kind => ['name' => 'Initial']]]);
    exit;
}
auth()->setUser(User::first());
$worker = $argv[2];
$barrier = $argv[3];
file_put_contents($barrier.'.ready.'.$worker, 'ready');
$deadline = microtime(true) + 10;
while (! file_exists($barrier)) {
    if (microtime(true) > $deadline) {
        exit(2);
    }
    usleep(10000);
}
try {
    app(OfferingManager::class)->save($kind, ['name' => 'Worker '.$worker, 'slug' => 'initial', 'category_id' => 1, 'cover_id' => 1, 'display_order' => 0, 'status' => $worker === '1' ? 'published' : 'draft', 'content_approved' => true, 'version' => 1, 'gallery' => [], 'lists' => ['features' => ['Worker '.$worker]], ...($kind === 'package' ? ['price_mode' => 'quotation', 'currency' => 'MYR'] : [])], 1);
    echo 'saved';
} catch (ValidationException) {
    echo 'stale';
}
