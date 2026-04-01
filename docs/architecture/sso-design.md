# SSO Identity Provider — Architecture Document

## 1. Overview

A multi-tenant OAuth2 identity provider designed to support white-label enterprise partners — each with their own domain, branding, authentication rules, and user pool isolation.

---

## 2. High-Level Architecture

```
┌─────────────────────────────────────────────────────────┐
│                    Partner Web Portal                     │
│              (partner-brand.example.com)                  │
│                                                           │
│  "Login" → redirect to SSO with ?client_id=partner_abc   │
└──────────────────────────┬────────────────────────────────┘
                           │ OAuth2 Authorization Code Grant
                           ▼
┌─────────────────────────────────────────────────────────┐
│                   SSO Identity Provider                    │
│                                                           │
│  ┌──────────────────┐  ┌──────────────────┐              │
│  │ Tenant Resolver   │  │ Auth Method      │              │
│  │                   │  │ Selector         │              │
│  │ Reads client_id   │  │                  │              │
│  │ Loads config      │  │ Password         │              │
│  │ Checks allowlist  │  │ OTP (Phone)      │              │
│  └────────┬─────────┘  │ SAML (future)    │              │
│           │             └────────┬─────────┘              │
│           ▼                      ▼                        │
│  ┌─────────────────────────────────────────────┐         │
│  │           JWT Issuance & Session             │         │
│  │                                              │         │
│  │  • Access Token (short TTL: 15 min)         │         │
│  │  • Refresh Token (longer TTL: 8 hrs)        │         │
│  │  • Claims: user_id, tenant_id, roles        │         │
│  └──────────────────────┬──────────────────────┘         │
│                         │                                 │
│  ┌──────────────────────▼──────────────────────┐         │
│  │           Audit Logger                       │         │
│  │  (per-tenant, append-only)                   │         │
│  └──────────────────────────────────────────────┘         │
└─────────────────────────┬───────────────────────────────┘
                          │ JWT Bearer
                          ▼
┌─────────────────────────────────────────────────────────┐
│                  Main Services Platform                    │
│           (reads tenant_id from JWT claims)                │
└─────────────────────────────────────────────────────────┘
```

---

## 3. Database Schema

```sql
CREATE TABLE tenants (
    id              BIGINT PRIMARY KEY AUTO_INCREMENT,
    tenant_key      VARCHAR(64) NOT NULL UNIQUE,
    display_name    VARCHAR(255) NOT NULL,
    allowed_domains JSON NOT NULL,         -- ["partner.com", "portal.partner.com"]
    allowed_ips     JSON NULL,             -- ["203.0.113.0/24"]
    auth_methods    JSON NOT NULL,         -- ["password", "otp"]
    branding        JSON NOT NULL,         -- {"logo_url": "...", "color": "#003399"}
    jwt_ttl_minutes INT NOT NULL DEFAULT 480,
    require_phone   BOOLEAN NOT NULL DEFAULT FALSE,
    saml_config     JSON NULL,             -- Future: SAML SP metadata
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE users (
    id              BIGINT PRIMARY KEY AUTO_INCREMENT,
    tenant_id       BIGINT NOT NULL,
    email           VARCHAR(255) NOT NULL,
    password_hash   VARCHAR(255) NULL,     -- NULL if SAML/OTP-only
    phone           VARCHAR(20) NULL,
    phone_verified  BOOLEAN DEFAULT FALSE,
    roles           JSON NOT NULL DEFAULT '["user"]',
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    last_login_at   TIMESTAMP NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tenant_email (tenant_id, email),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id)
);

CREATE TABLE auth_sessions (
    id              BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id         BIGINT NOT NULL,
    tenant_id       BIGINT NOT NULL,
    refresh_token   VARCHAR(512) NOT NULL UNIQUE,
    ip_address      VARCHAR(45) NOT NULL,
    user_agent      TEXT NULL,
    expires_at      TIMESTAMP NOT NULL,
    revoked_at      TIMESTAMP NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_tenant (tenant_id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE audit_logs (
    id              BIGINT PRIMARY KEY AUTO_INCREMENT,
    tenant_id       BIGINT NOT NULL,
    user_id         BIGINT NULL,
    action          VARCHAR(64) NOT NULL,
    ip_address      VARCHAR(45) NOT NULL,
    metadata        JSON NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tenant_action (tenant_id, action),
    INDEX idx_created (created_at)
);
```

---

## 4. API Design

### POST `/auth/authorize`
Initiates OAuth2 Authorization Code flow. Returns redirect with `code`.

### POST `/auth/token`
Exchanges authorization code for JWT access + refresh tokens.

### POST `/auth/refresh`
Exchanges refresh token for new JWT pair. Invalidates previous refresh token (rotation).

### POST `/auth/logout`
Revokes the session (refresh token blacklisted).

### POST `/auth/otp/send`
Sends OTP to verified phone number for the given user.

### POST `/auth/otp/verify`
Verifies OTP and completes authentication.

### GET `/admin/tenants/{id}/audit`
Returns audit log for the specified tenant (admin-only).

---

## 5. Security Decisions

| Decision | Rationale |
|----------|-----------|
| JWT access tokens (not opaque) | Services can validate without calling back to SSO; lower latency |
| Refresh token rotation | Limits window of stolen token exploitation |
| Per-tenant user table isolation | Prevents cross-tenant email collisions; simplifies GDPR deletion |
| Domain allowlist at middleware level | Blocks requests before any auth logic runs; defense in depth |
| IP allowlist (optional per tenant) | Enterprise partners can lock access to VPN/office IPs |
| Audit log append-only | Compliance requirement; logs are never updated or deleted |

---

## 6. Scaling

- **Stateless verification** — JWT validation at each service (no SSO call on every request)
- **Redis** — refresh token store for fast blacklist checking
- **Horizontal** — SSO provider can run N instances behind a load balancer

---

*No real tenant keys, partner domains, or user credentials appear in this document.*
