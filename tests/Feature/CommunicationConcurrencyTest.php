<?php

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

it('serializes communication claims confirmations and reminders across independent processes', function (string $kind) {
    $dir = sys_get_temp_dir().'/theleyria-comms-'.bin2hex(random_bytes(6));
    mkdir($dir, 0700);
    $db = $dir.'/qa.sqlite';
    touch($db);
    $workers = [];
    $barrier = $dir.'/go';
    $marker = $dir.'/provider';
    try {
        (new Process([PHP_BINARY, 'artisan', 'migrate', '--force', '--no-interaction'], base_path(), ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $db, 'APP_ENV' => 'testing']))->mustRun();
        (new Process([PHP_BINARY, base_path('tests/Support/communication-worker.php'), $db, 'seed', $barrier, $marker, $kind], base_path()))->mustRun();
        foreach (['1', '2'] as $id) {
            $p = new Process([PHP_BINARY, base_path('tests/Support/communication-worker.php'), $db, $id, $barrier, $marker, $kind], base_path());
            $p->start();
            $workers[] = $p;
        }
        $deadline = microtime(true) + 10;
        while (! file_exists($barrier.'.ready.1') || ! file_exists($barrier.'.ready.2')) {
            if (microtime(true) > $deadline) {
                throw new RuntimeException('Barrier timeout');
            }usleep(10000);
        }touch($barrier);
        $out = [];
        foreach ($workers as $p) {
            $p->wait();
            expect($p->isSuccessful())->toBeTrue($p->getErrorOutput());
            $out[] = $p->getOutput();
        }sort($out);
        $pdo = new PDO('sqlite:'.$db);
        if ($kind === 'claim') {
            expect($out)->toBe(['processed', 'skipped'])->and(file_get_contents($marker))->toBe("accepted\n")->and((int) $pdo->query('SELECT count(*) FROM communication_attempts')->fetchColumn())->toBe(1)->and($pdo->query('SELECT status FROM communication_deliveries')->fetchColumn())->toBe('accepted');
        } elseif ($kind === 'transition') {
            expect($out)->toBe(['saved', 'stale'])->and((int) $pdo->query('SELECT count(*) FROM jobs')->fetchColumn())->toBeLessThanOrEqual(1)->and($pdo->query('SELECT status FROM communication_deliveries')->fetchColumn())->toBeIn(['queued', 'cancelled'])->and((int) $pdo->query('SELECT count(*) FROM communication_attempts')->fetchColumn())->toBe(0);
        } elseif ($kind === 'confirm') {
            expect($out)->toBe(['saved', 'saved'])->and((int) $pdo->query('SELECT count(*) FROM jobs')->fetchColumn())->toBe(1);
        } else {
            expect($out)->toBe(['0', '1'])->and((int) $pdo->query("SELECT count(*) FROM communication_events WHERE kind='followup_upcoming'")->fetchColumn())->toBe(1)->and((int) $pdo->query('SELECT count(*) FROM notifications')->fetchColumn())->toBe(1);
        }
        // Additive rollback removes only this phase, leaving approved content and business records.
        $steps = (int) $pdo->query("SELECT count(*) FROM migrations WHERE migration >= '2026_11_07_900000_create_communications'")->fetchColumn();
        (new Process([PHP_BINARY, 'artisan', 'migrate:rollback', '--step='.$steps, '--force', '--no-interaction'], base_path(), ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $db, 'APP_ENV' => 'testing']))->mustRun();
        expect((int) $pdo->query("SELECT count(*) FROM sqlite_master WHERE type='table' AND name IN ('communication_deliveries','communication_events','email_templates','communication_settings')")->fetchColumn())->toBe(0);
        expect((int) $pdo->query('SELECT count(*) FROM enquiries')->fetchColumn())->toBe(1)->and((int) $pdo->query('SELECT annual_capacity FROM booking_settings')->fetchColumn())->toBe(24)->and((int) $pdo->query('SELECT count(*) FROM content_pages')->fetchColumn())->toBeGreaterThan(0);
        expect((int) $pdo->query('SELECT version FROM site_settings WHERE id=1')->fetchColumn())->toBe(3)->and($pdo->query('SELECT data FROM content_revisions')->fetchColumn())->toContain('Preserved earlier content');
        $pdo = null;
    } finally {
        foreach ($workers as $p) {
            if ($p->isRunning()) {
                $p->stop();
            }
        }(new Filesystem)->deleteDirectory($dir);
    }
})->with(['claim', 'confirm', 'remind', 'transition']);
