<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\User;
use App\Services\Communications\CommunicationSettings;
use App\Support\StaffPermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffAccounts
{
    public function lock(): void
    {
        // A common first lock makes last-owner checks safe across different target rows.
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::table('staff_security_locks')->where('id', 1)->update(['id' => DB::raw('id')]);
        }
        abort_unless(DB::table('staff_security_locks')->where('id', 1)->lockForUpdate()->first(), 503);
    }

    public function save(array $input, ?int $id = null, bool $requireSetup = false): User
    {
        Gate::authorize('manage-users');

        return DB::transaction(function () use ($input, $id, $requireSetup) {
            $this->lock();
            $actor = User::lockForUpdate()->findOrFail(auth()->id());
            abort_unless(StaffPermissions::allows($actor, 'manage-users'), 403);
            $user = $id ? User::lockForUpdate()->findOrFail($id) : new User;
            abort_if($id && ! $user->was_staff && ! $user->hasStaffRole(), 404);
            $input['email'] = is_string($input['email'] ?? null) ? strtolower(trim($input['email'])) : ($input['email'] ?? null);
            if ($user->exists && is_string($input['email']) && strcasecmp($input['email'], $user->email) === 0) {
                $input['email'] = $user->email;
            }
            $data = Validator::make($input, [
                'name' => 'required|string|max:255',
                'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
                'role' => ['required', Rule::in([...User::ADMIN_ROLES, 'none'])],
                'is_active' => 'required|boolean',
                'version' => 'required|integer|min:0',
                'current_password' => 'required|string',
                'reviewed' => 'required|accepted',
            ])->validate();
            if (User::whereRaw('lower(email) = ?', [strtolower($data['email'])])->when($user->exists, fn ($q) => $q->whereKeyNot($user->id))->exists()) {
                $this->fail('email', 'This email is already in use.');
            }
            if (! Hash::check($data['current_password'], $actor->password)) {
                $this->fail('current_password', 'Confirm your current password.');
            }
            if ((int) $data['version'] !== ($user->exists ? $user->staff_version : 0)) {
                $this->fail('version', 'This account changed. Reload before saving.');
            }
            if (! $user->exists && $data['role'] === 'none') {
                $this->fail('role', 'Choose a staff role for the new account.');
            }
            $role = $data['role'] === 'none' ? null : $data['role'];
            $sensitive = $requireSetup || ($user->exists && ($role !== $user->admin_role || (bool) $data['is_active'] !== $user->is_active || $data['email'] !== $user->email));
            if ($user->id === $actor->id && $sensitive) {
                $this->fail('role', 'Another active Super Admin must review changes to your own email, role, status or password setup.');
            }
            $before = $user->only(['admin_role', 'is_active', 'password_setup_required']);
            if ($user->exists && $data['email'] !== $user->email) {
                $this->checkRouting($user);
                $requireSetup = true;
                $user->email_verified_at = null;
            }
            $this->protectLastOwner($user, $role, (bool) $data['is_active'], $requireSetup || ! $user->exists || $user->password_setup_required);
            if (! $user->exists) {
                $user->password = Str::random(64); // Hashed by native cast; never returned or logged.
                $user->password_setup_required = true;
            }
            $user->forceFill(['name' => $data['name'], 'email' => $data['email'], 'admin_role' => $role, 'is_active' => (bool) $data['is_active'], 'was_staff' => true]);
            if ($requireSetup) {
                $user->password_setup_required = true;
                $user->auth_version = (int) ($user->getOriginal('auth_version') ?? 1) + 1;
                $user->staff_version = (int) ($user->getOriginal('staff_version') ?? 1) + 1;
                $user->remember_token = Str::random(60);
            }
            $changedFields = array_values(array_intersect(array_keys($user->getDirty()), ['name', 'email', 'admin_role', 'is_active', 'password_setup_required']));
            $user->save();
            $user->refresh();
            AuditEvent::record($id ? 'staff.account_updated' : 'staff.account_created', $user, ['before' => $before, 'after' => $user->only(['admin_role', 'is_active', 'password_setup_required']), 'fields' => $changedFields, 'version' => $user->staff_version]);

            return $user;
        }, 3);
    }

    public function grantFromConsole(User $candidate, ?string $role, bool $activate = false): User
    {
        abort_unless(app()->runningInConsole(), 403);

        return DB::transaction(function () use ($candidate, $role, $activate) {
            $this->lock();
            if ($role !== null && ! in_array($role, User::ADMIN_ROLES, true)) {
                $this->fail('role', 'Choose a supported staff role.');
            }
            $user = $candidate->exists ? User::lockForUpdate()->findOrFail($candidate->id) : $candidate;
            if (! $user->exists && $role === null) {
                $this->fail('role', 'A new account needs a staff role.');
            }
            if (! $user->exists && User::where('email', $user->email)->exists()) {
                $this->fail('email', 'Account already exists. Reload before provisioning.');
            }
            $this->protectLastOwner($user, $role, $activate || (bool) ($user->is_active ?? true), (bool) $user->password_setup_required);
            $before = $user->admin_role;
            $user->admin_role = $role;
            if ($activate) {
                $user->is_active = true;
            }
            $user->save();
            AuditEvent::record('staff.role_changed_via_console', $user, ['before' => $before, 'after' => $role]);

            return $user->refresh();
        }, 3);
    }

    public function protectLastOwner(User $user, ?string $role, bool $active, bool $setup): void
    {
        if ($user->exists && $user->admin_role === 'super-admin' && $user->accountReady()
            && ($role !== 'super-admin' || ! $active || $setup)
            && User::where('admin_role', 'super-admin')->where('is_active', true)->where('password_setup_required', false)->whereKeyNot($user->id)->count() === 0) {
            $this->fail('role', 'Keep at least one active, password-ready Super Admin. Provision recovery access first.');
        }
    }

    private function checkRouting(User $user): void
    {
        if (in_array(strtolower($user->email), array_map('strtolower', app(CommunicationSettings::class)->values()['staff_recipients'] ?? []), true)) {
            $this->fail('email', 'Remove this address from protected communication routing before changing the staff email.');
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
