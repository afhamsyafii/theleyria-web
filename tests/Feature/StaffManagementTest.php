<?php

use App\Models\AuditEvent;
use App\Models\ContentPage;
use App\Models\User;
use App\Notifications\StaffActivity;
use App\Services\Communications\DeliveryManager;
use App\Services\Communications\DeliveryRunner;
use App\Services\Communications\MessageContext;
use App\Services\Communications\StaffNotifications;
use App\Services\PagePublishing;
use App\Services\StaffAccounts;
use App\Support\StaffPermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

function staffAccount(string $role = 'super-admin'): User
{
    $user = User::factory()->create(['password' => 'Synthetic-Test-Password123!']);
    $user->forceFill(['admin_role' => $role])->save();

    return $user->fresh();
}
function staffInput(?User $target = null, array $overrides = []): array
{
    return [...['name' => $target?->name ?? 'Synthetic Staff', 'email' => $target?->email ?? 'new-staff@example.test', 'role' => $target?->admin_role ?? 'editor', 'is_active' => $target?->is_active ?? true, 'version' => $target?->staff_version ?? 0, 'current_password' => 'Synthetic-Test-Password123!', 'reviewed' => true], ...$overrides];
}

it('restricts staff routes before model binding for every non-owner identity and JSON endpoint', function (string $role) {
    $user = $role === 'ordinary' ? User::factory()->create() : staffAccount($role);
    $this->actingAs($user);
    foreach (['/admin/users', '/admin/users/create', '/admin/users/permissions', '/admin/users/999999', '/admin/users/999999/edit'] as $url) {
        $this->get($url)->assertForbidden()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->getJson($url)->assertForbidden();
    }
    $this->postJson('/admin/users', staffInput())->assertForbidden();
    $this->putJson('/admin/users/999999', staffInput())->assertForbidden();
    $this->postJson('/admin/users/999999/password-setup', staffInput())->assertForbidden();
})->with(['admin', 'editor', 'ordinary']);

it('lets only Super Admin create pending staff and never expose credentials or send invitations', function () {
    Notification::fake();
    $this->actingAs(staffAccount());
    $this->get('/admin/users/create')->assertOk()->assertSee('Confirm your current password');
    $this->post('/admin/users', staffInput(overrides: ['password' => 'ATTACKER-CHOSEN', 'email_verified_at' => now()]))->assertRedirect();
    $target = User::where('email', 'new-staff@example.test')->sole();
    expect($target->password_setup_required)->toBeTrue()->and($target->isStaff())->toBeFalse()
        ->and(Hash::check('ATTACKER-CHOSEN', $target->password))->toBeFalse()
        ->and($target->email_verified_at)->toBeNull();
    $this->get('/admin/users/'.$target->id)->assertOk()->assertDontSee($target->password)->assertDontSee('ATTACKER-CHOSEN');
    Notification::assertNothingSent();
});

it('requires current operator password explicit review unique email and current account version', function () {
    $actor = staffAccount();
    $target = staffAccount('editor');
    $this->actingAs($actor);
    $url = '/admin/users/'.$target->id;
    foreach ([['current_password' => 'wrong'], ['reviewed' => false], ['email' => $actor->email], ['version' => 0], ['role' => 'invented']] as $invalid) {
        $this->put($url, staffInput($target, $invalid))->assertSessionHasErrors();
    }
    $this->put($url, staffInput($target, ['name' => 'Reviewed name', 'role' => 'admin']))->assertSessionHasNoErrors();
    expect($target->fresh()->admin_role)->toBe('admin')->and($target->fresh()->staff_version)->toBe($target->staff_version + 1);
    $this->put($url, staffInput($target))->assertSessionHasErrors('version');
});

