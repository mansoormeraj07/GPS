<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs first on every web and API request: starts with NO company selected.
 * (EnsureCompanyUser / EnsureSuperAdmin then set the right context.)
 */
class ResetTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        app(TenantContext::class)->clear();

        return $next($request);
    }
}
