<?php

use App\Models\CommunicationDelivery;
use App\Models\CommunicationEvent;
use App\Models\EmailTemplate;
use App\Models\Enquiry;
use App\Models\JournalArticle;
use App\Models\Offering;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require __DIR__.'/../Support/mysql-audit-connection.php';
if ($argv[2] === 'seed') {
    $u = User::first();
    auth()->setUser($u);
    $package = Offering::create(['kind' => 'package', 'name' => 'Synthetic precision', 'slug' => 'precision', 'price_mode' => 'exact', 'currency' => 'SGD', 'base_price' => '99999999.99']);
    $e = Enquiry::first();
    $e->update(['offering_snapshot' => ['package' => ['name' => 'Synthetic preserved selection', 'displayed_price' => 'SGD 9,999.99']]]);
    $article = JournalArticle::first();
    $utc = CarbonImmutable::parse('2027-01-01 00:30', 'Asia/Kuala_Lumpur')->utc();
    $article->update(['published_at' => $utc]);
    $t = EmailTemplate::first();
    $r = $t->revisions()->create(['number' => 1, 'subject' => 'Synthetic restore', 'body' => 'Synthetic restore body', 'schema_version' => 1]);
    $event = CommunicationEvent::create(['key' => 'synthetic-restore', 'kind' => 'manual', 'enquiry_id' => $e->id, 'data' => []]);
    CommunicationDelivery::create(['communication_event_id' => $event->id, 'email_template_revision_id' => $r->id, 'enquiry_id' => $e->id, 'idempotency_key' => hash('sha256', 'synthetic'), 'kind' => 'enquiry_ack', 'recipient_mask' => 's***@example.test', 'recipient_hash' => hash('sha256', 'synthetic-recipient'), 'payload' => ['text' => 'Synthetic encrypted restore snapshot'], 'guard' => [], 'status' => 'cancelled', 'expires_at' => now()]);
}
if (Offering::where('slug', 'precision')->sole()->base_price !== '99999999.99') {
    throw new RuntimeException('Decimal precision lost');
}
if (JournalArticle::first()->published_at->timezone('Asia/Kuala_Lumpur')->format('Y-m-d H:i') !== '2027-01-01 00:30') {
    throw new RuntimeException('MYT round-trip failed');
}
if (CommunicationDelivery::first()->payload['text'] !== 'Synthetic encrypted restore snapshot') {
    throw new RuntimeException('Snapshot key/restore failed');
}
if (! str_contains(json_encode(Enquiry::first()->offering_snapshot), 'Synthetic preserved selection')) {
    throw new RuntimeException('Historical snapshot lost');
}
$tables = DB::select('SHOW TABLES');
$counts = [];
foreach ($tables as $row) {
    $name = array_values((array) $row)[0];
    $counts[$name] = DB::table($name)->count();
}ksort($counts);
echo json_encode(['table_counts' => $counts, 'decimal' => '99999999.99', 'myt' => '2027-01-01 00:30', 'snapshot_decrypt' => true, 'history_preserved' => true]);
