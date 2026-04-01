<?php

namespace PaymentEngine\Gateways;

use PaymentEngine\Models\AuthorizationResult;
use PaymentEngine\Models\CaptureResult;
use PaymentEngine\Models\Money;
use PaymentEngine\Models\PaymentRequest;
use PaymentEngine\Models\RefundResult;
use PaymentEngine\Models\VoidResult;

/**
 * PaymentGatewayContract
 *
 * All payment gateways implement this interface.
 * The contract defines the core payment operations: authorize, capture, refund, void.
 * Gateway selection is handled by PaymentGatewayFactory — the application code
 * never directly instantiates a specific gateway.
 */
interface PaymentGatewayContract
{
    /**
     * Authorize a payment (place a hold on funds without capturing).
     */
    public function authorize(PaymentRequest $request): AuthorizationResult;

    /**
     * Capture a previously authorized payment.
     */
    public function capture(string $authorizationId, Money $amount): CaptureResult;

    /**
     * Refund a captured payment (full or partial).
     */
    public function refund(string $transactionId, Money $amount): RefundResult;

    /**
     * Void a previously authorized (uncaptured) payment.
     */
    public function void(string $authorizationId): VoidResult;

    /**
     * Check if this gateway supports the given currency and country.
     */
    public function supports(string $currency, string $country): bool;

    /**
     * Get the gateway identifier.
     */
    public function identifier(): string;
}
