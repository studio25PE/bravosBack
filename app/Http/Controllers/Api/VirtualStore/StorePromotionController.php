<?php

namespace App\Http\Controllers\Api\VirtualStore;

use App\Http\Controllers\Controller;
use App\Models\StorePromotion;
use App\Models\VirtualStore;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StorePromotionController extends Controller
{
    /**
     * List promotions for the store.
     */
    public function index(Request $request): JsonResponse
    {
        $companyId = $request->route('company');
        
        $store = VirtualStore::where('company_id', $companyId)->first();
        
        if (!$store) {
            return response()->json(['data' => []]);
        }

        $query = StorePromotion::where('store_id', $store->id);

        if ($request->has('active_only') && $request->active_only) {
            $query->active();
        }

        $promotions = $query->orderBy('created_at', 'desc')->get();

        return response()->json(['data' => $promotions]);
    }

    /**
     * Create a new promotion.
     */
    public function store(Request $request): JsonResponse
    {
        $companyId = $request->route('company');
        
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'type' => 'required|in:percentage,fixed,bundle,flash,free_shipping',
            'value' => 'required|numeric|min:0',
            'min_purchase' => 'nullable|numeric|min:0',
            'badge_text' => 'nullable|string|max:50',
            'badge_color' => 'nullable|string|max:7',
            'applies_to' => 'required|in:all,category,products,brand',
            'category_ids' => 'nullable|array',
            'product_ids' => 'nullable|array',
            'brand_ids' => 'nullable|array',
            'coupon_code' => 'nullable|string|max:50',
            'usage_limit' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
        ]);

        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();

        // Uppercase coupon code
        if (isset($validated['coupon_code'])) {
            $validated['coupon_code'] = strtoupper($validated['coupon_code']);
        }

        $promotion = StorePromotion::create(array_merge($validated, [
            'store_id' => $store->id,
        ]));

        return response()->json([
            'data' => $promotion,
            'message' => 'Promotion created successfully'
        ], 201);
    }

    /**
     * Update a promotion.
     */
    public function update(Request $request, string $promotionId): JsonResponse
    {
        $companyId = $request->route('company');
        
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'type' => 'required|in:percentage,fixed,bundle,flash,free_shipping',
            'value' => 'required|numeric|min:0',
            'min_purchase' => 'nullable|numeric|min:0',
            'badge_text' => 'nullable|string|max:50',
            'badge_color' => 'nullable|string|max:7',
            'applies_to' => 'required|in:all,category,products,brand',
            'category_ids' => 'nullable|array',
            'product_ids' => 'nullable|array',
            'brand_ids' => 'nullable|array',
            'coupon_code' => 'nullable|string|max:50',
            'usage_limit' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
        ]);

        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();
        
        $promotion = StorePromotion::where('store_id', $store->id)->findOrFail($promotionId);

        // Uppercase coupon code
        if (isset($validated['coupon_code'])) {
            $validated['coupon_code'] = strtoupper($validated['coupon_code']);
        }

        $promotion->update($validated);

        return response()->json([
            'data' => $promotion,
            'message' => 'Promotion updated successfully'
        ]);
    }

    /**
     * Delete a promotion.
     */
    public function destroy(Request $request, string $promotionId): JsonResponse
    {
        $companyId = $request->route('company');
        
        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();
        
        $promotion = StorePromotion::where('store_id', $store->id)->findOrFail($promotionId);
        $promotion->delete();

        return response()->json([
            'message' => 'Promotion deleted successfully'
        ]);
    }

    /**
     * Validate a coupon code.
     */
    public function validateCoupon(Request $request): JsonResponse
    {
        $companyId = $request->route('company');
        
        $validated = $request->validate([
            'coupon_code' => 'required|string|max:50',
            'order_amount' => 'nullable|numeric|min:0',
        ]);

        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();
        
        $promotion = StorePromotion::where('store_id', $store->id)
            ->active()
            ->byCoupon($validated['coupon_code'])
            ->first();

        if (!$promotion) {
            return response()->json([
                'valid' => false,
                'message' => 'Coupon code not found or expired'
            ], 404);
        }

        $orderAmount = $validated['order_amount'] ?? 0;
        
        if (!$promotion->isValidForAmount($orderAmount)) {
            return response()->json([
                'valid' => false,
                'message' => "Minimum purchase of S/{$promotion->min_purchase} required"
            ], 400);
        }

        return response()->json([
            'valid' => true,
            'promotion' => $promotion,
            'discount' => $promotion->calculateDiscount($orderAmount),
        ]);
    }
}
