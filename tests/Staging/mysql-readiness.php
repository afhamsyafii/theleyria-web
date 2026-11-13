<?php

// Run ONLY with the disposable loopback MySQL container described in PRODUCTION_READINESS.md.
require __DIR__.'/../../vendor/autoload.php';
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

if (getenv('THELEYRIA_MYSQL_AUDIT') !== '1') {
    throw new RuntimeException('Set THELEYRIA_MYSQL_AUDIT=1 for disposable loopback MySQL');
}
$root = dirname(__DIR__, 2);
$admin = new PDO('mysql:host=127.0.0.1;port=33067;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$results = [];
$cases = [['booking', '2027-06-12'], ['booking', '2027-07-01'], ['portfolio', ''], ['story', ''], ['offering', 'service'], ['offering', 'package'], ['community', 'testimonials'], ['community', 'faqs'], ['journal', ''], ['site-content', 'settings'], ['site-content', 'page'], ['site-content', 'legal'], ['communication', 'claim'], ['communication', 'confirm'], ['communication', 'remind'], ['communication', 'transition'], ['mysql-deadlock', ''], ['staff', 'last-owner'], ['staff', 'same-version'], ['staff', 'actor-revocation'], ['staff', 'status-revocation'], ['staff', 'reset-token']];
foreach ($cases as [$module,$kind]) {
    $database = 'theleyria_audit_'.bin2hex(random_bytes(6));
    $dir = sys_get_temp_dir().'/'.($module === 'staff' ? 'theleyria-staff-race-'.bin2hex(random_bytes(6)) : $database);
    mkdir($dir, 0700);
    $path = $dir.($module === 'staff' ? '/isolated.sqlite' : '/qa.sqlite');
    touch($path);
    $barrier = $dir.'/go';
    $marker = $dir.'/provider';
    $workers = [];
    $env = ['THELEYRIA_MYSQL_AUDIT' => '1', 'THELEYRIA_MYSQL_DATABASE' => $database, 'DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '33067', 'DB_DATABASE' => $database, 'DB_USERNAME' => 'root', 'DB_PASSWORD' => '', 'APP_ENV' => 'testing', 'MAIL_MAILER' => 'array', 'DB_URL' => '', 'APP_CONFIG_CACHE' => $dir.'/config.php'];
    $run = function (array $args) use ($root, $env) {
        $p = new Process([PHP_BINARY, ...$args], $root, $env);
        $p->setTimeout(120);
        $p->mustRun();

        return $p->getOutput();
    };
    $created = false;
    try {
        $admin->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $created = true;
        $run(['artisan', 'migrate', '--force', '--no-interaction']);
        $file = $root.'/tests/Support/'.$module.'-worker.php';
        $seedArgs = $module === 'booking' ? [$path, 'seed', $kind] : ($module === 'communication' ? [$path, 'seed', $barrier, $marker, $kind] : [$path, 'seed', '', $kind]);
        $run([$file, ...$seedArgs]);
        foreach (['1', '2'] as $id) {
            $args = $module === 'communication' ? [$path, $id, $barrier, $marker, $kind] : [$path, $id, $barrier, $kind];
            $p = new Process([PHP_BINARY, $file, ...$args], $root, $env);
            $p->setTimeout(30);
            $p->start();
            $workers[] = $p;
        }
        $deadline = microtime(true) + 15;
        while (! file_exists($barrier.'.ready.1') || ! file_exists($barrier.'.ready.2')) {
            if (microtime(true) > $deadline) {
                throw new RuntimeException('Workers did not reach barrier');
            }usleep(10000);
        }touch($barrier);
        $out = [];
        foreach ($workers as $p) {
            $p->wait();
            if (! $p->isSuccessful()) {
                throw new RuntimeException($p->getErrorOutput().$p->getOutput());
            }$out[] = trim($p->getOutput());
        }sort($out);
        $expected = $module === 'booking' ? ['conflict', 'saved'] : ($module === 'communication' ? match ($kind) {
            'claim' => ['processed', 'skipped'],'confirm' => ['saved', 'saved'],'remind' => ['0', '1'],'transition' => ['saved', 'stale']
        } : ['saved', 'stale']);
        if ($module === 'mysql-deadlock') {
            $expected = ['saved', 'saved'];
        }
        if ($module === 'staff') {
            $expected = $kind === 'last-owner' ? ['protected', 'saved'] : ['saved', 'stale'];
            if (in_array($kind, ['actor-revocation', 'status-revocation'], true)) {
                $expected = in_array('denied', $out, true) ? ['denied', 'saved'] : ['saved', 'saved'];
            }
        }
        if ($out !== $expected) {
            throw new RuntimeException('Unexpected outcomes '.json_encode($out));
        }
        $db = new PDO("mysql:host=127.0.0.1;port=33067;dbname=$database;charset=utf8mb4", 'root', '');
        if ($module === 'staff') {
            if ((int) $db->query("SELECT count(*) FROM users WHERE admin_role='super-admin' AND is_active=1 AND password_setup_required=0")->fetchColumn() < 1) {
                throw new RuntimeException('No ready owner remains');
            }
            if ($kind === 'reset-token' && (int) $db->query('SELECT count(*) FROM password_reset_tokens')->fetchColumn() !== 0) {
                throw new RuntimeException('Reset token not consumed');
            }
            if (in_array($kind, ['actor-revocation', 'status-revocation'], true) && $db->query('SELECT admin_role FROM users WHERE id=3')->fetchColumn() !== (in_array('denied', $out, true) ? 'editor' : 'admin')) {
                throw new RuntimeException('Revoked actor mutation invariant');
            }
        }
        if ($module === 'booking' && (int) $db->query("SELECT count(*) FROM calendar_entries WHERE status='confirmed'")->fetchColumn() !== 1) {
            throw new RuntimeException('Capacity/date invariant');
        }
        if ($module === 'communication' && $kind === 'claim' && file_get_contents($marker) !== "accepted\n") {
            throw new RuntimeException('Duplicate transport call');
        }
        if ($module === 'communication' && $kind === 'confirm' && (int) $db->query('SELECT count(*) FROM jobs')->fetchColumn() !== 1) {
            throw new RuntimeException('Duplicate queued job');
        }
        if ($module === 'mysql-deadlock' && ((int) file_get_contents($barrier.'.attempts.1') + (int) file_get_contents($barrier.'.attempts.2')) < 3) {
            throw new RuntimeException('Deadlock retry not exercised');
        }
        $results[] = ['module' => $module, 'case' => $kind, 'outcomes' => $out, 'status' => 'passed'];
        echo json_encode(end($results))."\n";
    } finally {
        foreach ($workers as $p) {
            if ($p->isRunning()) {
                $p->stop();
            }
        }if ($created) {
            $admin->exec("DROP DATABASE IF EXISTS `$database`");
        }
        (new Filesystem)->deleteDirectory($dir);
    }
}
echo json_encode(['mysql_version' => $admin->query('SELECT VERSION()')->fetchColumn(), 'independent_process_cases' => count($results), 'passed' => true, 'production_version_match' => 'unknown'])."\n";
