<?php

use App\Models\AuditEvent;
use App\Models\BookingSetting;
use App\Models\CalendarEntry;
use App\Models\Enquiry;
use App\Models\User;

function businessStaff(string $role = 'admin'): User
{
    $user = User::factory()->create();
    $user->forceFill(['admin_role' => $role])->save();

    return $user;
}
function businessEnquiry(array $overrides = []): Enquiry
{
    return Enquiry::create(['full_name' => 'Test Couple', 'email' => 'couple@example.test', 'phone' => '+60 12345678', 'event_date' => '2027-06-12', 'event_type' => 'Wedding', 'venue' => 'Kluang', 'service' => 'Wedding Photography', 'message' => 'Testing a celebration.', 'consented_at' => now(), ...$overrides]);
}

it('requires authentication and rejects ordinary accounts on every admin endpoint', function () {
    $enquiry = businessEnquiry();
    foreach (['/admin', '/admin/enquiries', '/admin/enquiries/export', '/admin/enquiries/'.$enquiry->id, '/admin/calendar', '/admin/calendar/create'] as $url) {
        $this->get($url)->assertRedirect('/login');
    }
    $this->actingAs(User::factory()->create());
    foreach (['/admin', '/admin/enquiries', '/admin/enquiries/export', '/admin/calendar'] as $url) {
        $this->get($url)->assertForbidden();
    }
    $this->patch('/admin/enquiries/'.$enquiry->id, ['status' => 'confirmed'])->assertForbidden();
    $this->post('/admin/calendar', ['date' => '2027-06-12', 'status' => 'confirmed'])->assertForbidden();
    $this->patch('/admin/capacity', ['annual_capacity' => 100])->assertForbidden();
});

it('limits editors to the dashboard and forbids private business reads and writes', function () {
    $this->actingAs(businessStaff('editor'))->get('/admin')->assertOk()->assertSee('Editor access')->assertDontSee('couple@example.test');
    foreach (['/admin/enquiries', '/admin/enquiries/export', '/admin/calendar'] as $url) {
        $this->get($url)->assertForbidden();
    }
    $this->post('/admin/calendar', [])->assertForbidden();
});

it('does not permit registration or profile mass assignment to grant admin roles', function () {
    $this->post('/register', ['name' => 'Ordinary', 'email' => 'ordinary@example.test', 'password' => 'Password123!', 'password_confirmation' => 'Password123!', 'admin_role' => 'super-admin'])->assertSessionHasNoErrors();
    expect(User::where('email', 'ordinary@example.test')->first()->admin_role)->toBeNull();
    $this->get('/admin')->assertForbidden();
});

it('logs staff login and logout and directs staff to administration', function () {
    $staff = businessStaff();
    $this->post('/login', ['email' => $staff->email, 'password' => 'password'])->assertRedirect('/admin');
    $this->assertAuthenticatedAs($staff);
    expect(AuditEvent::where('action', 'staff.login')->count())->toBe(1);
    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest();
    expect(AuditEvent::where('action', 'staff.logout')->count())->toBe(1);
});

