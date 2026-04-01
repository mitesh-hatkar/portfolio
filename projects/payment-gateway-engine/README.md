# Multi-Gateway Payment Engine

> A Strategy-pattern payment abstraction supporting 4+ gateways with pre-authorization, coupon orchestration, and multi-currency handling.

## Architecture

```
src/
  gateways/
    PaymentGatewayContract.php   — Interface all gateways implement
    StripeGateway.php            — Stripe adapter
    WorldpayGateway.php          — Worldpay adapter
    DurianpayGateway.php         — Durianpay (Indonesia) adapter
    EbanxGateway.php             — Ebanx (Brazil) adapter
  processors/
    PaymentGatewayFactory.php    — Resolves gateway per order context
    PaymentOrchestrator.php      — High-level payment flow controller
    CouponRuleChain.php          — Coupon stacking engine
    ExchangeRateService.php      — Multi-currency FX cache
  models/
    PaymentRequest.php           — Payment initiation value object
    AuthorizationResult.php      — Gateway auth response
    CouponRule.php               — Individual coupon rule
  tests/
    PaymentOrchestratorTest.php  — Integration tests
```

## Key Patterns

- **Strategy Pattern** — gateways are interchangeable; adding one never touches order logic
- **Factory** — `PaymentGatewayFactory` resolves the right gateway from order context (currency, country, partner preference)
- **Rule Chain** — Coupon rules evaluated in priority order with a price floor

## Running Tests

```bash
cd src
php vendor/bin/phpunit tests/
```

## Supported Gateways

| Gateway | Regions | Features |
|---------|---------|----------|
| Stripe | Global | Card, Pre-auth, Webhooks |
| Worldpay | UK/EU | Card, Invoice, 3DS |
| Durianpay | Indonesia | Local payments, Bank transfer |
| Ebanx | Brazil | Boleto, PIX, BRL cards |
