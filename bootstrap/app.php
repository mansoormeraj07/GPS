<?php

/*
 * TrackPro GPS – REPLACES Laravel's default bootstrap/app.php.
 * Registers the web + API routes, TrackPro's middleware, and JSON error responses for the API.
 */

use App\Http\Middleware\EnsureCompanyUser;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\ResetTenantContext;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',     // all API routes start with /api
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Every request starts with no company selected
        $middleware->prependToGroup('web', ResetTenantContext::class);
        $middleware->prependToGroup('api', ResetTenantContext::class);

        // Short names used in routes/web.php and routes/api.php
        $middleware->alias([
            'company.user' => EnsureCompanyUser::class,
            'super.admin' => EnsureSuperAdmin::class,
        ]);

        // Where to send people who are not logged in / already logged in
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API requests always get JSON errors, never HTML pages
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        // 404 – also used when a record belongs to another company (we never say "it exists but is not yours")
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['error' => ['code' => 'not_found', 'message' => 'Not found.']], 404);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['error' => ['code' => 'unauthenticated', 'message' => 'Log in first (send a valid API token).']], 401);
            }
        });

        // 403 – logged in, but the role does not allow this action
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['error' => ['code' => 'forbidden', 'message' => 'You are not allowed to do this.']], 403);
            }
        });

        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['error' => ['code' => 'too_many_requests', 'message' => 'Too many requests. Please wait and try again.']], 429);
            }
        });
    })->create();
