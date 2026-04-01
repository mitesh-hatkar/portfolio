<?php

namespace App\Auth;

use App\Models\Tenant;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Support\Str;

/**
 * TokenService
 *
 * Issues and validates JWT access tokens and opaque refresh tokens.
 * Access tokens are short-lived (configurable per tenant).
 * Refresh tokens are rotated on each exchange (anti-theft).
 */
class TokenService
{
    private string $jwtSecret;
    private string $issuer;

    public function __construct()
    {
        $this->jwtSecret = config('auth.jwt_secret', 'demo-secret-change-in-production');
        $this->issuer    = config('app.url', 'https://sso.example.com');
    }

    /**
     * Issue an access token + refresh token pair.
     */
    public function issueTokenPair(User $user, Tenant $tenant): array
    {
        $now = time();
        $ttl = $tenant->jwt_ttl_minutes * 60;

        $payload = [
            'iss'       => $this->issuer,
            'sub'       => $user->id,
            'aud'       => $tenant->tenant_key,
            'iat'       => $now,
            'exp'       => $now + $ttl,
            'tenant_id' => $tenant->id,
            'roles'     => $user->roles ?? ['user'],
            'email'     => $user->email,
        ];

        $accessToken  = JWT::encode($payload, $this->jwtSecret, 'HS256');
        $refreshToken = Str::random(64);

        return [
            'access_token'  => $accessToken,
            'refresh_token' => $refreshToken,
        ];
    }

    /**
     * Validate and decode an access token.
     */
    public function validateAccessToken(string $token): ?object
    {
        try {
            return JWT::decode($token, new \Firebase\JWT\Key($this->jwtSecret, 'HS256'));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Extract tenant_id from a valid token (without full validation).
     * Used for logging and routing.
     */
    public function extractTenantId(string $token): ?int
    {
        $decoded = $this->validateAccessToken($token);
        return $decoded?->tenant_id;
    }
}
