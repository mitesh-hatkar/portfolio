# Case Study 03: White-Label SSO for Enterprise Partners

## Overview

| | |
|---|---|
| **Domain** | Identity & Access Management |
| **Pattern** | OAuth2 Authorization Code Flow, JWT, Per-Tenant Isolation |
| **Partners** | University research portals, Publisher platforms, Institutional accounts |
| **Role** | Architect + Lead Developer |

---

## 1. The Problem

Enterprise partners needed to embed the academic services platform inside their own brand portals — students/researchers should sign in with **their institutional credentials** and land directly in the services app without re-registration.

Challenges:

- Each partner had its own domain, user pool, and authentication rules
- Some partners used SAML-based IdPs (university AD); others required phone/OTP
- Session state had to be shared across subdomains without exposing internal JWTs
- Certain partners (e.g. Wiley/WKH) needed strict IP/domain allowlisting
- Audit logs had to be per-tenant

---

## 2. Architecture

```
┌──────────────────────────────────────────────┐
│              Enterprise Partner Portal        │
│         (partner.wiley.com / uni-portal)      │
│                                               │
│  ┌───────────────────────────────────────┐   │
│  │   Embedded Service Widget (iframe/SDK) │   │
│  │   OR Deep-link SSO handoff            │   │
│  └────────────────┬──────────────────────┘   │
└───────────────────│──────────────────────────┘
                    │
                    ▼  OAuth2 Authorization Code
        ┌───────────────────────────────┐
        │       SSO Identity Provider   │
        │                               │
        │  • Tenant config resolver     │
        │  • Domain allowlist check     │
        │  • Auth method selector       │
        │    (password / OTP / SAML)    │
        │  • JWT issuance               │
        │  • Audit logger               │
        └──────────────┬────────────────┘
                       │
                       ▼  JWT Bearer Token
        ┌──────────────────────────────────────┐
        │          Main Services Platform       │
        │  (partner-scoped session context)     │
        └──────────────────────────────────────┘
```

### Tenant Configuration Model

Each enterprise partner has a `Tenant` record:

```json
{
  "tenant_id": "partner_abc",
  "allowed_domains": ["abc.edu", "portal.abc.com"],
  "allowed_ips": ["203.0.113.0/24"],
  "auth_methods": ["password", "otp"],
  "branding": { "logo_url": "...", "primary_color": "#003399" },
  "jwt_ttl_minutes": 480,
  "require_phone_verification": true,
  "saml_enabled": false,
  "default_locale": "en"
}
```

### Phase 1: WKH Partner Integration

The first enterprise integration was a global publisher's portal. Requirements:
- Server-side domain + IP allowlisting (before any auth attempt)
- Phone-number removal from user profile (publisher's data minimisation policy)
- Separate session namespace to avoid cross-contamination with direct users

Steps taken:
1. Added `TenantMiddleware` — resolves tenant from subdomain/header, aborts 403 if IP not in allowlist
2. Created per-tenant user attribute masks — `phone` hidden from API responses for WKH context
3. JWT payload includes `tenant_id` claim; downstream services honour partner context in responses

---

## 3. Domain Allowlist Enforcement

```php
class TenantDomainGuard {
    public function check(Request $request, Tenant $tenant): bool {
        $origin = parse_url($request->header('Origin'), PHP_URL_HOST)
            ?? $request->header('Referer');

        return collect($tenant->allowed_domains)
            ->contains(fn($domain) => str_ends_with($origin, $domain));
    }
}
```

IP allowlist checked as a separate middleware layer — request rejected before routing if IP is not in the CIDR range.

---

## 4. Session Federation Across Subdomains

JWTs are issued as `HttpOnly, SameSite=None, Secure` cookies on the root domain. Subdomain apps read the same cookie without re-authentication. Cookie refresh handled by a `/auth/refresh` endpoint that validates the current JWT and issues a new one with extended TTL.

---

## 5. Impact

| Metric | Before | After |
|--------|--------|-------|
| Time to onboard new SSO partner | 6 weeks | 1.5 weeks |
| Session-related login support tickets | High (cross-contamination) | Near zero |
| Auth method flexibility | Single (password only) | Password, OTP, extensible to SAML |
| Audit coverage | None per partner | Full per-tenant audit trail |

---

## 6. Future: SAML Federation

Next phase would implement SAML 2.0 SP-initiated flow using a PHP SAML library for partners whose identity is managed in university Active Directory / Azure AD — removing the need for the SSO system to manage credentials at all for those tenants.

---

*No real partner credentials, user data, or domain names from production systems are included.*
