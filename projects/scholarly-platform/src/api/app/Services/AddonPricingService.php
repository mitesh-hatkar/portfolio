<?php

namespace App\Services;

use App\Models\AddonPricingRule;
use App\Models\Order;

/**
 * AddonPricingService
 *
 * Evaluates add-on availability and pricing based on partner configuration.
 * Partners can define custom add-on types, tiers, and pricing per currency.
 */
class AddonPricingService
{
    /**
     * Evaluate and price a list of requested add-ons for an order.
     *
     * @param Order $order
     * @param array $addons Array of ['type' => string, 'tier' => ?string]
     * @return array Priced add-ons with computed prices
     */
    public function evaluate(Order $order, array $addons): array
    {
        $partnerId = $order->partner_id;
        $currency  = $order->currency;

        return array_map(function (array $addon) use ($partnerId, $currency) {
            $rule = AddonPricingRule::where('partner_id', $partnerId)
                ->where('addon_type', $addon['type'])
                ->where('currency', $currency)
                ->where('is_active', true)
                ->when(isset($addon['tier']), function ($query) use ($addon) {
                    $query->where('tier', $addon['tier']);
                })
                ->firstOrFail();

            return [
                'type'  => $addon['type'],
                'tier'  => $addon['tier'] ?? $rule->default_tier,
                'price' => $this->computePrice($rule, $currency),
                'label' => $rule->display_label,
            ];
        }, $addons);
    }

    /**
     * Get all available add-ons for a specific partner and currency.
     */
    public function getAvailableAddons(int $partnerId, string $currency): array
    {
        return AddonPricingRule::where('partner_id', $partnerId)
            ->where('currency', $currency)
            ->where('is_active', true)
            ->get()
            ->groupBy('addon_type')
            ->map(function ($rules) {
                return [
                    'type'  => $rules->first()->addon_type,
                    'label' => $rules->first()->display_label,
                    'tiers' => $rules->map(fn ($r) => [
                        'tier'  => $r->tier,
                        'price' => $r->price,
                    ])->values()->toArray(),
                ];
            })
            ->values()
            ->toArray();
    }

    /**
     * Compute the effective price for a rule.
     * Supports flat pricing and percentage-based pricing.
     */
    private function computePrice(AddonPricingRule $rule, string $currency): float
    {
        if ($rule->pricing_model === 'percentage') {
            // Percentage-based pricing is computed at cart evaluation time
            // (requires base order price — handled in the cart evaluator)
            return $rule->price; // Stored as percentage value temporarily
        }

        // Flat price in the specified currency
        return round($rule->price, 2);
    }
}
