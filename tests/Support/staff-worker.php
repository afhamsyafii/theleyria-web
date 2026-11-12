<?php

use App\Models\User;
use App\Services\StaffAccounts;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

$database = $argv[1] ?? '';
if (PHP_SAPI !== 'cli' || ! preg_match('/^theleyria-staff-race-[a-f0-9]{12}$/', basename(dirname($database))) || basename($database) !== 'isolated.sqlite') {
    throw new RuntimeException('Disposable staff race fixture only');
}
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $database, 'database.connections.sqlite.busy_timeout' => 10000, 'mail.default' => 'array', 'communications.live_delivery' => false, 'cache.default' => 'array', 'session.driver' => 'array']);
DB::purge('sqlite');
require __DIR__.'/mysql-audit-connection.php';
$kind = $argv[4] ?? '';
if (($argv[2] ?? '') === 'seed') {
    foreach (['super-admin', 'super-admin', 'editor'] as $role) {
        $u = User::factory()->create(['password' => 'Synthetic-Race-Password123!']);
        $u->forceFill(['admin_role' => $role])->save();
    }
    if ($kind === 'reset-token') {
        $u->forceFill(['password_setup_required' => true])->save();
        file_put_contents(dirname($database).'/reset-token', Password::broker()->createToken($u));
        chmod(dirname($database).'/reset-token', 0600);
    }
    echo 'seeded';
    exit;
}
$worker = (int) $argv[2];
$barrier = $argv[3];
$actor = User::findOrFail($worker === 1 ? 1 : ($kind === 'same-version' ? 1 : 2));
auth()->setUser($actor);
$target = User::findOrFail($kind === 'last-owner' ? $worker : ($worker === 1 && in_array($kind, ['actor-revocation', 'status-revocation'], true) ? 2 : 3));
$input = ['name' => 'Synthetic race '.$worker, 'email' => $target->email, 'role' => $target->admin_role, 'is_active' => $target->is_active, 'version' => $target->staff_version, 'current_password' => 'Synthetic-Race-Password123!', 'reviewed' => true];
file_put_contents($barrier.'.ready.'.$worker, 'ready');
$deadline = microtime(true) + 10;
while (! file_exists($barrier)) {
    if (microtime(true) > $deadline) {
        exit(2);
    }
    usleep(10000);
}
try {
    if ($kind === 'last-owner') {
        app(StaffAccounts::class)->grantFromConsole($target, 'editor');
    } elseif ($kind === 'reset-token') {
        auth()->logout();
        $payload = ['email' => $target->email, 'token' => file_get_contents(dirname($database).'/reset-token'), 'password' => 'Synthetic-New-Password'.$worker.'!', 'password_confirmation' => 'Synthetic-New-Password'.$worker.'!'];
        $request = Request::create('/reset-password', 'POST', $payload);
        $response = app(Illuminate\Contracts\Http\Kernel::class)->handle($request);
        echo str_ends_with($response->headers->get('Location', ''), '/login') ? 'saved' : 'stale';
        exit;
    } else {
        if ($kind === 'status-revocation' && $worker === 1) {
            $input['is_active'] = false;
        } else {
            $input['role'] = $kind === 'actor-revocation' && $worker === 1 ? 'editor' : 'admin';
        }
        app(StaffAccounts::class)->save($input, $target->id);
    }
    echo 'saved';
} catch (ValidationException) {
    echo $kind === 'last-owner' ? 'protected' : 'stale';
} catch (AuthorizationException) {
    echo 'denied';
} catch (HttpException $e) {
    if ($e->getStatusCode() === 403) {
        echo 'denied';
    } else {
        exit(1);
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Unexpected synthetic staff race failure: '.get_class($e));
    exit(1);
}
