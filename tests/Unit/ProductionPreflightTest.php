<?php

use App\Support\ProductionPreflight;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $this->root = sys_get_temp_dir().'/theleyria-preflight-'.bin2hex(random_bytes(8));
    foreach (['public/build/assets', 'app', 'vendor', 'storage/framework', 'bootstrap/cache', 'private'] as $dir) {
        mkdir($this->root.'/'.$dir, 0700, true);
    }
    file_put_contents($this->root.'/public/build/assets/app.js', '/* fixture */');
    file_put_contents($this->root.'/public/build/assets/app.css', '/* fixture */');
    file_put_contents($this->root.'/public/build/manifest.json', json_encode([
        'resources/js/app.js' => ['file' => 'assets/app.js'],
        'resources/css/app.css' => ['file' => 'assets/app.css'],
    ]));
    $this->config = [
        'app' => ['env' => 'production', 'debug' => false, 'url' => 'https://example.test', 'key' => 'base64:'.base64_encode(str_repeat('a', 32)), 'cipher' => 'AES-256-CBC'],
        'filesystems' => ['disks' => ['media' => ['root' => $this->root.'/private']]],
        'session' => ['driver' => 'database', 'secure' => true, 'http_only' => true, 'same_site' => 'lax'],
        'cache' => ['default' => 'database'],
        'queue' => ['connections' => ['database' => ['driver' => 'database', 'retry_after' => 90]]],
        'communications' => ['queue_connection' => 'database', 'timeout' => 30, 'live_delivery' => false, 'allow_test_transport' => false],
        'mail' => ['default' => 'array', 'mailers' => ['array' => ['transport' => 'array']]],
        'database' => ['default' => 'sqlite', 'connections' => ['sqlite' => ['driver' => 'sqlite', 'database' => $this->root.'/must-not-create.sqlite']]],
    ];
    $this->inspect = fn (array $config) => (new ProductionPreflight($this->root, $config))->collect(true, $this->root.'/public');
    $this->status = fn ($report, $id) => collect($report['checks'])->firstWhere('id', $id)['status'];
});

afterEach(function () {
    (new Filesystem)->deleteDirectory($this->root);
});

it('does not write files or open SQLite and never promotes configuration into launch approval', function () {
    $before = (new Filesystem)->allFiles($this->root);
    $report = ($this->inspect)($this->config);
    expect($report['database']['state'])->toBe('unsupported_or_missing_driver')
        ->and(file_exists($this->root.'/must-not-create.sqlite'))->toBeFalse()
        ->and($report['summary']['decision'])->toBe('NO_GO')
        ->and($report['summary']['launch_authorized'])->toBeFalse()
        ->and(($this->status)($report, 'worker_supervision_restart'))->toBe('unknown')
        ->and(($this->status)($report, 'compiled_assets'))->toBe('pass')
        ->and(count((new Filesystem)->allFiles($this->root)))->toBe(count($before));
});

it('rejects public media aliases including a linked ancestor and a broken alias', function ($kind) {
    $target = match ($kind) {
        'media' => $this->root.'/private', 'ancestor' => $this->root, default => $this->root.'/missing'
    };
    symlink($target, $this->root.'/public/alias');
    $report = ($this->inspect)($this->config);
    expect(($this->status)($report, 'public_media_alias'))->toBe('fail');
})->with(['media', 'ancestor', 'broken']);

it('rejects assets escaping the build directory and missing compiled files', function ($file) {
    file_put_contents($this->root.'/public/build/manifest.json', json_encode([
        'resources/js/app.js' => ['file' => $file], 'resources/css/app.css' => ['file' => 'assets/app.css'],
    ]));
    expect(($this->status)(($this->inspect)($this->config), 'compiled_assets'))->toBe('fail');
})->with(['assets/../../../private/master.jpg', 'assets/missing.js']);

