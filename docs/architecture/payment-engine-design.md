# Payment Engine — Technical Design Document

## 1. Overview

The Payment Engine is a Strategy-pattern based abstraction layer that orchestrates multi-gateway payment processing with pre-authorization, coupon stacking, and multi-currency support.

---

## 2. Class Diagram

```
PaymentGatewayContract (Interface)
├── StripeGateway implements PaymentGatewayContract
├── WorldpayGateway implements PaymentGatewayContract
├── DurianpayGateway implements PaymentGatewayContract
└── EbanxGateway implements PaymentGatewayContract

PaymentGatewayFactory
└── resolve(Order): PaymentGatewayContract

PaymentOrchestrator
├── initiate(Order, Cart): AuthorizationResult
├── capture(Order): CaptureResult
├── refund(Order, Money): RefundResult
└── void(Order): VoidResult

CouponRuleChain
├── evaluate(Cart, CouponCode): DiscountResult
└── Rules: [PartnerDiscount, CampaignCoupon, ReferralCoupon, VoucherCredit, LoyaltyReward]

ExchangeRateService
├── getRate(from: Currency, to: Currency): Decimal
└── refresh(): void  // Called by scheduler every 4 hours

InvoiceGenerator
├── generate(Order, Payment): Invoice
└── applyTaxRules(Order): TaxBreakdown
```

---

## 3. API Endpoints

### POST `/api/v1/payments/initiate`

Initiates payment (authorize or charge) for an order.

```json
// Request
{
  "order_id": "ORD-2026-00123",
  "payment_method": "card",
  "card_token": "tok_xxxx",       // From client-side tokenizer
  "coupon_code": "SPRING2026",    // Optional
  "pre_authorize": true           // If true, only holds funds
}

// Response 200
{
  "payment_id": "PAY-2026-A1B2C",
  "status": "authorized",
  "gateway": "stripe",
  "amount": { "value": 249.00, "currency": "USD" },
  "discount": { "coupon": "SPRING2026", "amount": 25.00 },
  "authorization_expires_at": "2026-04-10T15:30:00Z"
}
```

### POST `/api/v1/payments/{id}/capture`

Captures a previously authorized payment.

```json
// Request
{
  "amount": { "value": 249.00, "currency": "USD" }   // Can be <= authorized amount
}

// Response 200
{
  "payment_id": "PAY-2026-A1B2C",
  "status": "captured",
  "invoice_id": "INV-2026-00456"
}
```

### POST `/api/v1/payments/{id}/refund`

```json
// Request
{ "amount": { "value": 100.00, "currency": "USD" }, "reason": "customer_request" }

// Response 200
{ "refund_id": "REF-2026-X1Y2Z", "status": "refunded", "refunded_amount": 100.00 }
```

---

## 4. Database Schema

```sql
-- Payments table
CREATE TABLE payments (
    id              BIGINT PRIMARY KEY AUTO_INCREMENT,
    payment_ref     VARCHAR(64) NOT NULL UNIQUE,
    order_id        BIGINT NOT NULL,
    gateway         ENUM('stripe','worldpay','durianpay','ebanx') NOT NULL,
    status          ENUM('pending','authorized','captured','refunded','voided','failed') NOT NULL,
    amount_cents    BIGINT NOT NULL,
    currency        VARCHAR(3) NOT NULL,
    discount_cents  BIGINT NOT NULL DEFAULT 0,
    coupon_code     VARCHAR(64) NULL,
    gateway_txn_id  VARCHAR(255) NULL,
    auth_expires_at TIMESTAMP NULL,
    captured_at     TIMESTAMP NULL,
    metadata        JSON NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_order (order_id),
    INDEX idx_status (status),
    INDEX idx_gateway (gateway)
);

-- Coupons table
CREATE TABLE coupons (
    id              BIGINT PRIMARY KEY AUTO_INCREMENT,
    code            VARCHAR(64) NOT NULL UNIQUE,
    type            ENUM('campaign','referral','voucher','loyalty','partner') NOT NULL,
    discount_type   ENUM('percentage','fixed','credits') NOT NULL,
    discount_value  DECIMAL(10,2) NOT NULL,
    currency        VARCHAR(3) NULL,
    min_order_value DECIMAL(10,2) NULL,
    max_uses        INT NULL,
    used_count      INT NOT NULL DEFAULT 0,
    partner_id      BIGINT NULL,
    valid_from      TIMESTAMP NOT NULL,
    valid_until     TIMESTAMP NOT NULL,
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_code (code),
    INDEX idx_partner (partner_id)
);

-- Exchange rates cache
CREATE TABLE exchange_rates (
    id              BIGINT PRIMARY KEY AUTO_INCREMENT,
    base_currency   VARCHAR(3) NOT NULL,
    target_currency VARCHAR(3) NOT NULL,
    rate            DECIMAL(12,6) NOT NULL,
    markup_pct      DECIMAL(5,2) NOT NULL DEFAULT 0,
    fetched_at      TIMESTAMP NOT NULL,
    UNIQUE KEY uq_pair (base_currency, target_currency)
);
```

---

## 5. Gateway Resolution Logic

```
Order
  │
  ├─── Currency BRL? ──▶ EbanxGateway
  │
  ├─── Country ID? ──▶ DurianpayGateway
  │
  ├─── Partner prefers Worldpay? ──▶ WorldpayGateway
  │
  └─── Default ──▶ StripeGateway
```

Fallback: if the resolved gateway returns a hard failure (not a card decline), the engine attempts one retry with Stripe as universal fallback.

---

## 6. Coupon Rule Chain

Evaluation order matters. Higher-priority discounts are applied first and reduce the cart total:

```
┌───────────────────────────────────────────────┐
│ 1. PartnerDiscount      (negotiated contract) │
│    ↓ applies, reduces total                   │
│ 2. CampaignCoupon       (time-bounded code)   │
│    ↓ applies to remaining total               │
│ 3. ReferralCoupon       (single-use referral) │
│    ↓ applies to remaining total               │
│ 4. VoucherCredit        (balance from credit) │
│    ↓ applies to remaining total               │
│ 5. LoyaltyReward        (points conversion)   │
│                                               │
│ ── FLOOR: total cannot go below $0.50 ──      │
└───────────────────────────────────────────────┘
```

---

*Clean-room design document. No production credentials, gateway keys, or real financial data included.*
