<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            // Pending staff need the reviewed private handoff; a public request must
            // neither send an unapproved invitation nor invalidate its setup token.
            $account = User::where('email', $request->input('email'))->first();
            if ($account?->accountReady()) {
                Password::sendResetLink($request->only('email'));
            }
        } catch (\Throwable) {
            // Provider diagnostics must not disclose credentials or account existence.
            Log::warning('Password reset notification unavailable');
        }

        return back()->with('status', 'If an account exists for that address, password reset instructions will be sent.');
    }
}
