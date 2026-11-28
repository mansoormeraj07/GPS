<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * API login with tokens (Laravel Sanctum).
 * The token is shown ONCE in the login response. Only a SHA-256 hash of it is stored.
 */
class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],   // e.g. "Postman" or "ERP connector"
        ]);

        $user = User::where('email', Str::lower($data['email']))->first();

        // Same answer for "unknown email" and "wrong password" (does not reveal who is registered)
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            Audit::log('api.login.failed', changes: ['email' => Str::lower($data['email'])]);

            return response()->json(['error' => ['code' => 'invalid_credentials', 'message' => 'These login details are not correct.']], 401);
        }

        if (! $user->canSignIn()) {
            return response()->json(['error' => [
                'code' => $user->is_active ? 'company_suspended' : 'account_disabled',
                'message' => $user->is_active ? 'Your company account is suspended.' : 'Your account has been disabled.',
            ]], 403);
        }

        // Tokens expire after 30 days; the user then logs in again
        $token = $user->createToken($data['device_name'], ['*'], now()->addDays(30));
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        Audit::log('api.login', $user, ['device' => $data['device_name']], companyId: $user->company_id, userId: $user->id);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => new UserResource($user->load('company')),
        ], 201);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('company'));
    }

    /** Deletes the token used for this request (log out this device). */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if (method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json(['message' => 'Logged out.']);
    }
}