it('redacts custom configuration and rejected connection values without returning exceptions', function () {
    $secret = 'SENTINEL_SECRET_NEVER_REPORT';
    $this->config['app']['key'] = $secret;
    $this->config['app']['env'] = $secret;
    $this->config['app']['url'] = 'https://'.$secret.'@example.test';
    $this->config['session']['driver'] = $secret;
    $this->config['database'] = ['default' => 'mysql', 'connections' => ['mysql' => ['driver' => 'mysql', 'host' => 'invalid;'.$secret, 'database' => $secret, 'username' => $secret, 'password' => $secret]]];
    $report = ($this->inspect)($this->config);
    expect(json_encode($report))->not->toContain($secret)
        ->and(($this->status)($report, 'application_key'))->toBe('fail')
        ->and(($this->status)($report, 'canonical_https_configuration'))->toBe('fail');
});

it('does not mistake the communications fuse for native password email suppression', function () {
    $this->config['mail'] = ['default' => 'log', 'mailers' => ['log' => ['transport' => 'log']]];
    $report = ($this->inspect)($this->config);
    expect(($this->status)($report, 'live_delivery_disabled'))->toBe('pass')
        ->and(($this->status)($report, 'native_mail_disarmed'))->toBe('fail');
});

it('refuses a project document root and public media storage', function () {
    $this->config['filesystems']['disks']['media']['root'] = $this->root.'/public';
    $report = (new ProductionPreflight($this->root, $this->config))->collect(false, $this->root);
    expect(($this->status)($report, 'application_source_outside_web_root'))->toBe('fail')
        ->and(($this->status)($report, 'media_outside_web_root'))->toBe('fail');
});

it('rejects a public alias to private application configuration', function () {
    file_put_contents($this->root.'/.env', 'SENTINEL_SECRET_NEVER_REPORT');
    symlink($this->root.'/.env', $this->root.'/public/exposed');
    $report = ($this->inspect)($this->config);
    expect(($this->status)($report, 'public_application_alias'))->toBe('fail')
        ->and(json_encode($report))->not->toContain('SENTINEL_SECRET_NEVER_REPORT');
});

it('requires a private file session path when that driver is selected', function () {
    $this->config['session']['driver'] = 'file';
    $this->config['session']['files'] = $this->root.'/public';
    expect(($this->status)(($this->inspect)($this->config), 'file_session_path'))->toBe('fail');
    $this->config['session']['files'] = $this->root.'/private';
    expect(($this->status)(($this->inspect)($this->config), 'file_session_path'))->toBe('pass');
});

it('collects through the standalone executable with external configuration and no environment file', function () {
    $source = dirname(__DIR__, 2);
    // Minimal disposable boot skeleton, deliberately no .env, providers or runtime caches.
    rmdir($this->root.'/vendor');
    symlink($source.'/vendor', $this->root.'/vendor');
    (new Filesystem)->copyDirectory($source.'/config', $this->root.'/config');
    copy($source.'/bootstrap/app.php', $this->root.'/bootstrap/app.php');
    mkdir($this->root.'/tools');
    copy($source.'/tools/production-preflight.php', $this->root.'/tools/production-preflight.php');
    $process = new Process([PHP_BINARY, 'tools/production-preflight.php'], $this->root, [
        'APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'APP_KEY' => $this->config['app']['key'],
        'APP_URL' => 'https://example.test', 'APP_CONFIG_CACHE' => $this->root.'/missing-cache.php',
        'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $this->root.'/must-not-create.sqlite',
        'MAIL_MAILER' => 'array', 'MEDIA_STORAGE_ROOT' => $this->root.'/private',
    ]);
    $process->run();
    $report = json_decode($process->getOutput(), true, 64, JSON_THROW_ON_ERROR);
    expect($report)->not->toHaveKey('error')
        ->and($report['read_only'])->toBeTrue()
        ->and($process->getErrorOutput())->toBe('')
        ->and(file_exists($this->root.'/.env'))->toBeFalse()
        ->and(file_exists($this->root.'/must-not-create.sqlite'))->toBeFalse()
        ->and(glob($this->root.'/bootstrap/cache/*'))->toBe([]);
});
