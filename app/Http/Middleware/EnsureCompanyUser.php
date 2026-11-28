<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects the client area (/app/... and /api/v1/...).
 *  - The user must belong to a company (Super Admin is sent to /admin).
 *  - The user and the company must be active (suspended = blocked straight away).
 *  - Then sets the tenant context, so every query is limited to this company.
 */
class EnsureCompanyUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401);
        }

        if ($user->isSuperAdmin()) {
            return ($request->is('api/*') || $request->expectsJson())
                ? response()->json(['error' => ['code' => 'company_user_required', 'message' => 'This endpoint is for company users. Use /api/v1/admin/... as Super Admin.']], 403)
                : redirect()->route('admin.dashboard');
        }

        if (! $user->canSignIn()) {
            return $this->deny($request, $user->is_active ? 'company_suspended' : 'account_disabled');
        }

        app(TenantContext::class)->setCompany($user->company_id);

        return $next($request);
    }

    private function deny(Request $request, string $code): Response
    {
        $message = $code === 'company_suspended'
            ? 'Your company account is suspended. Please contact '.app(\App\Branding\Branding::class)->name().' support.'
            : 'Your account has been disabled.';

        if (($request->is('api/*') || $request->expectsJson())) {
            return response()->json(['error' => ['code' => $code, 'message' => $message]], 403);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
