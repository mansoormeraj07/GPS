<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\PasswordResetController;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * My account → Change password (every logged-in user: Super Admin and company users).
 * The current password is required. Other logins of the same account are ended afterwards.
 */
class AccountController extends Controller
{
    public function editPassword(Request $request): View
    {
        return view('account.password', ['area' => $request->user()->isSuperAdmin() ? 'admin' : 'client']);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', PasswordRule::defaults()],
        ], [
            'current_password.current_password' => 'Your current password is not correct.',
            'password.different' => 'The new password must be different from the current one.',
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $request->input('password'), 'remember_token' => Str::random(60)])->save();

        $request->session()->regenerate();
        PasswordResetController::endOtherSessions($user, $request->session()->getId());
        Audit::log('auth.password_changed', $user);

        return redirect()->route('account.password')->with('success', 'Your password was changed. Other devices where you were logged in have been logged out.');
    }
}
