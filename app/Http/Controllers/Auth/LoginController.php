<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Web login and logout for everyone (Super Admin and company users).
 * After login, people are sent to the right dashboard by HomeController.
 */
class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Brute-force protection: 5 wrong attempts per email + IP, then wait 60 seconds
        $key = Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many login attempts. Please try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        if (! Auth::attempt(['email' => Str::lower($credentials['email']), 'password' => $credentials['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            Audit::log('login.failed', changes: ['email' => Str::lower($credentials['email'])]);

            // Same message whether the email exists or not (does not reveal registered emails)
            throw ValidationException::withMessages(['email' => 'These login details are not correct.']);
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->canSignIn()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => $user->is_active
                    ? 'Your company account is suspended. Please contact '.app(\App\Branding\Branding::class)->name().' support.'
                    : 'Your account has been disabled. Please contact your company administrator.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();   // new session ID after login (prevents session fixation)

        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        Audit::log('login', $user);

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Audit::log('logout');

        Auth::guard('web')->logout();
        $request->session()->invalidate();       // destroy the session
        $request->session()->regenerateToken();  // new CSRF token

        return redirect()->route('login')->with('status', 'You have been logged out.');
    }
}
