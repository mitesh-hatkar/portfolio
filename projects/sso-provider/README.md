# White-Label SSO Identity Provider

> An OAuth2-based SSO system with per-tenant domain isolation, JWT session management, OTP auth, and audit logging. Designed for enterprise white-label partner integration.

## Architecture

```
src/
  Auth/
    TokenService.php           — JWT issuance and validation
    OtpService.php             — OTP generation and verification
  Models/
    Tenant.php                 — Multi-tenant configuration
    User.php                   — Per-tenant user model
    AuthSession.php            — Session tracking
    AuditLog.php               — Append-only audit log
  Services/
    TenantResolver.php         — Resolves tenant from request context
    DomainAllowlistGuard.php   — Domain/IP enforcement
  Http/Controllers/
    AuthController.php         — Login, token exchange, refresh, logout
    OtpController.php          — OTP send + verify
    TenantAdminController.php  — Tenant management (admin)
```

## Key Features

1. **Per-tenant user isolation** — users are namespaced by tenant_id
2. **Domain allowlisting** — requests rejected at middleware level if origin not in tenant's allowed list
3. **IP allowlisting** — optional CIDR-based IP restriction per tenant
4. **JWT + Refresh Token rotation** — stateless auth with token rotation for security
5. **OTP (phone/SMS)** — phone-based auth for mobile-first markets
6. **Audit logging** — append-only per-tenant event log

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/auth/login` | Email/password login |
| POST | `/auth/token` | Exchange auth code for JWT |
| POST | `/auth/refresh` | Refresh JWT using refresh token |
| POST | `/auth/logout` | Revoke session |
| POST | `/auth/otp/send` | Send OTP to phone |
| POST | `/auth/otp/verify` | Verify OTP code |
| GET | `/admin/tenants` | List tenants (admin) |
| POST | `/admin/tenants` | Create tenant (admin) |

## Running

```bash
cd src
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8002
```
