<?php

// Destructive only inside fresh random loopback audit schemas; never customer data.
require __DIR__.'/../../vendor/autoload.php';

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

if (PHP_SAPI !== 'cli' || getenv('THELEYRIA_MYSQL_AUDIT') !== '1') {
    throw new RuntimeException('Disposable local MySQL opt-in required');
}
$root = dirname(__DIR__, 2);
$schemas = ['theleyria_audit_'.bin2hex(random_bytes(6)), 'theleyria_audit_'.bin2hex(random_bytes(6))];
$directory = sys_get_temp_dir().'/'.$schemas[0];
mkdir($directory, 0700);
$admin = new PDO('mysql:host=127.0.0.1;port=33067;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$created = [];
$checks = [];
$check = function (bool $ok, string $name) use (&$checks) {
    $checks[$name] = $ok;
    if (! $ok) {
        throw new RuntimeException('Staff MySQL verification failed: '.$name);
    }
};
$env = ['APP_ENV' => 'testing', 'THELEYRIA_MYSQL_AUDIT' => '1', 'THELEYRIA_MYSQL_DATABASE' => $schemas[0], 'DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '33067', 'DB_DATABASE' => $schemas[0], 'DB_USERNAME' => 'root', 'DB_PASSWORD' => '', 'DB_URL' => '', 'MAIL_MAILER' => 'array', 'COMMUNICATION_LIVE_DELIVERY' => 'false', 'APP_CONFIG_CACHE' => $directory.'/config.php'];
$run = function (array $args) use ($root, $env) {
    $p = new Process([PHP_BINARY, ...$args], $root, $env);
    $p->setTimeout(120)->mustRun();

    return $p->getOutput();
};
$dockerEnv = ['DOCKER_HOST' => false, 'DOCKER_CONTEXT' => false, 'DOCKER_TLS' => false, 'DOCKER_TLS_VERIFY' => false, 'DOCKER_CERT_PATH' => false];
try {
    foreach ($schemas as $schema) {
        $admin->exec("CREATE DATABASE `$schema` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $created[] = $schema;
    }
    foreach (glob($root.'/database/migrations/*.php') as $migration) {
        if (! str_contains($migration, '2026_11_12_100000')) {
            $run(['artisan', 'migrate', '--path=database/migrations/'.basename($migration), '--force', '--no-interaction']);
        }
    }
    $db = new PDO("mysql:host=127.0.0.1;port=33067;dbname={$schemas[0]};charset=utf8mb4", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $password = 'Synthetic-Pre-Security-Password123!';
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $insert = $db->prepare('INSERT INTO users(name,email,password,admin_role,email_verified_at,remember_token,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?)');
    foreach (['super-admin', 'admin', 'editor', null, null] as $i => $role) {
        $insert->execute(['Synthetic prior '.$i, 'prior-'.$i.'@example.test', $hash, $role, '2026-11-01 00:00:00', bin2hex(random_bytes(30)), '2026-11-01 00:00:00', '2026-11-01 00:00:00']);
    }
    $db->exec("INSERT INTO audit_events(actor_id,action,subject_type,subject_id,changes,created_at) VALUES(3,'staff.role_changed_via_console','User',4,'{}','2026-11-01 00:00:00')");
    $page = $db->query("SELECT id FROM content_pages WHERE `key`='about'")->fetchColumn();
    $db->prepare('INSERT INTO content_revisions(content_page_id,number,schema_version,data,created_by,approved_by,approved_at,created_at,updated_at) VALUES(?,1,1,?,3,1,?,?,?)')->execute([$page, json_encode(['section_3_p_2' => 'Synthetic retained prior author']), '2026-11-01 00:00:00', '2026-11-01 00:00:00', '2026-11-01 00:00:00']);
    $priorUsers = $db->query('SELECT * FROM users ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $priorHistory = $db->query('SELECT * FROM content_revisions')->fetchAll(PDO::FETCH_ASSOC);
    $run(['artisan', 'migrate', '--force', '--no-interaction']);
    $users = $db->query('SELECT * FROM users ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($priorUsers as $i => $prior) {
        $check(array_intersect_key($users[$i], $prior) === $prior, 'original_user_columns_'.$i);
        $check(password_verify($password, $users[$i]['password']), 'password_available_'.$i);
        $check((int) $users[$i]['is_active'] === 1 && (int) $users[$i]['password_setup_required'] === 0, 'existing_account_ready_'.$i);
        $check((int) $users[$i]['was_staff'] === ($i < 4 ? 1 : 0), 'staff_history_backfill_'.$i);
    }
    $check($priorHistory === $db->query('SELECT * FROM content_revisions')->fetchAll(PDO::FETCH_ASSOC), 'author_reviewer_revision_preserved');
    $check((int) $db->query('SELECT actor_id FROM audit_events')->fetchColumn() === 3, 'audit_actor_preserved');
    $check((int) $db->query('SELECT count(*) FROM staff_security_locks WHERE id=1')->fetchColumn() === 1, 'security_lock_exists');
    $indexes = $db->query('SHOW INDEX FROM users')->fetchAll(PDO::FETCH_ASSOC);
    $check(count(array_filter($indexes, fn ($r) => in_array($r['Column_name'], ['is_active', 'was_staff'], true))) === 2, 'security_indexes_present');
    foreach (range(1, 5) as $id) {
        $native = json_decode($run([$root.'/tests/Support/mysql-prior-login.php', $directory.'/qa.sqlite', (string) $id]), true, 512, JSON_THROW_ON_ERROR);
        $check(($native['native_login'] ?? false) === true, 'prior_account_native_login_'.$id);
    }
    $db->exec('UPDATE users SET is_active=0, auth_version=7, staff_version=4 WHERE id=3');
    $state = $db->query('SELECT * FROM users ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $dump = new Process(['docker', '--host=unix:///var/run/docker.sock', 'exec', 'theleyria-readiness-mysql', 'mysqldump', '--single-transaction', '--hex-blob', '--set-gtid-purged=OFF', '--no-tablespaces', $schemas[0]], $root, $dockerEnv);
    $dump->setTimeout(120)->mustRun();
    $import = new Process(['docker', '--host=unix:///var/run/docker.sock', 'exec', '-i', 'theleyria-readiness-mysql', 'mysql', $schemas[1]], $root, $dockerEnv);
    $import->setInput($dump->getOutput())->setTimeout(120)->mustRun();
    $restore = new PDO("mysql:host=127.0.0.1;port=33067;dbname={$schemas[1]}", 'root', '');
    $check($state === $restore->query('SELECT * FROM users ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'restored_inactive_epoch_password_role_state');
    $run(['artisan', 'migrate:rollback', '--step=1', '--force', '--no-interaction']);
    $check($priorUsers === $db->query('SELECT * FROM users ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'down_preserves_all_prior_user_columns');
    $check($priorHistory === $db->query('SELECT * FROM content_revisions')->fetchAll(PDO::FETCH_ASSOC), 'down_preserves_author_history');
    $check((int) $db->query("SELECT count(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='is_active'")->fetchColumn() === 0, 'down_removes_security_fields');
    $run(['artisan', 'migrate', '--force', '--no-interaction']);
    $check((int) $db->query('SELECT is_active FROM users WHERE id=3')->fetchColumn() === 1, 'downgrade_reupgrade_loses_disabled_status_RELEASE_BLOCK');
    $check((int) $restore->query('SELECT is_active FROM users WHERE id=3')->fetchColumn() === 0 && (int) $restore->query('SELECT auth_version FROM users WHERE id=3')->fetchColumn() === 7, 'complete_backup_retains_revocation_recovery_state');
    echo json_encode(['mysql_version' => $admin->query('SELECT VERSION()')->fetchColumn(), 'checks' => $checks, 'passed' => true, 'safe_downgrade' => false, 'production_verified' => false], JSON_PRETTY_PRINT).PHP_EOL;
} finally {
    foreach ($created as $schema) {
        $admin->exec("DROP DATABASE `$schema`");
    }
    (new Filesystem)->deleteDirectory($directory);
}
