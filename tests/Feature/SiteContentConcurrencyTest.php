<?php

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

it('serializes website settings page and legal drafts and preserves previous modules on rollback', function (string $kind) {
    $directory = sys_get_temp_dir().'/theleyria-community-'.bin2hex(random_bytes(6));
    mkdir($directory, 0700);
    $db = $directory.'/qa.sqlite';
    touch($db);
    $barrier = $directory.'/go';
    $workers = [];
    try {
        (new Process([PHP_BINARY, 'artisan', 'migrate', '--force', '--no-interaction'], base_path(), ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $db, 'APP_ENV' => 'testing']))->mustRun();
        (new Process([PHP_BINARY, base_path('tests/Support/site-content-worker.php'), $db, 'seed', '', $kind], base_path()))->mustRun();
        foreach (['1', '2'] as $id) {
            $process = new Process([PHP_BINARY, base_path('tests/Support/site-content-worker.php'), $db, $id, $barrier, $kind], base_path());
            $process->start();
            $workers[] = $process;
        }
        $deadline = microtime(true) + 10;
        while (! file_exists($barrier.'.ready.1') || ! file_exists($barrier.'.ready.2')) {
            if (microtime(true) > $deadline) {
                throw new RuntimeException('Workers failed to reach barrier');
            }usleep(10000);
        }touch($barrier);
        $outcomes = [];
        foreach ($workers as $worker) {
            $worker->wait();
            expect($worker->isSuccessful())->toBeTrue($worker->getErrorOutput());
            $outcomes[] = $worker->getOutput();
        }sort($outcomes);
        expect($outcomes)->toBe(['saved', 'stale']);
        $pdo = new PDO('sqlite:'.$db);
        expect((int) $pdo->query('SELECT version FROM '.($kind === 'settings' ? 'site_settings' : 'content_pages').($kind === 'legal' ? " WHERE key='privacy'" : ' WHERE id=1'))->fetchColumn())->toBe(2);
        $steps = (int) $pdo->query("SELECT count(*) FROM migrations WHERE migration >= '2026_11_07_800000_create_site_content_cms'")->fetchColumn();
        $pdo = null;
        (new Process([PHP_BINARY, 'artisan', 'migrate:rollback', '--step='.$steps, '--force', '--no-interaction'], base_path(), ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $db, 'APP_ENV' => 'testing']))->mustRun();
        $pdo = new PDO('sqlite:'.$db);
        expect((int) $pdo->query('SELECT count(*) FROM media_assets')->fetchColumn())->toBe(1);
        expect((int) $pdo->query('SELECT count(*) FROM media_references')->fetchColumn())->toBe(1);
        expect((int) $pdo->query('SELECT count(*) FROM journal_articles')->fetchColumn())->toBe(1);
        expect((int) $pdo->query("SELECT count(*) FROM sqlite_master WHERE type='table' AND name IN ('site_settings','content_pages','content_revisions','site_assets')")->fetchColumn())->toBe(0);
        expect((int) $pdo->query('SELECT count(*) FROM enquiries')->fetchColumn())->toBe(1);
        expect($pdo->query('SELECT service FROM enquiries')->fetchColumn())->toBe('Wedding Photography');
        expect((int) $pdo->query('SELECT annual_capacity FROM booking_settings WHERE id=1')->fetchColumn())->toBe(24);
        expect((int) $pdo->query("SELECT count(*) FROM sqlite_master WHERE type='table' AND name IN ('portfolio_collections','wedding_stories')")->fetchColumn())->toBe(2);
        expect((int) $pdo->query('SELECT count(*) FROM offerings')->fetchColumn())->toBe(1);
        expect($pdo->query('SELECT offering_snapshot FROM enquiries')->fetchColumn())->toContain('Preserved selection');
        $pdo = null;
    } finally {
        foreach ($workers as $worker) {
            if ($worker->isRunning()) {
                $worker->stop();
            }
        }(new Filesystem)->deleteDirectory($directory);
    }
})->with(['settings', 'page', 'legal']);
