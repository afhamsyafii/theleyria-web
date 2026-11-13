<?php

require __DIR__.'/../../vendor/autoload.php';
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

if (getenv('THELEYRIA_MYSQL_AUDIT') !== '1') {
    throw new RuntimeException('Disposable MySQL audit opt-in required');
}
$root = dirname(__DIR__, 2);
$db = 'theleyria_audit_'.bin2hex(random_bytes(6));
$restore = 'theleyria_audit_'.bin2hex(random_bytes(6));
$dir = sys_get_temp_dir().'/'.$db;
mkdir($dir, 0700);
$path = $dir.'/qa.sqlite';
touch($path);
$key = 'base64:'.base64_encode(random_bytes(32));
$env = ['THELEYRIA_MYSQL_AUDIT' => '1', 'THELEYRIA_MYSQL_DATABASE' => $db, 'DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '33067', 'DB_DATABASE' => $db, 'DB_USERNAME' => 'root', 'DB_PASSWORD' => '', 'APP_ENV' => 'testing', 'APP_KEY' => $key, 'MAIL_MAILER' => 'array'];
$pdo = new PDO('mysql:host=127.0.0.1;port=33067;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$run = function (array $args, ?array $e = null) use ($root, $env) {
    $p = new Process([PHP_BINARY, ...$args], $root, $e ?? $env);
    $p->setTimeout(120)->mustRun();

    return $p->getOutput();
};
$createdSource = false;
$createdRestore = false;
try {
    $pdo->exec("CREATE DATABASE `$db`");
    $createdSource = true;
    $pdo->exec("CREATE DATABASE `$restore`");
    $createdRestore = true;
    foreach (glob($root.'/database/migrations/*.php') as $migration) {
        if (str_contains($migration, '900000')) {
            continue;
        }$run(['artisan', 'migrate', '--path=database/migrations/'.basename($migration), '--force', '--no-interaction']);
    }
    $run([$root.'/tests/Support/site-content-worker.php', $path, 'seed', '', 'settings']);
    $run([$root.'/tests/Staging/mysql-restore-fixture.php', $path, 'prior']);
    $before = new PDO("mysql:host=127.0.0.1;port=33067;dbname=$db", 'root', '');
    $counts = [];
    foreach ($before->query('SHOW TABLES') as $row) {
        $counts[$row[0]] = (int) $before->query('SELECT count(*) FROM `'.$row[0].'`')->fetchColumn();
    }
    $run(['artisan', 'migrate', '--force', '--no-interaction']);
    foreach ($counts as $table => $n) {
        if ($table !== 'migrations' && (int) $before->query("SELECT count(*) FROM `$table`")->fetchColumn() !== $n) {
            throw new RuntimeException('Populated upgrade changed prior rows');
        }
    }
    $original = json_decode($run([$root.'/tests/Staging/mysql-restore-fixture.php', $path, 'seed']), true, 512, JSON_THROW_ON_ERROR);
    $docker = ['docker', '--host=unix:///var/run/docker.sock', 'exec', 'theleyria-readiness-mysql'];
    $dockerEnv = ['DOCKER_HOST' => false, 'DOCKER_CONTEXT' => false, 'DOCKER_TLS' => false, 'DOCKER_TLS_VERIFY' => false, 'DOCKER_CERT_PATH' => false];
    $dump = new Process([...$docker, 'mysqldump', '--single-transaction', '--routines', '--triggers', '--hex-blob', '--set-gtid-purged=OFF', '--no-tablespaces', $db], $root, $dockerEnv);
    $dump->setTimeout(120)->mustRun();
    // Separate synthetic archive key; never the application's encryption key.
    $archiveKey = random_bytes(32);
    file_put_contents($dir.'/archive-key', $archiveKey);
    chmod($dir.'/archive-key', 0600);
    $seal = function (string $plain) use ($archiveKey): string {
        $nonce = random_bytes(12);
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $archiveKey, OPENSSL_RAW_DATA, $nonce, $tag);
        if ($cipher === false) {
            throw new RuntimeException('Archive encryption failed');
        }

        return $nonce.$tag.$cipher;
    };
    $open = function (string $sealed, string $key): string|false {
        return openssl_decrypt(substr($sealed, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($sealed, 0, 12), substr($sealed, 12, 16));
    };
    $sealedDump = $seal($dump->getOutput());
    file_put_contents($dir.'/database.sql.enc', $sealedDump);
    chmod($dir.'/database.sql.enc', 0600);
    if ($open($sealedDump, random_bytes(32)) !== false) {
        throw new RuntimeException('Wrong archive key accepted');
    }
    $tampered = $sealedDump;
    $tampered[28] = chr(ord($tampered[28]) ^ 1);
    if ($open($tampered, $archiveKey) !== false) {
        throw new RuntimeException('Tampered archive accepted');
    }
    file_put_contents($dir.'/fixture-key', $key);
    chmod($dir.'/fixture-key', 0600);
    $filesystem = new Filesystem;
    $filesystem->copyDirectory($dir.'/files', $dir.'/backup-media');
    $manifest = [];
    foreach ($filesystem->allFiles($dir.'/backup-media') as $f) {
        $manifest[$f->getRelativePathname()] = hash_file('sha256', $f->getPathname());
        file_put_contents($f->getPathname(), $seal(file_get_contents($f->getPathname())));
        chmod($f->getPathname(), 0600);
    }
    $filesystem->deleteDirectory($dir.'/files');
    $filesystem->copyDirectory($dir.'/backup-media', $dir.'/files');
    foreach ($filesystem->allFiles($dir.'/files') as $f) {
        $plain = $open(file_get_contents($f->getPathname()), file_get_contents($dir.'/archive-key'));
        if ($plain === false) {
            throw new RuntimeException('Media archive authentication failed');
        }
        file_put_contents($f->getPathname(), $plain);
        chmod($f->getPathname(), 0600);
    }
    foreach ($filesystem->allFiles($dir.'/backup-media') as $f) {
        $rel = $f->getRelativePathname();
        $hash = $manifest[$rel];
        if ($hash !== hash_file('sha256', $dir.'/files/'.$rel)) {
            throw new RuntimeException('Private media restore checksum mismatch');
        }$manifest[$rel] = $hash;
    }
    $import = new Process(['docker', '--host=unix:///var/run/docker.sock', 'exec', '-i', 'theleyria-readiness-mysql', 'mysql', $restore], $root, $dockerEnv);
    $plainDump = $open(file_get_contents($dir.'/database.sql.enc'), file_get_contents($dir.'/archive-key'));
    if ($plainDump === false) {
        throw new RuntimeException('Database archive authentication failed');
    }
    $import->setInput($plainDump);
    $import->setTimeout(120)->mustRun();
    $restoredEnv = [...$env, 'THELEYRIA_MYSQL_DATABASE' => $restore, 'DB_DATABASE' => $restore, 'APP_KEY' => file_get_contents($dir.'/fixture-key')];
    $restored = json_decode($run([$root.'/tests/Staging/mysql-restore-fixture.php', $path, 'verify'], $restoredEnv), true, 512, JSON_THROW_ON_ERROR);
    $wrongEnv = [...$restoredEnv, 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32))];
    $wrongKey = json_decode($run([$root.'/tests/Staging/mysql-restore-fixture.php', $path, 'wrong-key'], $wrongEnv), true, 512, JSON_THROW_ON_ERROR);
    if (($wrongKey['wrong_key_rejected'] ?? false) !== true) {
        throw new RuntimeException('Wrong-key recovery guard failed');
    }
    if ($original !== $restored) {
        throw new RuntimeException('Database restore mismatch');
    }
    // Prove a failed transaction cannot leave a partial business mutation.
    try {
        $before->beginTransaction();
        $before->exec('UPDATE booking_settings SET annual_capacity=999 WHERE id=1');
        $before->exec("INSERT INTO calendar_entries (date,status,enquiry_id) VALUES ('2028-01-01','confirmed',999999)");
        throw new RuntimeException('Expected FK rejection');
    } catch (PDOException) {
        $before->rollBack();
    }if ((int) $before->query('SELECT annual_capacity FROM booking_settings')->fetchColumn() !== 24) {
        throw new RuntimeException('Rollback failed');
    }
    $uniqueColumns = [];
    foreach ($before->query('SHOW INDEX FROM calendar_entries') as $index) {
        if ((int) $index['Non_unique'] === 0) {
            $uniqueColumns[] = $index['Column_name'];
        }
    }
    if (! in_array('date', $uniqueColumns, true) || ! in_array('enquiry_id', $uniqueColumns, true)) {
        throw new RuntimeException('Booking unique indexes missing');
    }
    $fk = (int) $before->query("SELECT count(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='$db'")->fetchColumn();
    $priorCounts = [];
    foreach (array_keys($counts) as $table) {
        if ($table !== 'migrations') {
            $priorCounts[$table] = (int) $before->query("SELECT count(*) FROM `$table`")->fetchColumn();
        }
    }
    $run(['artisan', 'migrate:rollback', '--step=1', '--force', '--no-interaction']);
    foreach ($priorCounts as $table => $count) {
        if ((int) $before->query("SELECT count(*) FROM `$table`")->fetchColumn() !== $count) {
            throw new RuntimeException('Communication down migration changed prior rows');
        }
    }
    echo json_encode(['mysql_version' => $pdo->query('SELECT VERSION()')->fetchColumn(), 'populated_upgrade_preserved' => true, 'database_tables' => count($original['table_counts']), 'foreign_keys' => $fk, 'database_restore' => true, 'encrypted_database_media_archive' => true, 'wrong_archive_key_and_tampering_rejected' => true, 'all_table_sha256_matches' => true, 'prior_cms_revision_restored' => true, 'private_media_files_restored' => count($manifest), 'media_sha256_matches' => true, 'synthetic_key_restore' => true, 'wrong_key_rejected' => true, 'decimal_roundtrip' => true, 'utc_myt_roundtrip' => true, 'snapshot_history' => true, 'transaction_fk_rollback' => true, 'booking_unique_indexes' => true, 'latest_migration_down_preserved_prior_data' => true, 'production_backup_verified' => false])."\n";
} finally {
    if ($createdSource) {
        $pdo->exec("DROP DATABASE IF EXISTS `$db`");
    }
    if ($createdRestore) {
        $pdo->exec("DROP DATABASE IF EXISTS `$restore`");
    }
    (new Filesystem)->deleteDirectory($dir);
}
