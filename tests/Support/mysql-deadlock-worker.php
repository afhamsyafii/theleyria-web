<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require __DIR__.'/mysql-audit-connection.php';
if ($argv[2] === 'seed') {
    User::factory()->count(2)->create();
    exit;
}
$id = (int) $argv[2];
$barrier = $argv[3];
touch($barrier.'.ready.'.$id);
$deadline = microtime(true) + 15;
while (! file_exists($barrier)) {
    if (microtime(true) > $deadline) {
        throw new RuntimeException('Barrier timeout');
    }usleep(10000);
}
$attempts = 0;
DB::transaction(function () use ($id, $barrier, &$attempts) {
    $attempts++;
    DB::table('users')->where('id', $id)->update(['name' => 'Synthetic first lock']);
    if ($attempts === 1) {
        touch($barrier.'.locked.'.$id);
        $deadline = microtime(true) + 15;
        while (! file_exists($barrier.'.locked.1') || ! file_exists($barrier.'.locked.2')) {
            if (microtime(true) > $deadline) {
                throw new RuntimeException('Lock barrier timeout');
            }usleep(10000);
        }
    }DB::table('users')->where('id', 3 - $id)->update(['name' => 'Synthetic second lock']);
}, 3);
file_put_contents($barrier.'.attempts.'.$id, (string) $attempts);
echo 'saved';
