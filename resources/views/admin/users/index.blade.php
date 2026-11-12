<x-admin.layout title="Staff users">
<p class="mt-6">Staff and retained former staff identities only. Ordinary public registrations are not administrative accounts. Deactivation retains ownership and audit history.</p>
<div class="admin-actions mt-6"><a class="admin-button" href="{{ route('admin.users.create') }}">Create staff user</a><a href="{{ route('admin.users.permissions') }}">Roles and permissions</a></div>
<form method="get" class="admin-filters mt-8">
<label>Search name or email<input type="search" name="q" maxlength="100" value="{{ request('q') }}"></label>
<label>Role<select name="role"><option value="">All staff roles</option>@foreach([...App\Models\User::ADMIN_ROLES,'none'] as $role)<option value="{{ $role }}" @selected(request('role')===$role)>{{ $role==='none'?'No staff access':str($role)->headline() }}</option>@endforeach</select></label>
<label>Status<select name="status"><option value="">All statuses</option>@foreach(['active'=>'Active / password ready','inactive'=>'Inactive','setup'=>'Password setup required'] as $value=>$label)<option value="{{ $value }}" @selected(request('status')===$value)>{{ $label }}</option>@endforeach</select></label>
<button class="admin-button">Filter users</button><a href="{{ route('admin.users.index') }}">Clear filters</a>
</form>
<div class="admin-table-wrap mt-8" role="region" aria-label="Scrollable staff table" tabindex="0"><table class="admin-table"><caption class="sr-only">Staff identities and current access status</caption><thead><tr><th scope="col">Name / email</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Created / last login (MYT)</th><th scope="col">Actions</th></tr></thead><tbody>
@forelse($users as $staffUser)<tr><td>{{ $staffUser->name }}<br>{{ $staffUser->email }}</td><td>{{ $staffUser->admin_role??'No staff access' }}</td><td>{{ $staffUser->is_active?'Active':'Inactive' }}@if($staffUser->password_setup_required)<br>Password setup required @endif</td><td>{{ $staffUser->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y') }}<br>{{ $staffUser->last_login_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i')??'No login recorded' }}</td><td><a href="{{ route('admin.users.show',$staffUser) }}" aria-label="View {{ $staffUser->name }}">View</a> · <a href="{{ route('admin.users.edit',$staffUser) }}" aria-label="Edit {{ $staffUser->name }}">Edit</a></td></tr>
@empty<tr><td colspan="5">No staff identities match these filters.</td></tr>@endforelse
</tbody></table></div>
<div class="mt-8">{{ $users->links() }}</div>
</x-admin.layout>
