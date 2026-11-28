<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects the Super Admin area (/admin/... and /api/v1/admin/...).
 * Only an active Super Admin passes; the tenant context is set to "platform" (all companies).
 */
class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isSuperAdmin() || ! $user->is_active) {
            if (($request->is('api/*') || $request->expectsJson())) {
                return response()->json(['error' => ['code' => 'forbidden', 'message' => 'Super Admin access only.']], 403);
            }
            abort(403, 'Super Admin access only.');
        }

        app(TenantContext::class)->setPlatform();

        return $next($request);
    }
}
