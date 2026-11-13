<?php

use App\Models\CommunicationDelivery;
use App\Services\Communications\DeliveryTransport;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require __DIR__.'/../Support/phase3f-guard.php';
if (! phase3fEnvironment()) {
    throw new RuntimeException('Owned disposable MySQL staging required');
}
$accepted = CommunicationDelivery::where('status', 'accepted');
$checks = [
    'default_staging_fuse_blocks_delivery' => app(DeliveryTransport::class)->readiness() === 'live_delivery_disabled',
    'actual_worker_accepted_simulated_records' => (clone $accepted)->count() > 0,
    'accepted_records_are_array_only' => (clone $accepted)->where(fn ($q) => $q->where('simulation', false)->orWhere('transport', '!=', 'array'))->count() === 0,
    'no_queued_work_remains' => DB::table('jobs')->count() === 0,
    'no_failed_broker_jobs' => DB::table('failed_jobs')->count() === 0,
    'private_media_outside_document_root' => ! str_starts_with(realpath(config('filesystems.disks.media.root')).'/', realpath(public_path()).'/'),
];
foreach ($checks as $name => $ok) {
    if (! $ok) {
        throw new RuntimeException('Operational fixture failed: '.$name);
    }
}
echo json_encode(['passed' => true, 'checks' => $checks, 'accepted_simulations' => (clone $accepted)->count(), 'production_operations_verified' => false], JSON_PRETTY_PRINT).PHP_EOL;
