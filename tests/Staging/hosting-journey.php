<?php

// Only the generated local schema/private media root; never deploy this fixture.
use App\Models\CommunicationDelivery;
use App\Models\Enquiry;
use App\Models\MediaAsset;
use App\Models\OfferingCategory;
use App\Models\User;
use App\Services\Communications\DeliveryTransport;
use App\Services\OfferingManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require __DIR__.'/../Support/phase3f-guard.php';
if (! phase3fEnvironment() || config('communications.live_delivery') !== false) {
    throw new RuntimeException('Generated MySQL environment and disabled delivery required');
}
$owner = User::where('email', 'homepage-admin@example.test')->where('admin_role', 'super-admin')->sole();
auth()->setUser($owner);
$mode = $argv[1] ?? '';
if ($mode === 'prepare') {
    if (Enquiry::where('email', 'hosting-journey@example.test')->exists()) {
        throw new RuntimeException('Fresh synthetic journey required');
    }
    $category = OfferingCategory::create(['kind' => 'service', 'name' => 'Synthetic staging service', 'slug' => 'hosting-service', 'active' => true]);
    app(OfferingManager::class)->save('service', ['name' => 'Synthetic hosting service', 'slug' => 'hosting-service', 'excerpt' => 'Isolated fixture only.', 'description' => 'Synthetic rehearsal; no actual offering.', 'category_id' => $category->id, 'cover_id' => MediaAsset::firstOrFail()->id, 'status' => 'published', 'content_approved' => true, 'version' => 0, 'gallery' => [], 'lists' => []]);
    echo json_encode(['synthetic_only' => true, 'owner_id' => $owner->id]);
} elseif ($mode === 'verify') {
    $e = Enquiry::where('email', 'hosting-journey@example.test')->sole();
    $checks = [
        'trusted_historical_snapshot' => ! empty($e->offering_snapshot['package']['name']) && ! empty($e->offering_snapshot['captured_at']),
        'confirmed_booking_and_assignment' => $e->status === 'confirmed' && $e->assigned_to === $owner->id,
        'consent_recorded' => $e->consented_at !== null,
        'fuse_still_disabled' => app(DeliveryTransport::class)->readiness() === 'live_delivery_disabled',
        'no_accepted_transport' => CommunicationDelivery::where('status', 'accepted')->count() === 0,
        'no_broker_jobs_or_failures' => DB::table('jobs')->count() === 0 && DB::table('failed_jobs')->count() === 0,
    ];
    echo json_encode(['synthetic_only' => true, 'checks' => $checks, 'passed' => ! in_array(false, $checks, true)]);
} else {
    throw new RuntimeException('Unknown mode');
}
