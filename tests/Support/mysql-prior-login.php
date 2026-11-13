<?php

// A fresh native HTTP kernel for each populated pre-security fixture identity.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;

if (PHP_SAPI !== 'cli' || getenv('THELEYRIA_MYSQL_AUDIT') !== '1' || ! preg_match('/^theleyria_audit_[a-f0-9]{12}$/D', getenv('THELEYRIA_MYSQL_DATABASE') ?: '') || ! in_array($argv[2] ?? '', ['1', '2', '3', '4', '5'], true)) {
    throw new RuntimeException('Disposable prior-account probe required');
}
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require __DIR__.'/mysql-audit-connection.php';
config(['session.driver' => 'array', 'cache.default' => 'array']);
$id = (int) $argv[2];
$request = Request::create('/login', 'POST', ['email' => 'prior-'.($id - 1).'@example.test', 'password' => 'Synthetic-Pre-Security-Password123!']);
$response = app(Illuminate\Contracts\Http\Kernel::class)->handle($request);
$expected = $id < 4 ? '/admin' : '/dashboard';
if ($response->getStatusCode() !== 302 || ! str_ends_with($response->headers->get('Location', ''), $expected) || (int) auth()->id() !== $id) {
    throw new RuntimeException('Prior native account unavailable');
}
echo json_encode(['native_login' => true]);
