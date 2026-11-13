<?php

// Disposable local QA only; never seed the application/customer database.
use App\Models\ContentPage;
use App\Models\MediaAsset;
use App\Models\User;
use App\Services\MediaLibrary;
use App\Services\PagePublishing;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require_once __DIR__.'/../Support/phase3f-guard.php';
$database = config('database.connections.sqlite.database');
$root = phase3fEnvironment() ? getenv('PHASE3F_ROOT') : dirname($database);
if (! phase3fEnvironment() && (getenv('THELEYRIA_QA') !== '1' || ! app()->environment('local', 'testing') || config('database.default') !== 'sqlite' || basename($root) !== 'admin-crew' || basename($database) !== 'admin-crew.sqlite' || config('filesystems.disks.media.root') !== $root.'/media' || config('mail.default') !== 'array' || config('communications.live_delivery'))) {
    throw new RuntimeException('Isolated admin/crew environment required');
}
$mode = $argv[1] ?? '';
$result = ['mode' => $mode, 'synthetic_only' => true];
if ($mode === 'reset') {
    Artisan::call('migrate:fresh', ['--force' => true]);
    (new Filesystem)->deleteDirectory($root.'/media');
    (new Filesystem)->deleteDirectory($root.'/browser/handoff');
} elseif ($mode === 'seed') {
    if (User::exists() || MediaAsset::exists() || strlen(getenv('QA_PASSWORD') ?: '') < 20) {
        throw new RuntimeException('Empty isolated QA database and generated credentials required');
    }
    foreach (['owner' => 'super-admin', 'manager' => 'admin', 'editor' => 'editor', 'public' => null] as $name => $role) {
        $u = User::factory()->create(['name' => 'Synthetic '.ucfirst($name), 'email' => $name.'@example.test', 'password' => getenv('QA_PASSWORD')]);
        if ($role) {
            $u->forceFill(['admin_role' => $role])->save();
        }
    }
    auth()->setUser(User::where('email', 'owner@example.test')->sole());
    foreach ([0, 1] as $i) {
        $im = imagecreatetruecolor(1600, 900);
        for ($x = 0; $x < 1600; $x += 10) {
            imagefilledrectangle($im, $x, 0, $x + 9, 900, imagecolorallocate($im, ($x + $i * 45) % 190, 100, ($x + $i * 20) % 120));
        }
        $path = $root.'/synthetic-'.$i.'.jpg';
        imagejpeg($im, $path, 90);
        imagedestroy($im);
        try {
            $image = app(MediaLibrary::class)->upload([new UploadedFile($path, 'synthetic-crew-'.$i.'.jpg', 'image/jpeg', null, true)])[0];
        } finally {
            @unlink($path);
        }
        $image->update(['client_approved' => true, 'alt_text' => 'Synthetic crew graphic '.$i, 'title' => 'Synthetic crew '.$i]);
    }
} else {
    auth()->setUser(User::where('email', 'owner@example.test')->sole());
    if ($mode === 'context') {
        $result['about_id'] = ContentPage::where('key', 'about')->sole()->id;
        $result['owners'] = User::whereIn('email', ['owner@example.test', 'manager@example.test', 'editor@example.test'])->pluck('id', 'email')->all();
        $result['media'] = MediaAsset::orderBy('id')->pluck('id')->all();
    } elseif ($mode === 'blank') {
        $p = ContentPage::where('key', 'about')->sole();
        app(PagePublishing::class)->reset($p->id, $p->version);
    } elseif ($mode === 'publish') {
        $p = ContentPage::where('key', 'about')->sole();
        $r = app(PagePublishing::class)->save($p->id, ['crew_image_id' => 1], $p->version);
        app(PagePublishing::class)->publish($p->id, $r->id, $p->fresh()->version, true);
    } elseif ($mode === 'revoke') {
        MediaAsset::whereKey(1)->update(['client_approved' => false]);
    } elseif ($mode === 'approve') {
        MediaAsset::whereKey(1)->update(['client_approved' => true]);
    } elseif ($mode === 'status') {
        $u = User::where('email', $argv[2])->sole();
        $result['account'] = ['id' => $u->id, 'role' => $u->admin_role, 'is_active' => $u->is_active, 'setup' => $u->password_setup_required, 'version' => $u->staff_version];
    } else {
        throw new RuntimeException('Unknown fixture operation');
    }
}
echo json_encode($result).PHP_EOL;