it('lists retained staff only with search role status pagination and reliable nullable last login', function () {
    $actor = staffAccount();
    $target = staffAccount('editor');
    $ordinary = User::factory()->create(['name' => 'PUBLIC ACCOUNT MARKER']);
    $target->forceFill(['is_active' => false])->save();
    $this->actingAs($actor)->get('/admin/users')->assertOk()->assertSee($target->email)->assertDontSee($ordinary->email)->assertSee('No login recorded');
    $this->get('/admin/users?role=editor&status=inactive&q='.urlencode($target->email))->assertOk()->assertSee($target->email)->assertDontSee($actor->email.'</td>');
    $this->get('/admin/users/'.$ordinary->id)->assertNotFound();
    $this->get('/admin/users/permissions')->assertOk()->assertSee('Manage Users');
    foreach (StaffPermissions::ABILITIES as $ability => $roles) {
        expect(StaffPermissions::allows($actor, $ability))->toBe(in_array('super-admin', $roles, true));
    }
});

it('prevents self lockout and protects the final ready Super Admin including trusted console changes', function () {
    $owner = staffAccount();
    $this->actingAs($owner);
    foreach ([['role' => 'editor'], ['is_active' => false], ['email' => 'changed@example.test']] as $change) {
        $this->put('/admin/users/'.$owner->id, staffInput($owner, $change))->assertSessionHasErrors();
    }
    $this->post('/admin/users/'.$owner->id.'/password-setup', staffInput($owner))->assertSessionHasErrors();
    $this->delete('/profile', ['password' => 'Synthetic-Test-Password123!'])->assertForbidden();
    $this->artisan('staff:grant', ['email' => $owner->email, '--role' => 'none'])->assertFailed();
    $pending = staffAccount();
    $pending->forceFill(['password_setup_required' => true])->save();
    expect(fn () => app(StaffAccounts::class)->grantFromConsole($owner, 'editor'))->toThrow(ValidationException::class);
    expect($owner->fresh()->admin_role)->toBe('super-admin')->and(User::where('admin_role', 'super-admin')->where('password_setup_required', false)->count())->toBe(1);
});

