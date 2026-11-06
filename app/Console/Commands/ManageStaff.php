<?php

namespace App\Console\Commands;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class ManageStaff extends Command
{
    protected $signature = 'staff:grant {email} {--role=admin : super-admin, admin, editor, or none} {--create : Create a new account with a securely prompted password}';

    protected $description = 'Grant or revoke staff access from a trusted server console; never accepts passwords in arguments';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        $role = $this->option('role');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! in_array($role, [...User::ADMIN_ROLES, 'none'], true)) {
            $this->error('Use a valid email and role.');

            return self::FAILURE;
        }
        $user = User::where('email', $email)->first();
        if (! $user && ! $this->option('create')) {
            $this->error('Account not found. Use --create to provision a new account.');

            return self::FAILURE;
        }
        if (! $user) {
            $name = $this->ask('Staff display name');
            $password = $this->secret('New password (at least 12 characters, mixed case, number and symbol)');
            $validator = Validator::make(['name' => $name, 'password' => $password], ['name' => 'required|string|max:255', 'password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()]]);
            if ($validator->fails()) {
                $this->error('Invalid display name or password.');

                return self::FAILURE;
            }
            $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        }
        DB::transaction(function () use ($user, $role) {
            $before = $user->admin_role;
            $user->admin_role = $role === 'none' ? null : $role;
            $user->save();
            AuditEvent::record('staff.role_changed_via_console', $user, ['before' => $before, 'after' => $user->admin_role]);
        });
        $this->info('Staff access updated. No credentials or email have been sent.');

        return self::SUCCESS;
    }
}
