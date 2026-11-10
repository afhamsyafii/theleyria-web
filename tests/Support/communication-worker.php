<?php

use App\Models\EmailTemplate;
use App\Models\Enquiry;
use App\Models\User;
use App\Services\Communications\CommunicationSettings;
use App\Services\Communications\DeliveryManager;
use App\Services\Communications\DeliveryRunner;
use App\Services\Communications\DeliveryTransport;
use App\Services\Communications\TemplateManager;
use App\Services\Communications\WorkflowCommunications;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Independent processes, isolated SQLite and synthetic data. Never uses a live mail provider.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

config(['app.env' => 'testing', 'database.default' => 'sqlite', 'database.connections.sqlite.database' => $argv[1], 'database.connections.sqlite.busy_timeout' => 10000, 'communications.live_delivery' => true, 'communications.allow_test_transport' => true, 'communications.mailer' => 'array', 'communications.queue_connection' => 'database']);
DB::purge('sqlite');
require __DIR__.'/mysql-audit-connection.php';
$kind = $argv[5];
if ($argv[2] === 'seed') {
    $u = User::factory()->create();
    $u->forceFill(['admin_role' => 'super-admin'])->save();
    auth()->setUser($u);
    $t = EmailTemplate::where('key', 'manual_followup')->sole();
    $spec = config('communication-templates.manual_followup');
    $r = app(TemplateManager::class)->save($t->id, $spec['subject'], $spec['body'], 1);
    app(TemplateManager::class)->publish($t->id, $r->id, 2, true, true);
    app(CommunicationSettings::class)->save(['enabled' => true, 'in_app' => true, 'sender_name' => 'Synthetic', 'from_address' => 'sender@example.test', 'reminder_lead_days' => 1], 1, true);
    DB::table('site_settings')->where('id', 1)->update(['version' => 3]);
    DB::table('content_revisions')->insert(['content_page_id' => 1, 'number' => 1, 'schema_version' => 1, 'data' => json_encode(['hero_h1_1' => 'Preserved earlier content']), 'created_at' => now(), 'updated_at' => now()]);
    $e = Enquiry::create(['full_name' => 'Synthetic race', 'email' => 'race@example.test', 'phone' => '123456789', 'event_date' => '2027-06-12', 'event_type' => 'Wedding', 'venue' => 'Synthetic', 'service' => 'Wedding Photography', 'message' => 'Synthetic only', 'consented_at' => now(), 'assigned_to' => $u->id, 'follow_up_date' => today('Asia/Kuala_Lumpur')->format('Y-m-d')]);
    $d = app(DeliveryManager::class)->preview($e, 'manual_followup', '00000000-0000-4000-8000-000000000001');
    if ($kind === 'claim') {
        app(DeliveryManager::class)->confirm($d->id, $d->version);
    }exit;
}
auth()->setUser(User::first());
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
    if ($kind === 'claim') {
        app()->instance(DeliveryTransport::class, new class($argv[4])extends DeliveryTransport
        {
            public function __construct(private string $marker) {}

            public function send(array $snapshot): array
            {
                file_put_contents($this->marker, "accepted\n", FILE_APPEND | LOCK_EX);
                usleep(150000);

                return ['simulation' => true, 'transport' => 'synthetic_marker'];
            }
        });
        echo app(DeliveryRunner::class)->run(1) ? 'processed' : 'skipped';
    } elseif ($kind === 'transition') {
        if ($worker === '1') {
            app(DeliveryManager::class)->confirm(1, 1);
        } else {
            app(DeliveryManager::class)->cancel(1, 1);
        }
        echo 'saved';
    } elseif ($kind === 'confirm') {
        app(DeliveryManager::class)->confirm(1, 1);
        echo 'saved';
    } elseif ($kind === 'remind') {
        echo app(WorkflowCommunications::class)->reminders();
    }
} catch (ValidationException) {
    echo 'stale';
}
