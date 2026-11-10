<?php

use App\Models\AuditEvent;
use App\Models\MediaAsset;
use App\Models\User;
use App\Services\MediaLibrary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

it('does not disclose password-reset account existence or broker throttling', function () {
    Notification::fake();
    $u = User::factory()->create();
    foreach ([$u->email, 'missing@example.test', $u->email] as $email) {
        $this->from('/forgot-password')->post('/forgot-password', ['email' => $email])->assertRedirect('/forgot-password')->assertSessionHasNoErrors()->assertSessionHas('status', 'If an account exists for that address, password reset instructions will be sent.');
    }
});
it('rate limits reset requests even for unknown accounts', function () {
    Notification::fake();
    for ($i = 0; $i < 8; $i++) {
        $this->post('/forgot-password', ['email' => 'missing@example.test'])->assertRedirect();
    }$this->post('/forgot-password', ['email' => 'missing@example.test'])->assertStatus(429);
});
it('sets staged security headers on public pages private denials and not-found responses', function () {
    foreach (['/', '/contact', '/missing-route', '/admin/communications'] as $url) {
        $r = $this->get($url);
        $r->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        expect($r->headers->get('Content-Security-Policy-Report-Only'))->toContain("object-src 'none'");
    } $this->get('/admin/communications')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});
it('rejects untrusted production hosts and enables HSTS only for production HTTPS', function () {
    app()['env'] = 'production';
    config(['app.url' => 'https://studio.example.test']);
    $this->get('https://evil.example.test/contact')->assertStatus(400);
    $this->get('https://studio.example.test/contact')->assertOk()->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    $this->get('http://studio.example.test/contact')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
});
it('invalidates a pre-existing authenticated session after its password changes elsewhere', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->withSession(['password_hash_web' => $user->password])->get('/profile')->assertOk();
    $user->forceFill(['password' => 'A-new-synthetic-password!'])->save();
    $this->get('/profile')->assertRedirect('/login');
    $this->assertGuest();
});
it('rejects active file extensions even when the bytes decode as a photograph', function () {
    Storage::fake('media');
    $this->actingAs(businessStaff('editor'))->post('/admin/media', ['images' => [UploadedFile::fake()->image('unsafe.php')]])->assertSessionHasErrors('images.0');
    expect(MediaAsset::count())->toBe(0);
});
it('authorizes business capabilities before binding private IDs for Editors and ordinary accounts', function () {
    $e = businessEnquiry();
    foreach ([User::factory()->create(), businessStaff('editor')] as $user) {
        $this->actingAs($user);
        foreach ([$e->id, 999999] as $id) {
            $this->get('/admin/enquiries/'.$id)->assertForbidden();
            $this->getJson('/admin/communications/deliveries/'.$id)->assertForbidden();
            $this->patch('/admin/enquiries/'.$id, ['status' => 'new'])->assertForbidden();
        }
    }
});
it('does not copy customer search terms or raw upload failures into audit and application logs', function () {
    Log::spy();
    $this->actingAs(businessStaff());
    $this->get('/admin/enquiries/export?search=private-customer%40example.test')->assertOk();
    expect(json_encode(AuditEvent::where('action', 'enquiries.exported')->sole()->changes))->not->toContain('private-customer');
    $this->mock(MediaLibrary::class)->shouldReceive('upload')->andThrow(new RuntimeException('PRIVATE ORIGINAL NAME AND PASSWORD'));
    $this->post('/admin/media', ['images' => [UploadedFile::fake()->image('test.jpg')]])->assertSessionHasErrors('images');
    Log::shouldHaveReceived('error')->with('Private media upload failed; inspect storage and database health')->once();
});

it('bounds invalid public signup attempts without creating accounts', function () {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post('/register', [])->assertRedirect();
    }
    $this->post('/register', [])->assertStatus(429);
    expect(User::count())->toBe(0);
});
