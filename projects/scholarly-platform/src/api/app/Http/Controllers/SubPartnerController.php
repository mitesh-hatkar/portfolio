<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * SubPartnerController
 *
 * Manages sub-partner hierarchy: listing, registration, prospect pipeline.
 * Sub-partners inherit parent pricing config but can override at service level.
 */
class SubPartnerController extends Controller
{
    /**
     * List sub-partners for a given partner.
     *
     * GET /api/v1/partners/{partnerId}/subpartners
     */
    public function index(int $partnerId, Request $request): JsonResponse
    {
        $partner = Partner::findOrFail($partnerId);

        $subPartners = Partner::where('parent_partner_id', $partner->id)
            ->when($request->query('status'), function ($q, $status) {
                $q->where('tier', $status);
            })
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json([
            'status' => 'success',
            'data'   => $subPartners->map(fn ($sp) => [
                'id'            => $sp->id,
                'name'          => $sp->name,
                'code'          => $sp->code,
                'tier'          => $sp->tier,
                'is_active'     => $sp->is_active,
                'order_count'   => $sp->orders()->count(),
                'created_at'    => $sp->created_at->toIso8601String(),
            ]),
            'meta' => [
                'total'   => $subPartners->total(),
                'page'    => $subPartners->currentPage(),
            ],
        ]);
    }

    /**
     * Register a new sub-partner under a parent partner.
     *
     * POST /api/v1/partners/{partnerId}/subpartners
     */
    public function store(int $partnerId, Request $request): JsonResponse
    {
        $parent = Partner::findOrFail($partnerId);

        $validated = $request->validate([
            'name'    => 'required|string|max:255',
            'code'    => 'required|string|max:64|unique:partners,code',
            'tier'    => 'required|string|in:prospect,active,premium',
            'contact' => 'required|email',
        ]);

        $subPartner = Partner::create([
            'name'              => $validated['name'],
            'code'              => $validated['code'],
            'parent_partner_id' => $parent->id,
            'tier'              => $validated['tier'],
            'pricing_config'    => null, // Inherits from parent
            'branding'          => $parent->branding, // Clone parent branding
            'is_active'         => $validated['tier'] !== 'prospect',
        ]);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'id'     => $subPartner->id,
                'name'   => $subPartner->name,
                'code'   => $subPartner->code,
                'tier'   => $subPartner->tier,
                'parent' => $parent->name,
            ],
        ], 201);
    }

    /**
     * Promote a sub-partner from prospect to active.
     *
     * PATCH /api/v1/partners/{partnerId}/subpartners/{subId}/promote
     */
    public function promote(int $partnerId, int $subId): JsonResponse
    {
        $subPartner = Partner::where('id', $subId)
            ->where('parent_partner_id', $partnerId)
            ->where('tier', 'prospect')
            ->firstOrFail();

        $subPartner->update([
            'tier'      => 'active',
            'is_active' => true,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => "Sub-partner {$subPartner->name} promoted to active.",
        ]);
    }
}
