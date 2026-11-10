<?php

use App\Models\BookingSetting;
use App\Models\Enquiry;
use App\Services\BookingManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Isolated process worker used only by the booking concurrency regression test.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $argv[1], 'database.connections.sqlite.busy_timeout' => 10000]);
DB::purge('sqlite');
require __DIR__.'/mysql-audit-connection.php';
if ($argv[2] === 'seed') {
    BookingSetting::findOrFail(1)->update(['annual_capacity' => 1]);
    foreach (['2027-06-12', $argv[3]] as $date) {
        Enquiry::create(['full_name' => 'Race fixture', 'email' => 'race@example.test', 'phone' => '123456789', 'event_date' => $date, 'event_type' => 'Wedding', 'venue' => 'Test', 'service' => 'Wedding Photography', 'message' => 'Isolated concurrency test', 'consented_at' => now()]);
    }
    exit(0);
}
$id = (int) $argv[2];
$enquiry = Enquiry::findOrFail($id);
file_put_contents($argv[3].'.ready.'.$id, 'ready');
$deadline = microtime(true) + 10;
while (! file_exists($argv[3])) {
    if (microtime(true) > $deadline) {
        fwrite(STDERR, 'Barrier timed out');
        exit(2);
    }
    usleep(10000);
}
try {
    app(BookingManager::class)->save(['date' => $enquiry->event_date->format('Y-m-d'), 'status' => 'confirmed', 'enquiry_id' => $id]);
    echo 'saved';
} catch (ValidationException $e) {
    echo 'conflict';
}
