# Case Study 02: Multi-Gateway Payment Engine

## Overview

| | |
|---|---|
| **Domain** | Payment Processing / FinTech |
| **Gateways** | Stripe, Worldpay, Durianpay (Indonesia), Ebanx (Brazil) |
| **Patterns** | Strategy, Factory, Pre-Auth/Capture, Idempotency |
| **Role** | Architect + Lead Developer |

---

## 1. The Problem

The platform needed to process payments for researchers across 15+ countries. Each region had regulatory and preference constraints:

- **Indonesia** — local payment methods via Durianpay required
- **Brazil** — Ebanx mandatory for BRL transactions due to local regulations
- **UK/EU** — Worldpay preferred for corporate invoicing
- **Global** — Stripe for card payments everywhere else

The existing implementation had payment logic duplicated across controllers, each gateway with hard-coded credentials and ad-hoc retry logic. Adding a new gateway required touching the order flow directly.

---

## 2. The Pre-Authorization Challenge

Enterprise institutional clients (funded by grants, processed through institutional payment accounts) required a **pre-authorization hold** model:

1. Authorize a hold on the account at order time
2. Capture funds only after service delivery confirmation
3. Release the hold if the order is cancelled before delivery

This did not exist in the original system — payments were either captured immediately or failed.

---

## 3. Solution Design

### Gateway Abstraction Layer

```php
// Generic interface — all gateways implement this
interface PaymentGatewayContract {
    public function authorize(PaymentRequest $request): AuthorizationResult;
    public function capture(string $authorizationId, Money $amount): CaptureResult;
    public function refund(string $transactionId, Money $amount): RefundResult;
    public function void(string $authorizationId): VoidResult;
    public function supports(string $currency, string $country): bool;
}

// Factory resolves the right gateway per order context
class PaymentGatewayFactory {
    public function resolve(Order $order): PaymentGatewayContract {
        return match(true) {
            $order->currency === 'BRL'            => new EbanxGateway(),
            $order->country   === 'ID'            => new DurianpayGateway(),
            $order->partnerPreference() === 'wp'  => new WorldpayGateway(),
            default                               => new StripeGateway(),
        };
    }
}
```

### Pre-Authorization Flow

```
Client Checkout
     │
     ▼
PaymentController::initiate()
     │
     ├──▶ GatewayFactory::resolve(order)
     │
     ├──▶ gateway->authorize(request)   ← Hold placed, no money moved
     │         │
     │         ▼
     │    AuthRecord saved (id, gateway, status=AUTHORIZED)
     │
[... service delivery happens ...]
     │
     ▼
PaymentController::capture()           ← Triggered by delivery confirmation event
     │
     ├──▶ gateway->capture(authId, amount)
     │
     └──▶ InvoiceService::generate()
```

### Coupon & Voucher Stacking Engine

Coupons applied at cart time follow a **priority-evaluated rule chain**:

```
1. Partner-negotiated discount (highest priority, applied first)
2. Campaign coupon (time-bounded, usage-limited)
3. Referral coupon (single-use, per-user)
4. Voucher credit (redeemable balance from past credit)
5. Loyalty reward discount (from accumulated points)
```

Each rule is an evaluable `CouponRule` object. The engine accumulates discounts until cart minimum price floor is hit. No rule can push price below the floor.

---

## 4. Multi-Currency Handling

- Exchange rates fetched every 4 hours from a third-party FX API and cached in Redis
- All amounts stored in the **base currency (USD equivalent)** internally
- Display prices generated at render time using the cached rate + markup factor per region

---

## 5. Impact

| Metric | Before | After |
|--------|--------|-------|
| Adding a new payment gateway | ~3 weeks | 3–5 days |
| Pre-auth support | Not available | Fully functional |
| Payment failures (bad currency routing) | ~12% | <0.5% |
| Coupon stacking bugs | Frequent | Zero (formal rule chain) |
| Multi-currency accuracy | Ad-hoc | FX service + Redis cache |

---

## 6. Trade-Offs

- **Strategy over plugin architecture** — we considered a plugin-based runtime-resolved gateway registry, but Strategy + Factory was simpler and the team found it easier to test.
- **Synchronous capture** vs. **async** — pre-auth capture was made synchronous (blocking) for simplicity; a fully async approach with webhooks would be more resilient but required infrastructure investment deferred to v2.

---

*No proprietary gateway keys, account data, or credentials appear in this document or associated code.*
