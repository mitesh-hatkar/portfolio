# Case Study 01: Scaling a Multi-Service Academic Publishing Platform

## Overview

| | |
|---|---|
| **Domain** | Academic SaaS / B2B Services |
| **Scale** | Thousands of daily submissions, 15+ currencies, 5+ regions |
| **Stack** | PHP 8 / Laravel, MySQL, Redis, Kafka, Vue.js, AWS |
| **Role** | Senior Software Architect / Lead Backend Developer |

---

## 1. The Problem

A global academic services provider operated a monolithic PHP platform that had grown organically over 8 years. The system handled manuscript editing, translation, and submission services for researchers across Asia, Europe, and Latin America.

**Pain points driving the redesign:**

- **Monolithic coupling** — a change to pricing logic required regression testing across unrelated modules
- **Partner complexity** — 20+ enterprise partners (publishers, universities) each needed custom pricing, branding, and workflow rules baked into the core system
- **Payment fragmentation** — different regions demanded different payment gateways; adding a new one required core order flow changes  
- **File management burden** — manuscript files accumulated in storage indefinitely; there was no automated lifecycle or cleanup
- **Regional inflexibility** — Japan, Korea, China (WeChat), Brazil each had bespoke UI, pricing, and legal requirements hard-coded in the monolith

---

## 2. Solution Architecture

### Approach: Service-Layer Extraction (Strangler Fig)

Rather than a full rewrite, we applied the **Strangler Fig** pattern — extracting bounded services around the monolith while keeping the existing system operational.

```
┌─────────────────────────────────────────────────────────────────┐
│                        API Gateway (Laravel)                      │
│                                                                   │
│  ┌──────────────┐  ┌──────────────┐  ┌───────────────────────┐  │
│  │ Orders &      │  │  Payment      │  │ Partner / Sub-Partner │  │
│  │ Fulfillment   │  │  Engine       │  │ Management            │  │
│  │ Service       │  │               │  │                       │  │
│  └──────┬───────┘  └──────┬───────┘  └──────────┬────────────┘  │
│         │                 │                      │                │
│  ┌──────▼───────┐  ┌──────▼───────┐  ┌──────────▼────────────┐  │
│  │ MySQL (RDS)   │  │ Stripe /      │  │ Identity / SSO        │  │
│  │ Redis Cache   │  │ Worldpay /    │  │ (Separate Service)    │  │
│  │               │  │ Durianpay     │  │                       │  │
│  └───────────────┘  └──────────────┘  └───────────────────────┘  │
│                                                                   │
│  ┌──────────────────────────────────────────────────────────────┐ │
│  │         Kafka — Async Order Events & Notifications            │ │
│  └──────────────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────────────┘
```

### Key Design Decisions

**1. Add-on Pricing Engine**  
An `AddonPricingRule` entity stores partner-specific add-on definitions (type, price, currency, eligibility rules). The `AddonService` evaluates applicability at cart time — no hard-coded pricing.

**2. Sub-Partner Multi-Tenancy**  
A `SubPartner` model wraps the top-level partner concept. Sub-partners inherit parent pricing but can override service-level settings. Prospect pipeline feeds into the sub-partner onboarding flow.

**3. KYC Workflow**  
First-purchase or high-value orders trigger a lightweight KYC check: document upload → admin review queue → sentiment tagging → account upgrade. State machine driven with configurable rules per partner.

**4. File Lifecycle Automation**  
Manuscript files transition through states: `uploaded → in_review → delivered → archived → deleted`. A scheduled command evaluates all files against configurable age/state rules and dispatches deletion/archival jobs.

---

## 3. Impact

| Metric | Before | After |
|--------|--------|-------|
| Time to add a new payment gateway | 3–4 weeks | 4–5 days |
| Time to onboard a new partner | 2 weeks | 2–3 days |
| Manuscript file storage cost | Uncontrolled growth | 60% reduction via automated archival |
| Deploy frequency | Bi-weekly | Daily |
| KYC throughput | Manual, ~2 days | Automated queue, <4 hours |

---

## 4. Lessons Learned

- **Event sourcing for order state** would have simplified audit and replay — trade-off was team familiarity with the CRUD model.
- **Partner config as code** (JSON/YAML config per partner, versioned in Git) proved more maintainable than DB-only configuration.
- **Queue backpressure** needed explicit rate-limiting once Kafka was introduced — early queues had no consumer throttle.

---

## 5. Future Improvements

- Migrate to event sourcing for the order domain
- Introduce GraphQL federation layer for partner-specific API shapes
- Move add-on pricing engine to a dedicated microservice with its own DB
- Real-time partner dashboard on WebSocket / SSE

---

*No proprietary code or data is included. This case study is reconstructed from architectural patterns and problem definitions.*
