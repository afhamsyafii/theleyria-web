<?php

use App\Models\User;
use Illuminate\Support\Facades\Password;

it('does not forward private reset URLs through referrers on auth pages or validation responses', function () {
    $this->get('/reset-password/opaque-native-token?email=synthetic%40example.test')
        ->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/forgot-password')->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
    $this->post('/reset-password', [])->assertSessionHasErrors()->assertHeader('Referrer-Policy', 'no-referrer');
});

it('rejects malformed reset tokens before native verification without changing credentials', function () {
    $user = User::factory()->create();
    Password::broker()->createToken($user);
    $hash = $user->password;
    $this->postJson('/reset-password', ['email' => $user->email, 'token' => ['invalid'], 'password' => 'Synthetic-Valid-Password123!', 'password_confirmation' => 'Synthetic-Valid-Password123!'])
        ->assertUnprocessable()->assertJsonValidationErrors('token');
    expect($user->fresh()->password)->toBe($hash);
});
