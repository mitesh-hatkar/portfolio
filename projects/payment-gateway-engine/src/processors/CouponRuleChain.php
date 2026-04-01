<?php

namespace PaymentEngine\Processors;

use PaymentEngine\Models\CouponRule;
use PaymentEngine\Models\DiscountResult;

/**
 * CouponRuleChain
 *
 * Evaluates coupon/voucher applicability in priority order.
 * Higher-priority discounts apply first, reducing the effective total.
 * A configurable price floor prevents the total from going below minimum.
 */
class CouponRuleChain
{
    /** @var CouponRule[] */
    private array $rules;

    private float $priceFloor = 0.50;

    public function __construct(array $rules = [])
    {
        // Default rule chain sorted by priority
        $this->rules = $rules ?: [
            new CouponRule('partner_discount', 1),
            new CouponRule('campaign_coupon',  2),
            new CouponRule('referral_coupon',  3),
            new CouponRule('voucher_credit',   4),
            new CouponRule('loyalty_reward',   5),
        ];
    }

    /**
     * Evaluate a coupon code against the rule chain.
     * Returns the computed discount, or null if the coupon is invalid.
     */
    public function evaluate(object $order, string $couponCode): ?DiscountResult
    {
        $coupon = $this->findCoupon($couponCode);

        if (!$coupon) {
            return null;
        }

        // Validate coupon
        if (!$this->isValid($coupon, $order)) {
            return null;
        }

        // Compute discount amount
        $discountAmount = $this->computeDiscount($coupon, $order->total_price);

        // Enforce price floor
        $maxDiscount = $order->total_price - $this->priceFloor;
        $discountAmount = min($discountAmount, $maxDiscount);

        return new DiscountResult(
            couponCode: $couponCode,
            type:       $coupon['type'],
            amount:     round($discountAmount, 2),
        );
    }

    /**
     * Look up a coupon by code (demo implementation).
     */
    private function findCoupon(string $code): ?array
    {
        // In production: query the coupons table
        $demoCoupons = [
            'SPRING2026' => [
                'type' => 'campaign_coupon', 'discount_type' => 'percentage',
                'discount_value' => 10, 'min_order' => 50, 'max_uses' => 1000,
                'used_count' => 42, 'partner_id' => null,
                'valid_from' => '2026-03-01', 'valid_until' => '2026-06-30',
            ],
            'REFER50' => [
                'type' => 'referral_coupon', 'discount_type' => 'fixed',
                'discount_value' => 50, 'min_order' => 100, 'max_uses' => 1,
                'used_count' => 0, 'partner_id' => null,
                'valid_from' => '2026-01-01', 'valid_until' => '2026-12-31',
            ],
        ];

        return $demoCoupons[$code] ?? null;
    }

    /**
     * Validate coupon constraints.
     */
    private function isValid(array $coupon, object $order): bool
    {
        $now = date('Y-m-d');

        // Date validity
        if ($now < $coupon['valid_from'] || $now > $coupon['valid_until']) {
            return false;
        }

        // Usage limit
        if ($coupon['max_uses'] !== null && $coupon['used_count'] >= $coupon['max_uses']) {
            return false;
        }

        // Minimum order value
        if ($coupon['min_order'] !== null && $order->total_price < $coupon['min_order']) {
            return false;
        }

        // Partner restriction
        if ($coupon['partner_id'] !== null && $order->partner_id !== $coupon['partner_id']) {
            return false;
        }

        return true;
    }

    /**
     * Compute the raw discount amount.
     */
    private function computeDiscount(array $coupon, float $orderTotal): float
    {
        return match ($coupon['discount_type']) {
            'percentage' => $orderTotal * ($coupon['discount_value'] / 100),
            'fixed'      => $coupon['discount_value'],
            'credits'    => min($coupon['discount_value'], $orderTotal),
            default      => 0,
        };
    }
}