it('retains the login rate limiter', function () {
    $user = businessStaff();
    for ($i = 0; $i < 6; $i++) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
    }
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('shows real metrics and searches and filters enquiries with private response headers', function () {
    businessEnquiry(['full_name' => 'Find This Couple', 'status' => 'contacted']);
    businessEnquiry(['full_name' => 'Other Couple']);
    $this->actingAs(businessStaff())->get('/admin')->assertOk()->assertSee('Total enquiries')->assertSee('No upcoming confirmed weddings.');
    $this->get('/admin/enquiries?search=Find&status=contacted')->assertOk()->assertSee('Find This Couple')->assertDontSee('Other Couple')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($this->get('/admin/enquiries')->headers->get('Cache-Control'))->toContain('no-store');
    $this->get('/admin/enquiries?status=invalid')->assertSessionHasErrors('status');
});

it('saves assignment follow-up notes and audit without rendering note HTML', function () {
    $staff = businessStaff();
    $enquiry = businessEnquiry();
    $this->actingAs($staff)->patch('/admin/enquiries/'.$enquiry->id, ['status' => 'quotation_sent', 'assigned_to' => $staff->id, 'follow_up_date' => '2027-01-02', 'note' => '<script>alert(1)</script>'])->assertSessionHasNoErrors();
    expect($enquiry->fresh()->status)->toBe('quotation_sent')->and($enquiry->fresh()->assigned_to)->toBe($staff->id)->and($enquiry->notes()->count())->toBe(1);
    expect(AuditEvent::where('action', 'enquiry.updated')->count())->toBe(1);
    $this->get('/admin/enquiries/'.$enquiry->id)->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
});

it('rejects invalid assignees and bypassing booking confirmation', function () {
    $enquiry = businessEnquiry();
    $editor = businessStaff('editor');
    $this->actingAs(businessStaff())->patch('/admin/enquiries/'.$enquiry->id, ['status' => 'new', 'assigned_to' => $editor->id])->assertSessionHasErrors('assigned_to');
    $this->patch('/admin/enquiries/'.$enquiry->id, ['status' => 'confirmed'])->assertSessionHasErrors('status');
    expect($enquiry->fresh()->status)->toBe('new');
});

it('exports only filtered enquiries and neutralises spreadsheet formulas', function () {
    businessEnquiry(['full_name' => '  =HYPERLINK("bad")', 'status' => 'new']);
    businessEnquiry(['full_name' => 'Excluded', 'status' => 'closed']);
    $response = $this->actingAs(businessStaff())->get('/admin/enquiries/export?status=new');
    $response->assertOk()->assertDownload('theleyria-enquiries.csv');
    $csv = $response->streamedContent();
    expect($csv)->toContain("'  =HYPERLINK")->not->toContain('Excluded');
    expect(AuditEvent::where('action', 'enquiries.exported')->count())->toBe(1);
});

it('creates calendar states confirms manually and releases bookings consistently', function () {
    $enquiry = businessEnquiry();
    $staff = businessStaff();
    $this->actingAs($staff)->post('/admin/calendar', ['date' => '2027-06-12', 'status' => 'tentative', 'enquiry_id' => $enquiry->id])->assertSessionHasNoErrors();
    expect($enquiry->fresh()->status)->toBe('new');
    $entry = CalendarEntry::sole();
    $this->put('/admin/calendar/'.$entry->id, ['date' => '2027-06-12', 'status' => 'confirmed', 'enquiry_id' => $enquiry->id])->assertSessionHasNoErrors();
    expect($enquiry->fresh()->status)->toBe('confirmed');
    $this->get('/admin/calendar?month=2027-06')->assertOk()->assertSee('Confirmed');
    $this->get('/admin/calendar/'.$entry->id.'/edit')->assertOk();
    $this->patch('/admin/enquiries/'.$enquiry->id, ['status' => 'closed'])->assertSessionHasErrors('status');
    $this->put('/admin/calendar/'.$entry->id, ['date' => '2027-06-12', 'status' => 'blocked'])->assertSessionHasNoErrors();
    expect($enquiry->fresh()->status)->toBe('contacted');
});

it('rejects duplicate dates mismatched enquiries and double linking', function () {
    $enquiry = businessEnquiry();
    $this->actingAs(businessStaff())->post('/admin/calendar', ['date' => '2027-06-12', 'status' => 'confirmed', 'enquiry_id' => $enquiry->id])->assertSessionHasNoErrors();
    $this->post('/admin/calendar', ['date' => '2027-06-12', 'status' => 'available'])->assertSessionHasErrors('date');
    $this->post('/admin/calendar', ['date' => '2027-06-13', 'status' => 'tentative', 'enquiry_id' => $enquiry->id])->assertSessionHasErrors('enquiry_id');
    $other = businessEnquiry(['event_date' => '2027-07-01']);
    $this->post('/admin/calendar', ['date' => '2027-07-02', 'status' => 'confirmed', 'enquiry_id' => $other->id])->assertSessionHasErrors('enquiry_id');
    $this->post('/admin/calendar', ['date' => '2027-08-01', 'status' => 'confirmed'])->assertSessionHasErrors('enquiry_id');
    expect(CalendarEntry::count())->toBe(1);
});

it('enforces per-year capacity permits unchanged confirmations and isolates years', function () {
    BookingSetting::find(1)->update(['annual_capacity' => 1]);
    $first = businessEnquiry();
    $second = businessEnquiry(['event_date' => '2027-07-01']);
    $nextYear = businessEnquiry(['event_date' => '2028-01-02']);
    $this->actingAs(businessStaff());
    $this->post('/admin/calendar', ['date' => '2027-06-12', 'status' => 'confirmed', 'enquiry_id' => $first->id])->assertSessionHasNoErrors();
    $entry = CalendarEntry::first();
    $this->put('/admin/calendar/'.$entry->id, ['date' => '2027-06-12', 'status' => 'confirmed', 'enquiry_id' => $first->id])->assertSessionHasNoErrors();
    $this->post('/admin/calendar', ['date' => '2027-07-01', 'status' => 'confirmed', 'enquiry_id' => $second->id])->assertSessionHasErrors('date');
    expect($second->fresh()->status)->toBe('new');
    $this->post('/admin/calendar', ['date' => '2028-01-02', 'status' => 'confirmed', 'enquiry_id' => $nextYear->id])->assertSessionHasNoErrors();
});

it('restricts capacity changes to super admin validates limits and audits changes', function () {
    $this->actingAs(businessStaff())->patch('/admin/capacity', ['annual_capacity' => 30])->assertForbidden();
    $this->actingAs(businessStaff('super-admin'))->patch('/admin/capacity', ['annual_capacity' => 0])->assertSessionHasErrors('annual_capacity');
    $this->patch('/admin/capacity', ['annual_capacity' => 30])->assertSessionHasNoErrors();
    expect(BookingSetting::find(1)->annual_capacity)->toBe(30);
    expect(AuditEvent::where('action', 'capacity.updated')->count())->toBe(1);
});

it('grants and revokes staff only through the trusted console with an audit', function () {
    $user = User::factory()->create();
    $this->artisan('staff:grant', ['email' => $user->email, '--role' => 'super-admin'])->assertSuccessful();
    expect($user->fresh()->admin_role)->toBe('super-admin');
    $this->artisan('staff:grant', ['email' => $user->email, '--role' => 'none'])->assertFailed();
    expect($user->fresh()->admin_role)->toBe('super-admin');
    businessStaff('super-admin'); // A reviewed recovery owner is required before revocation.
    $this->artisan('staff:grant', ['email' => $user->email, '--role' => 'none'])->assertSuccessful();
    expect($user->fresh()->admin_role)->toBeNull();
    expect(AuditEvent::where('action', 'staff.role_changed_via_console')->count())->toBe(2);
});

it('audits staff password and profile changes without storing secrets', function () {
    $staff = businessStaff();
    $this->actingAs($staff)->patch('/profile', ['name' => 'Updated Staff', 'email' => $staff->email, 'admin_role' => 'super-admin'])->assertSessionHasNoErrors();
    expect($staff->fresh()->admin_role)->toBe('admin');
    $this->put('/password', ['current_password' => 'password', 'password' => 'New-test-password123!', 'password_confirmation' => 'New-test-password123!'])->assertSessionHasNoErrors();
    $audit = AuditEvent::where('action', 'staff.profile_updated')->latest('id')->first();
    expect($audit->changes)->toBe(['fields' => ['password']])->and(json_encode($audit->changes))->not->toContain('New-test-password');
});

it('does not reduce capacity below a year with existing confirmed weddings', function () {
    $this->actingAs(businessStaff('super-admin'));
    foreach (['2027-06-12', '2027-07-13'] as $date) {
        $enquiry = businessEnquiry(['event_date' => $date]);
        $this->post('/admin/calendar', ['date' => $date, 'status' => 'confirmed', 'enquiry_id' => $enquiry->id])->assertSessionHasNoErrors();
    }
    $this->patch('/admin/capacity', ['annual_capacity' => 1])->assertSessionHasErrors('annual_capacity');
    expect(BookingSetting::find(1)->annual_capacity)->toBe(24);
});