it('denies inactive and pending logins with generic credentials feedback and records actual successful login', function () {
    $user = staffAccount('editor');
    foreach ([['is_active' => false], ['is_active' => true, 'password_setup_required' => true]] as $state) {
        $user->forceFill($state)->save();
        $this->post('/login', ['email' => $user->email, 'password' => 'Synthetic-Test-Password123!'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
    $user->forceFill(['password_setup_required' => false])->save();
    $this->post('/login', ['email' => $user->email, 'password' => 'Synthetic-Test-Password123!'])->assertRedirect('/admin');
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('revokes persisted legacy sessions database sessions and remember credentials after sensitive changes', function () {
    $actor = staffAccount();
    $target = staffAccount('editor');
    $oldRemember = $target->remember_token;
    DB::table('sessions')->insert(['id' => 'synthetic-target-session', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()]);
    auth()->setUser($actor);
    app(StaffAccounts::class)->save(staffInput($target, ['role' => 'admin']), $target->id);
    expect(DB::table('sessions')->where('id', 'synthetic-target-session')->exists())->toBeFalse()
        ->and($target->fresh()->remember_token)->not->toBe($oldRemember)
        ->and($target->fresh()->auth_version)->toBeGreaterThan($target->auth_version);
    $this->actingAs($target->fresh())->withSession(['auth.security_version' => $target->auth_version])->get('/admin')->assertRedirect('/login');
    $this->assertGuest();
    $this->actingAs($target->fresh())->withSession([auth()->guard()->getName() => $target->id])->getJson('/admin/users')->assertUnauthorized();
});

it('keeps historical staff identities undeletable after role revocation and excludes privilege fields from public profile', function () {
    $actor = staffAccount();
    $target = staffAccount('editor');
    auth()->setUser($actor);
    app(StaffAccounts::class)->save(staffInput($target, ['role' => 'none']), $target->id);
    $this->actingAs($target->fresh())->withSession(['auth.security_version' => $target->fresh()->auth_version])->delete('/profile', ['password' => 'Synthetic-Test-Password123!'])->assertForbidden();
    expect(User::find($target->id)->was_staff)->toBeTrue();
    $ordinary = User::factory()->create();
    $this->actingAs($ordinary)->patch('/profile', ['name' => 'Ordinary', 'email' => $ordinary->email, 'admin_role' => 'super-admin', 'is_active' => false, 'was_staff' => true])->assertSessionHasNoErrors();
    expect($ordinary->fresh()->admin_role)->toBeNull()->and($ordinary->fresh()->was_staff)->toBeFalse()->and($ordinary->fresh()->is_active)->toBeTrue();
});

it('writes only owner-private native setup files and consumes a strong one-time password without activating inactive accounts', function () {
    Notification::fake();
    $actor = staffAccount();
    auth()->setUser($actor);
    $target = app(StaffAccounts::class)->save(staffInput());
    $directory = sys_get_temp_dir().'/theleyria-staff-'.Str::random(12);
    mkdir($directory, 0700);
    $file = $directory.'/setup.txt';
    try {
        $this->artisan('staff:setup-link', ['email' => $target->email, '--output' => $file])->assertSuccessful();
        expect(fileperms($file) & 0777)->toBe(0600);
        $link = trim(file_get_contents($file));
        parse_str(parse_url($link, PHP_URL_QUERY), $query);
        $token = basename(parse_url($link, PHP_URL_PATH));
        expect(Password::broker()->tokenExists($target, $token))->toBeTrue();
        $this->artisan('staff:setup-link', ['email' => $target->email, '--output' => $file])->assertFailed();
        auth()->logout();
        $payload = ['email' => $query['email'], 'token' => $token, 'password' => 'New-Synthetic-Password123!', 'password_confirmation' => 'New-Synthetic-Password123!'];
        $this->post('/reset-password', $payload)->assertRedirect('/login')->assertSessionHasNoErrors();
        expect($target->fresh()->password_setup_required)->toBeFalse()->and(Hash::check($payload['password'], $target->fresh()->password))->toBeTrue();
        $this->post('/reset-password', $payload)->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $target->email, 'password' => $payload['password']])->assertRedirect('/admin');
        expect(json_encode(AuditEvent::pluck('changes')->all()))->not->toContain($token, $payload['password'], $target->fresh()->password);
        Notification::assertNothingSent();
    } finally {
        @unlink($file);
        @rmdir($directory);
    }
});

it('suppresses disabled staff notifications and queued internal deliveries without rewriting their historical assignment', function () {
    $f = communicationFixture('new_enquiry');
    $target = staffAccount('admin');
    workflowSettings(['in_app' => true, 'staff_alerts' => true, 'staff_recipients' => [$target->email]]);
    $delivery = app(DeliveryManager::class)->create($f['event'], 'new_enquiry', $target->email, app(MessageContext::class)->forEnquiry($f['enquiry']), ['audience' => 'staff']);
    expect(app(DeliveryRunner::class)->contextValid($delivery))->toBeTrue();
    $target->forceFill(['is_active' => false])->save();
    app(StaffNotifications::class)->record($f['event'], $target);
    Notification::assertNotSentTo($target, StaffActivity::class);
    expect(app(DeliveryRunner::class)->contextValid($delivery))->toBeFalse();
});

it('invalidates earlier setup links even when setup was already pending and retains inactive status after reset', function () {
    Notification::fake();
    $actor = staffAccount();
    auth()->setUser($actor);
    $target = app(StaffAccounts::class)->save(staffInput());
    $token = Password::broker()->createToken($target);
    app(StaffAccounts::class)->save(staffInput($target), $target->id, true);
    expect(Password::broker()->tokenExists($target->fresh(), $token))->toBeFalse();
    $target = $target->fresh();
    $target->forceFill(['is_active' => false])->save();
    $token = Password::broker()->createToken($target);
    auth()->logout();
    $this->post('/reset-password', ['email' => $target->email, 'token' => $token, 'password' => 'Inactive-New-Password123!', 'password_confirmation' => 'Inactive-New-Password123!'])->assertRedirect('/login');
    expect($target->fresh()->is_active)->toBeFalse();
    $this->post('/login', ['email' => $target->email, 'password' => 'Inactive-New-Password123!'])->assertSessionHasErrors('email');
    $this->assertGuest();
    Notification::assertNothingSent();
});

it('rejects expired tokens and permits private console recovery without disabling the last Super Admin', function () {
    $owner = staffAccount();
    $directory = sys_get_temp_dir().'/theleyria-recovery-'.Str::random(12);
    mkdir($directory, 0700);
    $file = $directory.'/private.txt';
    try {
        $this->artisan('staff:setup-link', ['email' => $owner->email, '--output' => $file])->assertSuccessful();
        $token = basename(parse_url(trim(file_get_contents($file)), PHP_URL_PATH));
        expect($owner->fresh()->accountReady())->toBeTrue()->and(Password::broker()->tokenExists($owner, $token))->toBeTrue();
        $this->travel(61)->minutes();
        $this->post('/reset-password', ['email' => $owner->email, 'token' => $token, 'password' => 'Expired-New-Password123!', 'password_confirmation' => 'Expired-New-Password123!'])->assertSessionHasErrors('email');
        expect(Hash::check('Expired-New-Password123!', $owner->fresh()->password))->toBeFalse();
    } finally {
        @unlink($file);
        @rmdir($directory);
    }
});

it('preserves author audit and customer history when staff are deactivated and rolls back failed changes', function () {
    $actor = staffAccount();
    $target = staffAccount('editor');
    auth()->setUser($target);
    $page = ContentPage::where('key', 'about')->sole();
    $revision = app(PagePublishing::class)->save($page->id, ['section_3_p_2' => 'Synthetic retained editorial copy'], $page->version);
    auth()->setUser($actor);
    app(StaffAccounts::class)->save(staffInput($target, ['is_active' => false]), $target->id);
    expect($revision->fresh()->created_by)->toBe($target->id)->and($target->fresh()->was_staff)->toBeTrue();
    $target = $target->fresh();
    $before = $target->getAttributes();
    AuditEvent::creating(function ($event) {
        if ($event->action === 'staff.account_updated') {
            throw new RuntimeException('Synthetic rollback');
        }
    });
    try {
        expect(fn () => app(StaffAccounts::class)->save(staffInput($target, ['name' => 'Rolled back name', 'is_active' => true]), $target->id))->toThrow(RuntimeException::class);
        expect($target->fresh()->getAttributes())->toBe($before);
    } finally {
        AuditEvent::flushEventListeners();
    }
});

it('returns safe validation forms for malformed fields and rejects case-folded duplicate staff emails', function () {
    $actor = staffAccount();
    $this->actingAs($actor);
    $this->from('/admin/users/create')->post('/admin/users', staffInput(overrides: ['name' => ['invalid'], 'email' => ['invalid'], 'is_active' => ['invalid'], 'version' => ['invalid']]))->assertRedirect('/admin/users/create')->assertSessionHasErrors();
    $this->get('/admin/users/create')->assertOk()->assertDontSee('value="Synthetic-Test-Password123!"', false);
    $other = User::factory()->create(['email' => 'DUPLICATE@EXAMPLE.TEST']);
    $this->post('/admin/users', staffInput(overrides: ['email' => 'duplicate@example.test']))->assertSessionHasErrors('email');
});

it('keeps pending staff handoffs private and intact under public reset requests with uniform feedback', function () {
    Notification::fake();
    auth()->setUser(staffAccount());
    $target = app(StaffAccounts::class)->save(staffInput());
    $token = Password::broker()->createToken($target);
    auth()->logout();
    $this->post('/forgot-password', ['email' => $target->email])->assertSessionHas('status', 'If an account exists for that address, password reset instructions will be sent.');
    expect(Password::broker()->tokenExists($target, $token))->toBeTrue();
    $this->post('/forgot-password', ['email' => 'unknown-account@example.test'])->assertSessionHas('status', 'If an account exists for that address, password reset instructions will be sent.');
    Notification::assertNothingSent();
});
