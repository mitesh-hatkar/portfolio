<?php

namespace PaymentEngine\Gateways;

use PaymentEngine\Models\AuthorizationResult;
use PaymentEngine\Models\CaptureResult;
use PaymentEngine\Models\Money;
use PaymentEngine\Models\PaymentRequest;
use PaymentEngine\Models\RefundResult;
use PaymentEngine\Models\VoidResult;

/**
 * StripeGateway
 *
 * Implements the PaymentGatewayContract for Stripe.
 * This is a demonstration adapter — in production, it would use the Stripe PHP SDK.
 */
class StripeGateway implements PaymentGatewayContract
{
    private string $apiKey;

    public function __construct()
    {
        $this->apiKey = config('payment.gateways.stripe.api_key', 'sk_test_demo');
    }

    public function authorize(PaymentRequest $request): AuthorizationResult
    {
        // In production: \Stripe\PaymentIntent::create([...])
        // Demo: simulate successful authorization
        return new AuthorizationResult(
            success:         true,
            authorizationId: 'pi_demo_' . uniqid(),
            gateway:         $this->identifier(),
            amount:          $request->amount,
            expiresAt:       now()->addDays(7),
            rawResponse:     ['status' => 'requires_capture'],
        );
    }

    public function capture(string $authorizationId, Money $amount): CaptureResult
    {
        // In production: \Stripe\PaymentIntent::retrieve($authorizationId)->capture()
        return new CaptureResult(
            success:       true,
            transactionId: $authorizationId,
            amount:        $amount,
            rawResponse:   ['status' => 'succeeded'],
        );
    }

    public function refund(string $transactionId, Money $amount): RefundResult
    {
        return new RefundResult(
            success:  true,
            refundId: 're_demo_' . uniqid(),
            amount:   $amount,
        );
    }

    public function void(string $authorizationId): VoidResult
    {
        return new VoidResult(
            success:  true,
            message:  'Authorization voided successfully.',
        );
    }

    public function supports(string $currency, string $country): bool
    {
        // Stripe supports most currencies globally
        return true;
    }

    public function identifier(): string
    {
        return 'stripe';
    }
}
