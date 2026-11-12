<?php

namespace App\Console\Commands;

use App\Models\AuditEvent;
use App\Models\User;
use App\Services\StaffAccounts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;

class StaffSetupLink extends Command
{
    protected $signature = 'staff:setup-link {email} {--output= : A new file inside an owner-only private directory}';

    protected $description = 'Write a native one-time staff password setup URL to a private file; never email or print credentials';

    public function handle(): int
    {
        $path = (string) $this->option('output');
        $directory = realpath(dirname($path));
        $origin = rtrim((string) config('app.url'), '/');
        if (! $path || ! $directory || (fileperms($directory) & 0077) !== 0
            || str_starts_with($directory.'/', realpath(public_path()).'/')
            || str_starts_with($directory.'/', storage_path('app/public').'/')
            || (! app()->environment('local', 'testing') && parse_url($origin, PHP_URL_SCHEME) !== 'https')) {
            $this->error('Use a new file in an owner-only private directory outside public storage; production requires HTTPS.');

            return self::FAILURE;
        }
        $path = $directory.DIRECTORY_SEPARATOR.basename($path);
        $mask = umask(0077);
        $handle = @fopen($path, 'x');
        umask($mask);
        if (! $handle) {
            $this->error('Cannot create this private file. Existing files are never overwritten.');

            return self::FAILURE;
        }
        try {
            DB::transaction(function () use ($handle, $origin) {
                app(StaffAccounts::class)->lock();
                $user = User::whereRaw('lower(email) = ?', [strtolower(trim($this->argument('email')))])->lockForUpdate()->firstOrFail();
                if (! $user->hasStaffRole() || ! $user->is_active) {
                    throw new \RuntimeException('Active staff account expected');
                }
                $token = Password::broker()->createToken($user);
                URL::forceRootUrl($origin);
                $body = route('password.reset', ['token' => $token, 'email' => $user->email]).PHP_EOL;
                ftruncate($handle, 0);
                rewind($handle);
                if (fwrite($handle, $body) !== strlen($body)) {
                    throw new \RuntimeException('Incomplete private handoff file');
                }
                AuditEvent::record('staff.setup_link_created', $user, ['expires_minutes' => config('auth.passwords.users.expire')]);
            }, 3);
            fclose($handle);
            $this->info('Private setup file created. Verify the intended person, transfer securely, and remove after use. No email was sent.');

            return self::SUCCESS;
        } catch (\Throwable) {
            fclose($handle);
            @unlink($path);
            $this->error('Setup file was not issued. Check account state and private storage.');

            return self::FAILURE;
        }
    }
}
