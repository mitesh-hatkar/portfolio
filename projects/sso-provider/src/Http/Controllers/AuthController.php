<?php

namespace App\Http\Controllers;

use App\Auth\TokenService;
use App\Models\AuditLog;
use App\Models\AuthSession;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * AuthController
 *
 * Handles authentication flows for the multi-tenant SSO provider.
 * All actions are tenant-scoped — the tenant is resolved from the request context.
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly TokenService $tokenService,
        private readonly TenantResolver $tenantResolver,
    ) {}

    /**
     * Login with email and password.
     *
     * POST /auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
            'tenant_key' => 'required|string',
        ]);

        $tenant = $this->tenantResolver->resolve($validated['tenant_key']);

        if (!$tenant || !$tenant->is_active) {
            return response()->json(['error' => 'Invalid tenant.'], 403);
        }

        // Check if password auth is allowed for this tenant
        if (!in_array('password', $tenant->auth_methods)) {
            return response()->json(['error' => 'Password auth not enabled for this tenant.'], 403);
        }

        $user = User::where('tenant_id', $tenant->id)
            ->where('email', $validated['email'])
            ->where('is_active', true)
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password_hash)) {
            AuditLog::record($tenant, null, 'login_failed', $request->ip(), [
                'email' => $validated['email'],
                'reason' => 'invalid_credentials',
            ]);
            return response()->json(['error' => 'Invalid credentials.'], 401);
        }

        // Issue tokens
        $tokens = $this->tokenService->issueTokenPair($user, $tenant);

        // Create session record
        AuthSession::create([
            'user_id'       => $user->id,
            'tenant_id'     => $tenant->id,
            'refresh_token' => hash('sha256', $tokens['refresh_token']),
            'ip_address'    => $request->ip(),
            'user_agent'    => $request->userAgent(),
            'expires_at'    => now()->addMinutes($tenant->jwt_ttl_minutes),
        ]);

        // Update last login
        $user->update(['last_login_at' => now()]);

        // Audit
        AuditLog::record($tenant, $user, 'login_success', $request->ip());

        return response()->json([
            'access_token'  => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'token_type'    => 'Bearer',
            'expires_in'    => $tenant->jwt_ttl_minutes * 60,
            'tenant'        => $tenant->tenant_key,
        ]);
    }

    /**
     * Refresh JWT using a refresh token.
     *
     * POST /auth/refresh
     */
    public function refresh(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'refresh_token' => 'required|string',
        ]);

        $hashedToken = hash('sha256', $validated['refresh_token']);

        $session = AuthSession::where('refresh_token', $hashedToken)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (!$session) {
            return response()->json(['error' => 'Invalid or expired refresh token.'], 401);
        }

        $user   = $session->user;
        $tenant = $session->tenant;

        // Rotate: revoke old session, issue new tokens
        $session->update(['revoked_at' => now()]);

        $tokens = $this->tokenService->issueTokenPair($user, $tenant);

        AuthSession::create([
            'user_id'       => $user->id,
            'tenant_id'     => $tenant->id,
            'refresh_token' => hash('sha256', $tokens['refresh_token']),
            'ip_address'    => $request->ip(),
            'user_agent'    => $request->userAgent(),
            'expires_at'    => now()->addMinutes($tenant->jwt_ttl_minutes),
        ]);

        AuditLog::record($tenant, $user, 'token_refreshed', $request->ip());

        return response()->json([
            'access_token'  => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'token_type'    => 'Bearer',
            'expires_in'    => $tenant->jwt_ttl_minutes * 60,
        ]);
    }

    /**
     * Logout — revoke the current session.
     *
     * POST /auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'refresh_token' => 'required|string',
        ]);

        $hashedToken = hash('sha256', $validated['refresh_token']);

        $session = AuthSession::where('refresh_token', $hashedToken)
            ->whereNull('revoked_at')
            ->first();

        if ($session) {
            $session->update(['revoked_at' => now()]);
            AuditLog::record($session->tenant, $session->user, 'logout', $request->ip());
        }

        return response()->json(['message' => 'Logged out successfully.']);
    }
}
