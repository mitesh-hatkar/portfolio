<?php

namespace App\Services;

use App\Events\OrderPlacedEvent;
use App\Jobs\KycCheckJob;
use App\Jobs\ManuscriptStorageJob;
use App\Models\Order;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * OrderService
 *
 * Core business logic for order lifecycle management.
 * Handles creation, add-on attachment, submission, and event dispatching.
 */
class OrderService
{
    public function __construct(
        private readonly PricingService $pricingService,
        private readonly FileStorageService $fileStorageService,
    ) {}

    /**
     * Create a new order in draft state.
     */
    public function create(
        int $userId,
        int $partnerId,
        string $serviceType,
        string $currency,
        UploadedFile $manuscript,
        array $metadata = [],
    ): Order {
        // Calculate base price for the service
        $basePrice = $this->pricingService->getBasePrice(
            partnerId:   $partnerId,
            serviceType: $serviceType,
            currency:    $currency,
        );

        // Upload manuscript to storage
        $storagePath = $this->fileStorageService->upload(
            file:  $manuscript,
            prefix: "manuscripts/{$userId}",
        );

        // Create the order record
        $order = Order::create([
            'order_ref'      => 'ORD-' . date('Y') . '-' . strtoupper(Str::random(8)),
            'user_id'        => $userId,
            'partner_id'     => $partnerId,
            'service_type'   => $serviceType,
            'currency'       => $currency,
            'base_price'     => $basePrice,
            'total_price'    => $basePrice,
            'discount'       => 0,
            'status'         => 'draft',
            'manuscript_path'=> $storagePath,
            'metadata'       => $metadata,
        ]);

        return $order;
    }

    /**
     * Attach evaluated add-ons to an order.
     */
    public function attachAddons(Order $order, array $pricedAddons): void
    {
        $addonTotal = 0;

        foreach ($pricedAddons as $addon) {
            $order->addons()->create([
                'addon_type'  => $addon['type'],
                'addon_tier'  => $addon['tier'] ?? null,
                'price'       => $addon['price'],
                'currency'    => $order->currency,
            ]);
            $addonTotal += $addon['price'];
        }

        $order->update([
            'total_price' => $order->base_price + $addonTotal - $order->discount,
        ]);
    }

    /**
     * Submit an order for processing.
     * Triggers async jobs for KYC check and manuscript storage setup.
     */
    public function submit(Order $order): Order
    {
        $order->update(['status' => 'pending_payment']);

        // Dispatch domain event
        event(new OrderPlacedEvent($order));

        // Async jobs
        dispatch(new ManuscriptStorageJob($order));

        // KYC check for first-time or high-value orders
        if ($this->requiresKycCheck($order)) {
            dispatch(new KycCheckJob($order));
        }

        return $order->fresh();
    }

    /**
     * Determine if an order requires KYC verification.
     */
    private function requiresKycCheck(Order $order): bool
    {
        $isFirstOrder = Order::where('user_id', $order->user_id)
            ->where('status', '!=', 'draft')
            ->where('id', '!=', $order->id)
            ->doesntExist();

        $isHighValue = $order->total_price >= config('kyc.high_value_threshold', 500);

        return $isFirstOrder || $isHighValue;
    }
}
