<?php

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

it('upgrades populated users and rolls back additive security fields without deleting users or audit ownership', function () {
    $directory = sys_get_temp_dir().'/theleyria-staff-upgrade-'.bin2hex(random_bytes(6));
    mkdir($directory, 0700);
    $database = $directory.'/isolated.sqlite';
    touch($database);
    $env = ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database, 'MAIL_MAILER' => 'array'];
    try {
        (new Process([PHP_BINARY, 'artisan', 'migrate', '--force', '--no-interaction'], base_path(), $env))->mustRun();
        (new Process([PHP_BINARY, 'artisan', 'migrate:rollback', '--step=1', '--force', '--no-interaction'], base_path(), $env))->mustRun();
        $pdo = new PDO('sqlite:'.$database);
        $hash = password_hash('Synthetic-Upgrade-Password123!', PASSWORD_BCRYPT);
        $insert = $pdo->prepare('INSERT INTO users(name,email,password,admin_role,created_at,updated_at) VALUES(?,?,?,?,?,?)');
        foreach (['editor', null, null] as $i => $role) {
            $insert->execute(['Synthetic historical '.$i, 'upgrade-'.$i.'@example.test', $hash, $role, '2026-11-01 00:00:00', '2026-11-01 00:00:00']);
        }
        $pdo->exec("INSERT INTO audit_events(actor_id,action,subject_type,subject_id,changes,created_at) VALUES(1,'staff.role_changed_via_console','User',2,'{}','2026-11-01 00:00:00')");
        (new Process([PHP_BINARY, 'artisan', 'migrate', '--force', '--no-interaction'], base_path(), $env))->mustRun();
        $rows = $pdo->query('SELECT id,password,admin_role,is_active,password_setup_required,was_staff,staff_version,auth_version FROM users ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        expect(array_column($rows, 'was_staff'))->toBe([1, 1, 0])->and(array_column($rows, 'password'))->toBe([$hash, $hash, $hash])
            ->and(array_column($rows, 'is_active'))->toBe([1, 1, 1])->and(array_column($rows, 'password_setup_required'))->toBe([0, 0, 0])
            ->and((int) $pdo->query('SELECT actor_id FROM audit_events')->fetchColumn())->toBe(1);
        (new Process([PHP_BINARY, 'artisan', 'migrate:rollback', '--step=1', '--force', '--no-interaction'], base_path(), $env))->mustRun();
        expect(array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_ASSOC), 'name'))->not->toContain('is_active', 'was_staff', 'auth_version');
        expect((int) $pdo->query('SELECT count(*) FROM users')->fetchColumn())->toBe(3)
            ->and((int) $pdo->query('SELECT actor_id FROM audit_events')->fetchColumn())->toBe(1)
            ->and($pdo->query('SELECT admin_role FROM users WHERE id=1')->fetchColumn())->toBe('editor');
        $pdo = null;
    } finally {
        (new Filesystem)->deleteDirectory($directory);
    }
});
