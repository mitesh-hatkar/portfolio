<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\AddonPricingService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * OrderController
 *
 * Handles order creation, retrieval, add-on management, and submission.
 * All pricing is resolved through the AddonPricingService based on partner context.
 */
class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly AddonPricingService $addonPricingService,
    ) {}

    /**
     * Create a new order.
     *
     * POST /api/v1/orders
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'service_type'  => 'required|string|in:editing,translation,publication_support',
            'partner_id'    => 'required|integer|exists:partners,id',
            'currency'      => 'required|string|size:3',
            'manuscript'    => 'required|file|mimes:pdf,docx,tex|max:51200',
            'metadata'      => 'nullable|array',
        ]);

        $order = $this->orderService->create(
            userId:      $request->user()->id,
            partnerId:   $validated['partner_id'],
            serviceType: $validated['service_type'],
            currency:    $validated['currency'],
            manuscript:  $request->file('manuscript'),
            metadata:    $validated['metadata'] ?? [],
        );

        return response()->json([
            'status' => 'success',
            'data'   => [
                'order_id'   => $order->order_ref,
                'status'     => $order->status,
                'base_price' => $order->base_price,
                'currency'   => $order->currency,
                'created_at' => $order->created_at->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * Get order details.
     *
     * GET /api/v1/orders/{id}
     */
    public function show(string $orderRef): JsonResponse
    {
        $order = Order::with(['items', 'addons', 'payments'])
            ->where('order_ref', $orderRef)
            ->firstOrFail();

        return response()->json([
            'status' => 'success',
            'data'   => $order->toDetailArray(),
        ]);
    }

    /**
     * Add add-ons to an existing order.
     *
     * POST /api/v1/orders/{id}/addons
     */
    public function addAddons(Request $request, string $orderRef): JsonResponse
    {
        $validated = $request->validate([
            'addons'        => 'required|array|min:1',
            'addons.*.type' => 'required|string',
            'addons.*.tier' => 'nullable|string',
        ]);

        $order = Order::where('order_ref', $orderRef)
            ->where('status', 'draft')
            ->firstOrFail();

        $pricedAddons = $this->addonPricingService->evaluate(
            order:  $order,
            addons: $validated['addons'],
        );

        $this->orderService->attachAddons($order, $pricedAddons);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'order_id'    => $order->order_ref,
                'addons'      => $pricedAddons,
                'total_price' => $order->fresh()->total_price,
            ],
        ]);
    }

    /**
     * Submit order for processing.
     *
     * POST /api/v1/orders/{id}/submit
     */
    public function submit(string $orderRef): JsonResponse
    {
        $order = Order::where('order_ref', $orderRef)
            ->where('status', 'draft')
            ->firstOrFail();

        $result = $this->orderService->submit($order);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'order_id' => $order->order_ref,
                'status'   => $result->status,
                'message'  => 'Order submitted for processing.',
            ],
        ]);
    }

    /**
     * List orders for the authenticated user.
     *
     * GET /api/v1/orders
     */
    public function index(Request $request): JsonResponse
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json([
            'status' => 'success',
            'data'   => $orders->items(),
            'meta'   => [
                'current_page' => $orders->currentPage(),
                'last_page'    => $orders->lastPage(),
                'total'        => $orders->total(),
            ],
        ]);
    }
}
