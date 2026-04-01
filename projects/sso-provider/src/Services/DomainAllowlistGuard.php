<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Http\Request;

/**
 * DomainAllowlistGuard
 *
 * Enforces domain and IP allowlisting per tenant.
 * Used as middleware to reject requests from unauthorized origins or IPs
 * before any authentication logic runs (defense in depth).
 */
class DomainAllowlistGuard
{
    /**
     * Check if the request origin domain is allowed for this tenant.
     */
    public function checkDomain(Request $request, Tenant $tenant): bool
    {
        $allowedDomains = $tenant->allowed_domains ?? [];

        if (empty($allowedDomains)) {
            return true; // No restriction if allowlist is empty
        }

        $origin = parse_url($request->header('Origin', ''), PHP_URL_HOST)
            ?? parse_url($request->header('Referer', ''), PHP_URL_HOST)
            ?? '';

        if (empty($origin)) {
            return false; // No origin header — reject
        }

        foreach ($allowedDomains as $allowedDomain) {
            if (str_ends_with($origin, $allowedDomain)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the request IP is in the tenant's allowed CIDR ranges.
     */
    public function checkIp(Request $request, Tenant $tenant): bool
    {
        $allowedIps = $tenant->allowed_ips ?? [];

        if (empty($allowedIps)) {
            return true; // No IP restriction
        }

        $clientIp = $request->ip();

        foreach ($allowedIps as $cidr) {
            if ($this->ipInCidr($clientIp, $cidr)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if both domain and IP are allowed.
     */
    public function checkAll(Request $request, Tenant $tenant): bool
    {
        return $this->checkDomain($request, $tenant)
            && $this->checkIp($request, $tenant);
    }

    /**
     * Check if an IP address falls within a CIDR range.
     */
    private function ipInCidr(string $ip, string $cidr): bool
    {
        if (!str_contains($cidr, '/')) {
            return $ip === $cidr;
        }

        [$subnet, $mask] = explode('/', $cidr, 2);
        $mask = (int) $mask;

        $ipLong     = ip2long($ip);
        $subnetLong = ip2long($subnet);

        if ($ipLong === false || $subnetLong === false) {
            return false;
        }

        $maskLong = -1 << (32 - $mask);

        return ($ipLong & $maskLong) === ($subnetLong & $maskLong);
    }
}
