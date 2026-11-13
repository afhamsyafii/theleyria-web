<?php

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require __DIR__.'/../Support/phase3f-guard.php';
if (! phase3fEnvironment()) {
    throw new RuntimeException('Owned disposable MySQL staging required');
}
$mode = $argv[1] ?? '';
$allowed = ['security-owner', 'security-backup', 'session', 'setup', 'inactive', 'public-isolation'];
$emailFor = fn (string $name): string => $name.(in_array($name, ['security-owner', 'security-backup'], true) ? '-'.config('session.driver') : '').'@example.test';
$result = ['synthetic_only' => true, 'mode' => $mode];
if ($mode === 'seed') {
    foreach ($allowed as $name) {
        $user = User::firstOrNew(['email' => $emailFor($name)]);
        $user->forceFill(['name' => 'Synthetic '.$name, 'password' => getenv('QA_PASSWORD'), 'admin_role' => match ($name) {
            'security-owner', 'security-backup' => 'super-admin', 'public-isolation' => null, default => 'editor'
        }, 'is_active' => $name !== 'inactive', 'password_setup_required' => $name === 'setup'])->save();
    }
} elseif ($mode === 'status') {
    if (! in_array($argv[2] ?? '', $allowed, true)) {
        throw new RuntimeException('Synthetic account expected');
    }
    $u = User::where('email', $emailFor($argv[2]))->sole();
    $result['account'] = $u->only('id', 'admin_role', 'is_active', 'password_setup_required', 'staff_version', 'auth_version');
    $result['database_sessions'] = DB::table('sessions')->where('user_id', $u->id)->count();
    $result['file_sessions'] = count(glob(config('session.files').'/*') ?: []);
} elseif ($mode === 'expire') {
    DB::table('password_reset_tokens')->where('email', 'setup@example.test')->update(['created_at' => now()->subMinutes(61)]);
} elseif ($mode === 'audit') {
    $result['audit'] = AuditEvent::where('action', 'like', 'staff.%')->pluck('changes')->all();
} else {
    throw new RuntimeException('Unknown synthetic fixture mode');
}
echo json_encode($result).PHP_EOL;
