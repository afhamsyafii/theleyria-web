<x-admin.layout :title="$staffUser->exists?'Edit staff user':'Create staff user'">
<a href="{{ route('admin.users.index') }}">← Staff users</a>
<p class="mt-6">Only Super Admin can manage staff. Review identity and access before saving. New accounts require private password setup; no invitation email or password is displayed. Security-sensitive changes revoke previous sessions.</p>
<form x-data="{reviewedDialog:false,reviewSummary:''}" x-ref="accountForm" @submit="if(!reviewedDialog){$event.preventDefault();reviewSummary=[$refs.accountForm.elements.name.value,$refs.accountForm.elements.email.value,$refs.accountForm.elements.role.value,$refs.accountForm.elements.is_active.value==='1'?'Active':'Inactive'].join(' · ');$refs.review.showModal()}" class="admin-card admin-form mt-8" method="post" action="{{ $staffUser->exists?route('admin.users.update',$staffUser):route('admin.users.store') }}">
@csrf @if($staffUser->exists)@method('put')@endif
@php
$formName=old('name',$staffUser->name);$formName=is_scalar($formName)?$formName:'';
$formEmail=old('email',$staffUser->email);$formEmail=is_scalar($formEmail)?$formEmail:'';
$formVersion=old('version',$staffUser->exists?$staffUser->staff_version:0);$formVersion=is_scalar($formVersion)?$formVersion:($staffUser->staff_version??0);
$formRole=old('role',$staffUser->admin_role??'editor');$formRole=is_string($formRole)&&in_array($formRole,[...App\Models\User::ADMIN_ROLES,'none'],true)?$formRole:($staffUser->admin_role??'editor');
$formActive=old('is_active',$staffUser->is_active??1);$formActive=is_scalar($formActive)?(string)$formActive:'1';
@endphp
<input type="hidden" name="version" value="{{ $formVersion }}">
<label for="staff-name">Full name</label><input id="staff-name" name="name" maxlength="255" required value="{{ $formName }}" autocomplete="name">
<label for="staff-email">Email address</label><input id="staff-email" name="email" type="email" maxlength="255" required value="{{ $formEmail }}" autocomplete="email">
<label for="staff-role">Staff role</label><select id="staff-role" name="role">@foreach([...App\Models\User::ADMIN_ROLES,...($staffUser->exists?['none']:[])] as $role)<option value="{{ $role }}" @selected($formRole===$role)>{{ $role==='none'?'No staff access':str($role)->headline() }}</option>@endforeach</select>
<label for="staff-active">Account status</label><select id="staff-active" name="is_active"><option value="1" @selected($formActive==='1')>Active (password setup still required for new accounts)</option><option value="0" @selected($formActive==='0')>Inactive — deny login and protected actions</option></select>
@if($staffUser->id===auth()->id())<p>Your own email, role, status and password-setup controls require review by another active Super Admin. You can update your name here.</p>@endif
<label for="staff-current-password">Confirm your current password</label><input id="staff-current-password" name="current_password" type="password" required autocomplete="current-password">
<label class="portfolio-check"><input type="checkbox" name="reviewed" value="1" required>I reviewed this staff identity, role and account status.</label>
<button class="admin-button">{{ $staffUser->exists?'Save staff changes':'Create staff account' }}</button>
<dialog x-ref="review" class="media-picker" aria-labelledby="staff-review-title"><h2 id="staff-review-title">Confirm staff access change</h2><p x-text="reviewSummary"></p><p>This changes the selected account's access. Email, role, status or password setup changes revoke its previous sessions. Historical records are retained.</p><div class="admin-actions mt-6"><button type="button" class="admin-button secondary" @click="$refs.review.close()">Cancel</button><button type="button" class="admin-button" @click="reviewedDialog=true;$refs.review.close();$refs.accountForm.requestSubmit()">Confirm and save</button></div></dialog>
</form>
</x-admin.layout>
