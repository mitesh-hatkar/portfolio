# Platform High-Level Design (HLD)

## System: Scholarly Services SaaS Platform

### Vision

A multi-tenant, multi-region SaaS platform that enables academic researchers to order manuscript editing, translation, and publication support services — with deep integration into publisher and institutional portals.

---

## Component Overview

```
                              ┌──────────────────────────────────────────┐
                              │              Client Layer                  │
                              │                                            │
                              │  Web SPA   Mobile App   Partner Portal     │
                              │  (Vue.js)  (iOS/Android) (Embedded SSO)   │
                              └────────────────────┬─────────────────────┘
                                                   │ HTTPS / REST
                                                   ▼
                         ┌─────────────────────────────────────────────┐
                         │                  API Gateway                  │
                         │         (Laravel — Rate limited, auth)        │
                         │                                               │
                         │  /orders  /payments  /users  /addons  /files  │
                         └──────────────────────┬──────────────────────┘
                                                │
               ┌────────────────────────────────┼───────────────────────────────┐
               │                                │                               │
               ▼                                ▼                               ▼
  ┌─────────────────────┐         ┌──────────────────────┐      ┌──────────────────────┐
  │   Order & Fulfilment │         │   Payment Engine      │      │  Identity & Auth      │
  │   Service            │         │                       │      │  (SSO Provider)       │
  │                      │         │  • Gateway Strategy   │      │                       │
  │  • Place Order       │         │  • Pre-Auth/Capture   │      │  • OAuth2 flows       │
  │  • KYC workflow      │◄────────│  • Coupon engine      │      │  • Tenant config      │
  │  • Add-on pricing    │         │  • Multi-currency     │      │  • JWT issuance       │
  │  • Sub-partner mgmt  │         │  • Invoice gen        │      │  • Domain allowlist   │
  │  • File lifecycle    │         │                       │      │                       │
  └──────────┬──────────┘         └──────────────────────┘      └──────────────────────┘
             │
             ▼
  ┌─────────────────────┐         ┌──────────────────────┐      ┌──────────────────────┐
  │   Data Layer         │         │   Async Processing    │      │  AI Services          │
  │                      │         │                       │      │                       │
  │  MySQL (RDS)         │         │  Kafka topic bus      │      │  Language Checker     │
  │  Redis (Cache/Queue) │◄────────│  Laravel Queue Workers│      │  Plagiarism Check     │
  │  S3 (File Storage)   │         │  Cron Jobs            │      │  AI Translation       │
  │  S3 Glacier (Archive)│         │  Dead Letter Queue    │      │  Journal Recommender  │
  └─────────────────────┘         └──────────────────────┘      └──────────────────────┘
```

---

## Data Flow: Place Order

```
1. Client sends POST /orders/place
2. API Gateway validates JWT, resolves tenant context
3. OrderController calls AddOnService.evaluateCart(items, partnerId)
4. AddOnService applies partner-specific pricing rules → returns priced cart
5. CouponService.apply(cart, couponCode) → evaluates coupon rule chain
6. PaymentGatewayFactory.resolve(order) → selects gateway
7. gateway.authorize(paymentDetails) → hold placed
8. Order saved to DB, status = PENDING_DELIVERY
9. OrderPlacedEvent published to Kafka
10. Workers pick up: NotificationWorker (email), KycWorker (if triggered), FileWorker (setup storage)
```

---

## Scaling Strategy

### Horizontal Pod Scaling (API tier)
- Laravel API runs as stateless containers (ECS / EC2 Auto Scaling)
- Sessions stored in Redis (not on disk)
- All file uploads go directly to S3 (API never touches large binary data)

### Database
- MySQL RDS Multi-AZ for orders/payments (write master + read replica for reports)
- Redis ElastiCache for hot data: session, exchange rates, config cache, rate-limit counters

### Async Processing
- Kafka for high-throughput order events (scale consumers independently)
- Laravel Queue (Redis-backed) for lower-volume tasks (email, PDF generation)
- Dead Letter Queue + alerting for failed jobs

### CDN & Edge
- Static assets served via CloudFront
- Lambda@Edge for geo-routing and personalisation (no origin hit for simple decisions)
- API responses cached at edge for read-heavy public endpoints (pricing, config)

---

## Security Architecture

| Layer | Mechanism |
|-------|-----------|
| Transport | TLS 1.3 everywhere |
| Authentication | JWT (short-lived) + Refresh Token (HttpOnly cookie) |
| Authorization | Role-based (RBAC) + Tenant-scope isolation |
| Input validation | Laravel Form Requests with strict typing |
| SQL injection | Eloquent ORM parameterization |
| XSS | CSP headers + Vue.js auto-escaping |
| CSRF | SameSite cookies + CSRF tokens for forms |
| Secrets | AWS Secrets Manager (never in env files in prod) |
| Audit | All sensitive mutations logged to append-only audit table |

---

## Multi-Region Deployment

```
     CloudFront (Global)
          │
     ┌────┴─────────────────────────────────────────────┐
     │         │            │             │              │
  ap-east    ap-south    eu-west    sa-east        us-east
 (Japan/KR) (IN/SG)    (EU/UK)    (Brazil)       (Global)
     │
  Regional VPC
  ├── API ECS Cluster
  ├── RDS Multi-AZ
  ├── Redis ElastiCache
  └── S3 Regional Bucket
```

Data residency: User PII and manuscript content stays in the region where it was created (GDPR, PDPA, LGPD compliance).

---

*Architecture is a clean-room re-design based on patterns observed in production. Not a copy of any system.*
