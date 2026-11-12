<?php

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

it('serialises independent staff changes reset claims and owner recovery checks', function (string $kind) {
    $directory = sys_get_temp_dir().'/theleyria-staff-race-'.bin2hex(random_bytes(6));
    mkdir($directory, 0700);
    $database = $directory.'/isolated.sqlite';
    touch($database);
    $barrier = $directory.'/go';
    $workers = [];
    try {
        (new Process([PHP_BINARY, 'artisan', 'migrate', '--force', '--no-interaction'], base_path(), ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database, 'MAIL_MAILER' => 'array']))->mustRun();
        $seed = new Process([PHP_BINARY, base_path('tests/Support/staff-worker.php'), $database, 'seed', 'unused', $kind], base_path(), ['APP_ENV' => 'testing']);
        $seed->mustRun();
        expect($seed->getOutput())->toBe('seeded');
        foreach ([1, 2] as $id) {
            $worker = new Process([PHP_BINARY, base_path('tests/Support/staff-worker.php'), $database, (string) $id, $barrier, $kind], base_path(), ['APP_ENV' => 'testing']);
            $worker->start();
            $workers[] = $worker;
        }
        $deadline = microtime(true) + 10;
        while (! file_exists($barrier.'.ready.1') || ! file_exists($barrier.'.ready.2')) {
            if (microtime(true) > $deadline) {
                throw new RuntimeException('Staff workers failed to reach barrier');
            }
            usleep(10000);
        }
        touch($barrier);
        $results = [];
        foreach ($workers as $worker) {
            $worker->wait();
            expect($worker->isSuccessful())->toBeTrue($worker->getErrorOutput());
            $results[] = $worker->getOutput();
        }
        $pdo = new PDO('sqlite:'.$database);
        expect((int) $pdo->query("SELECT count(*) FROM users WHERE admin_role='super-admin' AND is_active=1 AND password_setup_required=0")->fetchColumn())->toBeGreaterThanOrEqual(1);
        if (in_array($kind, ['actor-revocation', 'status-revocation'], true)) {
            expect($results[0])->toBe('saved')->and($results[1])->toBeIn(['saved', 'denied']);
            expect($pdo->query('SELECT admin_role FROM users WHERE id=3')->fetchColumn())->toBe($results[1] === 'saved' ? 'admin' : 'editor');
        } else {
            sort($results);
            expect($results)->toBe($kind === 'last-owner' ? ['protected', 'saved'] : ['saved', 'stale']);
        }
        if ($kind === 'reset-token') {
            expect((int) $pdo->query('SELECT count(*) FROM password_reset_tokens')->fetchColumn())->toBe(0);
        }
        $pdo = null;
    } finally {
        foreach ($workers as $worker) {
            if ($worker->isRunning()) {
                $worker->stop();
            }
        }
        (new Filesystem)->deleteDirectory($directory);
    }
})->with(['last-owner', 'same-version', 'actor-revocation', 'status-revocation', 'reset-token']);
