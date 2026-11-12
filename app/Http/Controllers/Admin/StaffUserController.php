<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\User;
use App\Services\StaffAccounts;
use App\Support\StaffPermissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffUserController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:100', 'role' => ['nullable', Rule::in([...User::ADMIN_ROLES, 'none'])], 'status' => ['nullable', Rule::in(['active', 'inactive', 'setup'])], 'page' => 'nullable|integer|min:1|max:100000']);
        $query = User::where(fn ($q) => $q->where('was_staff', true)->orWhereNotNull('admin_role'));
        if (! empty($data['q'])) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$data['q'].'%')->orWhere('email', 'like', '%'.$data['q'].'%'));
        }
        if (! empty($data['role'])) {
            $data['role'] === 'none' ? $query->whereNull('admin_role') : $query->where('admin_role', $data['role']);
        }
        if (($data['status'] ?? '') === 'active') {
            $query->where('is_active', true)->where('password_setup_required', false);
        } elseif (($data['status'] ?? '') === 'inactive') {
            $query->where('is_active', false);
        } elseif (($data['status'] ?? '') === 'setup') {
            $query->where('password_setup_required', true);
        }

        return view('admin.users.index', ['users' => $query->orderBy('name')->orderBy('id')->paginate(20)->withQueryString()]);
    }

    public function create()
    {
        return view('admin.users.form', ['staffUser' => new User]);
    }

    public function store(Request $request, StaffAccounts $accounts)
    {
        $user = $accounts->save($request->all());

        return to_route('admin.users.show', $user)->with('status', 'Staff account created. Password setup is required; no email was sent.');
    }

    public function show(User $user)
    {
        $this->staffOnly($user);

        return view('admin.users.show', ['staffUser' => $user, 'history' => AuditEvent::where('subject_type', 'User')->where('subject_id', $user->id)->latest('id')->limit(50)->get()]);
    }

    public function edit(User $user)
    {
        $this->staffOnly($user);

        return view('admin.users.form', ['staffUser' => $user]);
    }

    public function update(Request $request, User $user, StaffAccounts $accounts)
    {
        $this->staffOnly($user);
        $accounts->save($request->all(), $user->id);

        return to_route('admin.users.show', $user)->with('status', 'Staff account updated. Security-sensitive changes revoke previous sessions.');
    }

    public function requireSetup(Request $request, User $user, StaffAccounts $accounts)
    {
        $this->staffOnly($user);
        $accounts->save([...$request->only('version', 'current_password', 'reviewed'), 'name' => $user->name, 'email' => $user->email, 'role' => $user->admin_role ?? 'none', 'is_active' => $user->is_active], $user->id, true);

        return back()->with('status', 'Previous sessions revoked. Arrange a private owner-controlled password setup handoff; no email was sent.');
    }

    public function permissions()
    {
        return view('admin.users.permissions', ['abilities' => StaffPermissions::ABILITIES]);
    }

    private function staffOnly(User $user): void
    {
        abort_unless($user->was_staff || $user->hasStaffRole(), 404);
    }
}
