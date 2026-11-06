<?php

use Symfony\Component\Process\Process;

it('allows only one competing confirmation on an isolated SQLite database', function (string $secondDate) {
    $directory = sys_get_temp_dir().'/theleyria-race-'.bin2hex(random_bytes(6));
    mkdir($directory, 0700);
    $database = $directory.'/race.sqlite';
    touch($database);
    $barrier = $directory.'/go';
    $processes = [];
    try {
        $migration = new Process([PHP_BINARY, 'artisan', 'migrate', '--force', '--no-interaction'], base_path(), ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database, 'APP_ENV' => 'testing']);
        $migration->mustRun();
        $seed = new Process([PHP_BINARY, base_path('tests/Support/booking-worker.php'), $database, 'seed', $secondDate], base_path());
        $seed->mustRun();
        foreach ([1, 2] as $id) {
            $process = new Process([PHP_BINARY, base_path('tests/Support/booking-worker.php'), $database, (string) $id, $barrier], base_path());
            $process->start();
            $processes[] = $process;
        }
        $deadline = microtime(true) + 10;
        while (! file_exists($barrier.'.ready.1') || ! file_exists($barrier.'.ready.2')) {
            if (microtime(true) > $deadline) {
                throw new RuntimeException('Workers failed to reach barrier');
            }
            usleep(10000);
        }
        touch($barrier);
        $outcomes = [];
        foreach ($processes as $process) {
            $process->wait();
            expect($process->isSuccessful())->toBeTrue($process->getErrorOutput());
            $outcomes[] = $process->getOutput();
        }
        sort($outcomes);
        expect($outcomes)->toBe(['conflict', 'saved']);
        $pdo = new PDO('sqlite:'.$database);
        expect((int) $pdo->query("SELECT count(*) FROM calendar_entries WHERE status = 'confirmed'")->fetchColumn())->toBe(1);
        expect((int) $pdo->query("SELECT count(*) FROM enquiries WHERE status = 'confirmed'")->fetchColumn())->toBe(1);
        $pdo = null;
    } finally {
        foreach ($processes as $process) {
            if ($process->isRunning()) {
                $process->stop();
            }
        }
        foreach (glob($directory.'/*') as $file) {
            unlink($file);
        }
        rmdir($directory);
    }
})->with(['same date' => '2027-06-12', 'different dates, last annual slot' => '2027-07-01']);
