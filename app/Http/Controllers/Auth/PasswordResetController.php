<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * "Forgot password?" on the login page.
 *  1. The person types their email → if it belongs to an active account, an email with a reset
 *     link is sent. The page ALWAYS shows the same message, so nobody can test which emails exist.
 *  2. The link (valid 60 minutes, one use) opens a page where they choose a new password.
 *  3. After the reset, every other login of that account is ended.
 */
class PasswordResetController extends Controller
{
    public const SENT_MESSAGE = 'If this email belongs to an account, we have sent a link to reset the password. Please check your inbox (and spam folder).';

    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $email = Str::lower($data['email']);

        $user = User::where('email', $email)->first();
        if ($user && $user->is_active) {
            $status = Password::sendResetLink(['email' => $email]);
            Audit::log('auth.password_reset_requested', $user, ['status' => $status]);
        }

        // Same answer in every case (also when the email is unknown or a link was sent a minute ago)
        return back()->with('status', self::SENT_MESSAGE);
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            ['email' => Str::lower($data['email'])] + $data,
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                self::endOtherSessions($user, null);
                event(new PasswordReset($user));
                Audit::log('auth.password_reset', $user);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This reset link is not valid any more (it may be older than 60 minutes or already used). Please ask for a new one.']);
        }

        return redirect()->route('login')->with('status', 'Your password was changed. You can log in now.');
    }

    /** Logs the user out everywhere except the given session (web sessions stored in the database). */
    public static function endOtherSessions(User $user, ?string $keepSessionId): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }
        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->when($keepSessionId, fn ($q) => $q->where('id', '!=', $keepSessionId))
            ->delete();
    }
}
