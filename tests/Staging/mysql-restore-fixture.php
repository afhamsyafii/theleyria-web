<?php

use App\Models\CommunicationDelivery;
use App\Models\CommunicationEvent;
use App\Models\ContentPage;
use App\Models\ContentRevision;
use App\Models\EmailTemplate;
use App\Models\Enquiry;
use App\Models\JournalArticle;
use App\Models\Offering;
use App\Models\User;
use App\Services\PagePublishing;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli' || getenv('THELEYRIA_MYSQL_AUDIT') !== '1'
    || ! preg_match('/^theleyria_audit_[a-f0-9]{12}$/D', getenv('THELEYRIA_MYSQL_DATABASE') ?: '')
    || ! in_array($argv[2] ?? '', ['prior', 'seed', 'verify', 'wrong-key'], true)) {
    throw new RuntimeException('Disposable MySQL restore fixture opt-in required');
}

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require __DIR__.'/../Support/mysql-audit-connection.php';
if ($argv[2] === 'wrong-key') {
    try {
        CommunicationDelivery::firstOrFail()->payload;
    } catch (DecryptException) {
        echo json_encode(['wrong_key_rejected' => true]);
        exit;
    }
    throw new RuntimeException('Wrong key was accepted');
}
if ($argv[2] === 'prior') {
    auth()->setUser(User::first());
    $page = ContentPage::where('key', 'home')->sole();
    app(PagePublishing::class)->save($page->id, ['hero_h1_1' => 'Synthetic retained revision'], $page->version);
    exit;
}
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
$hashes = [];
foreach ($tables as $row) {
    $name = array_values((array) $row)[0];
    $query = DB::table($name);
    foreach (DB::select('SHOW INDEX FROM `'.$name.'` WHERE Key_name = ?', ['PRIMARY']) as $index) {
        $query->orderBy($index->Column_name);
    }
    $rows = $query->get();
    $counts[$name] = $rows->count();
    $hashes[$name] = hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
}ksort($counts);
if (ContentRevision::first()->data['hero_h1_1'] !== 'Synthetic retained revision') {
    throw new RuntimeException('Prior CMS revision body lost');
}
ksort($hashes);
echo json_encode(['table_counts' => $counts, 'table_sha256' => $hashes, 'decimal' => '99999999.99', 'myt' => '2027-01-01 00:30', 'snapshot_decrypt' => true, 'history_preserved' => true]);
