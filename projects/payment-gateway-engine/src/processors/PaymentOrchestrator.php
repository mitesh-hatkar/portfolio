<?php

namespace PaymentEngine\Processors;

use PaymentEngine\Gateways\PaymentGatewayContract;
use PaymentEngine\Models\AuthorizationResult;
use PaymentEngine\Models\CaptureResult;
use PaymentEngine\Models\Money;
use PaymentEngine\Models\PaymentRequest;
use PaymentEngine\Models\RefundResult;

/**
 * PaymentOrchestrator
 *
 * High-level payment flow controller. Coordinates gateway resolution,
 * coupon application, and the authorize/capture/refund lifecycle.
 */
class PaymentOrchestrator
{
    public function __construct(
        private readonly PaymentGatewayFactory $gatewayFactory,
        private readonly CouponRuleChain $couponChain,
        private readonly ExchangeRateService $exchangeRateService,
    ) {}

    /**
     * Initiate a payment: apply coupons, resolve gateway, authorize.
     */
    public function initiate(
        object $order,
        string $paymentToken,
        ?string $couponCode = null,
        bool $preAuthorize = false,
    ): array {
        // 1. Calculate effective amount (apply coupons)
        $amount = new Money($order->total_price, $order->currency);

        $discount = null;
        if ($couponCode) {
            $discount = $this->couponChain->evaluate($order, $couponCode);
            if ($discount) {
                $discountedValue = max(
                    $amount->value - $discount->amount,
                    0.50 // Price floor
                );
                $amount = new Money($discountedValue, $amount->currency);
            }
        }

        // 2. Resolve gateway
        $context = OrderContext::fromOrder($order);
        $gateway = $this->gatewayFactory->resolve($context);

        // 3. Build payment request
        $request = new PaymentRequest(
            amount:       $amount,
            token:        $paymentToken,
            orderId:      $order->id,
            preAuthorize: $preAuthorize,
            metadata:     ['order_ref' => $order->order_ref ?? null],
        );

        // 4. Authorize
        $result = $gateway->authorize($request);

        return [
            'authorization' => $result,
            'gateway'       => $gateway->identifier(),
            'amount'        => $amount,
            'discount'      => $discount,
        ];
    }

    /**
     * Capture a previously authorized payment.
     */
    public function capture(string $gatewayId, string $authorizationId, Money $amount): CaptureResult
    {
        $gateway = $this->gatewayFactory->getByIdentifier($gatewayId);
        return $gateway->capture($authorizationId, $amount);
    }

    /**
     * Refund a captured payment.
     */
    public function refund(string $gatewayId, string $transactionId, Money $amount): RefundResult
    {
        $gateway = $this->gatewayFactory->getByIdentifier($gatewayId);
        return $gateway->refund($transactionId, $amount);
    }
}
