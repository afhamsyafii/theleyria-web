<?php

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

it('rejects one of two simultaneous edits publishing the same portfolio version', function () {
    $directory = sys_get_temp_dir().'/theleyria-portfolio-'.bin2hex(random_bytes(6));
    mkdir($directory, 0700);
    $db = $directory.'/qa.sqlite';
    touch($db);
    $barrier = $directory.'/go';
    $workers = [];
    try {
        (new Process([PHP_BINARY, 'artisan', 'migrate', '--force', '--no-interaction'], base_path(), ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $db, 'APP_ENV' => 'testing']))->mustRun();
        (new Process([PHP_BINARY, base_path('tests/Support/portfolio-worker.php'), $db, 'seed'], base_path()))->mustRun();
        foreach (['1', '2'] as $id) {
            $process = new Process([PHP_BINARY, base_path('tests/Support/portfolio-worker.php'), $db, $id, $barrier], base_path());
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
        expect((int) $pdo->query('SELECT version FROM portfolio_collections WHERE id=1')->fetchColumn())->toBe(2);
        $steps = (int) $pdo->query("SELECT count(*) FROM migrations WHERE migration >= '2026_11_06_300000_create_portfolio_cms'")->fetchColumn();
        $pdo = null;
        (new Process([PHP_BINARY, 'artisan', 'migrate:rollback', '--step='.$steps, '--force', '--no-interaction'], base_path(), ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $db, 'APP_ENV' => 'testing']))->mustRun();
        $pdo = new PDO('sqlite:'.$db);
        expect((int) $pdo->query('SELECT count(*) FROM media_assets')->fetchColumn())->toBe(1);
        expect((int) $pdo->query('SELECT count(*) FROM media_references')->fetchColumn())->toBe(0);
        expect((int) $pdo->query("SELECT count(*) FROM sqlite_master WHERE type='table' AND name='portfolio_collections'")->fetchColumn())->toBe(0);
        $pdo = null;
    } finally {
        foreach ($workers as $worker) {
            if ($worker->isRunning()) {
                $worker->stop();
            }
        }(new Filesystem)->deleteDirectory($directory);
    }
});
