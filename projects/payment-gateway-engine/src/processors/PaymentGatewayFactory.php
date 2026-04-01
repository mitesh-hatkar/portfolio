<?php

namespace PaymentEngine\Processors;

use PaymentEngine\Gateways\DurianpayGateway;
use PaymentEngine\Gateways\EbanxGateway;
use PaymentEngine\Gateways\PaymentGatewayContract;
use PaymentEngine\Gateways\StripeGateway;
use PaymentEngine\Gateways\WorldpayGateway;
use RuntimeException;

/**
 * PaymentGatewayFactory
 *
 * Resolves the correct payment gateway based on order context:
 * currency, country, and partner preferences.
 *
 * Resolution priority:
 * 1. Currency BRL → Ebanx (Brazil regulatory requirement)
 * 2. Country ID  → Durianpay (Indonesia local payments)
 * 3. Partner preference → Worldpay (if configured)
 * 4. Default → Stripe (global fallback)
 */
class PaymentGatewayFactory
{
    /**
     * Resolve the appropriate gateway for the given order context.
     */
    public function resolve(OrderContext $context): PaymentGatewayContract
    {
        // Rule 1: Brazilian Real requires Ebanx
        if ($context->currency === 'BRL') {
            return new EbanxGateway();
        }

        // Rule 2: Indonesia requires Durianpay for local methods
        if ($context->country === 'ID') {
            return new DurianpayGateway();
        }

        // Rule 3: Partner preference for Worldpay
        if ($context->partnerGatewayPreference === 'worldpay') {
            return new WorldpayGateway();
        }

        // Rule 4: Default to Stripe
        return new StripeGateway();
    }

    /**
     * Get a specific gateway by identifier (for captures, refunds on existing payments).
     */
    public function getByIdentifier(string $identifier): PaymentGatewayContract
    {
        return match ($identifier) {
            'stripe'     => new StripeGateway(),
            'worldpay'   => new WorldpayGateway(),
            'durianpay'  => new DurianpayGateway(),
            'ebanx'      => new EbanxGateway(),
            default      => throw new RuntimeException("Unknown gateway: {$identifier}"),
        };
    }
}

/**
 * OrderContext — Value object carrying payment resolution context.
 */
class OrderContext
{
    public function __construct(
        public readonly string $currency,
        public readonly string $country,
        public readonly ?string $partnerGatewayPreference = null,
    ) {}

    public static function fromOrder(object $order): self
    {
        return new self(
            currency: $order->currency,
            country:  $order->country ?? 'US',
            partnerGatewayPreference: $order->partner?->gateway_preference,
        );
    }
}
