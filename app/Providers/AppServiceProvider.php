<?php

namespace App\Providers;

use App\Alerts\GeofenceMonitor;
use App\Branding\Branding;
use App\Support\TenantContext;
use App\View\BrandingComposer;
use App\View\TopbarComposer;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

/**
 * REPLACES Laravel's default AppServiceProvider.
 */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One TenantContext per request (see app/Support/TenantContext.php)
        $this->app->singleton(TenantContext::class);

        // Keeps geofences in memory for a few seconds while many GPS points arrive (Phase 6)
        $this->app->singleton(GeofenceMonitor::class);
        $this->app->singleton(TopbarComposer::class);

        // Portal branding (name, logo, colour) – read once per request (update 2)
        $this->app->singleton(Branding::class);
    }

    public function boot(): void
    {
        // Password rules for every new or changed password:
        // at least 10 characters, upper- and lower-case letters, and a number.
        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers());

        // API: 120 requests per minute per user (or per IP when not logged in)
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));

        // GPS ingest: 600 messages per minute per token / IP (a Traccar gateway sends for many devices)
        RateLimiter::for('ingest', fn (Request $request) => Limit::perMinute(600)->by(
            hash('sha256', (string) ($request->bearerToken() ?: $request->route('token') ?: $request->ip()))
        ));

        // Notification bell + subscription notice (Phase 6)
        View::composer(['partials.topbar', 'partials.subscription-banner'], TopbarComposer::class);

        // Portal name, logo and colour on every page layout and the login page (update 2)
        View::composer(['layouts.app', 'layouts.auth', 'auth.login', 'partials.sidebar', 'partials.brand-head'], BrandingComposer::class);

        // "Forgot password" email: with the portal name from Settings → Branding
        ResetPassword::toMailUsing(function ($user, string $token) {
            $name = app(Branding::class)->name();
            config(['app.name' => $name]);   // used in the email's header and footer
            $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            return (new MailMessage)
                ->subject('Reset your '.$name.' password')
                ->greeting('Hello '.$user->name.',')
                ->line('We received a request to reset the password of your '.$name.' account.')
                ->action('Choose a new password', route('password.reset', ['token' => $token, 'email' => $user->email]))
                ->line('This link works once and expires in '.$minutes.' minutes.')
                ->line('If you did not ask for this, you can ignore this email – your password stays the same.');
        });

        // API login: 5 attempts per minute per email + IP
        RateLimiter::for('api-login', fn (Request $request) => Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
    }
}
