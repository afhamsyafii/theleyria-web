<?php

use App\Support\ProductionPreflight;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;

// Keep outside public/. Execute locally over SSH or an owner-controlled private FastCGI channel.
if (PHP_SAPI !== 'cli' && getenv('THELEYRIA_PRIVATE_PREFLIGHT') !== '1') {
    http_response_code(404);
    exit;
}
// Suppress secret-bearing PHP/config warnings as well as exception diagnostics.
set_error_handler(static function (int $severity) {
    if (! (error_reporting() & $severity)) {
        return false; // Preserve intentional suppression, including Dotenv's absent-file probe.
    }
    throw new RuntimeException('Preflight inspection failed');
});
try {
    $root = dirname(__DIR__);
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    // Intentionally do NOT boot a framework kernel/providers/package discovery.
    (new LoadEnvironmentVariables)->bootstrap($app);
    (new LoadConfiguration)->bootstrap($app);
    $options = PHP_SAPI === 'cli' ? getopt('', ['database', 'document-root:', 'web-runtime-report:']) : [];
    $web = null;
    if (isset($options['web-runtime-report'])) {
        $file = $options['web-runtime-report'];
        if (! is_string($file) || ! is_file($file) || filesize($file) > 1024 * 1024) {
            throw new RuntimeException('Invalid capture');
        }
        $web = json_decode(file_get_contents($file), true, 64, JSON_THROW_ON_ERROR);
        if (! is_array($web)) {
            throw new RuntimeException('Invalid capture');
        }
    }
    $report = (new ProductionPreflight($root, $app['config']->all()))->collect(isset($options['database']), $options['document-root'] ?? null, $web);
    if (PHP_SAPI !== 'cli') {
        header('Content-Type: application/json');
        header('Cache-Control: no-store, private');
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
    }
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
    exit(! empty($report['summary']['counts']['fail']) ? 1 : 2);
} catch (Throwable) {
    // Never forward bootstrap/config/provider diagnostics or environment values.
    echo json_encode(['report_version' => 1, 'read_only' => true, 'error' => 'preflight_unavailable', 'summary' => ['decision' => 'NO_GO', 'launch_authorized' => false]]).PHP_EOL;
    exit(1);
}
