<?php

namespace App\Http\Controllers\Api\Shipping;

use App\Http\Controllers\Controller;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\ShippingProvider;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ShippingRateController extends Controller
{
    /**
     * List all shipping rates
     */
    public function index(Request $request): JsonResponse
    {
        $company = $request->route('company');
        
        $query = ShippingRate::whereHas('zone', function ($q) use ($company) {
            $q->where('company_id', $company->id);
        })->with(['zone', 'provider']);
        
        // Filter by zone
        if ($request->has('zone_id')) {
            $query->where('shipping_zone_id', $request->zone_id);
        }
        
        // Filter by provider
        if ($request->has('provider_id')) {
            $query->where('shipping_provider_id', $request->provider_id);
        }
        
        $rates = $query->orderBy('min_weight')->get();
        
        return response()->json($rates);
    }
    
    /**
     * Store a new shipping rate
     */
    public function store(Request $request): JsonResponse
    {
        $company = $request->route('company');
        
        $validated = $request->validate([
            'shipping_zone_id' => 'required|exists:shipping_zones,id',
            'shipping_provider_id' => 'required|exists:shipping_providers,id',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'min_weight' => 'nullable|numeric|min:0',
            'max_weight' => 'nullable|numeric|min:0',
            'min_amount' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'free_shipping_threshold' => 'nullable|numeric|min:0',
            'estimated_days_min' => 'nullable|integer|min:0',
            'estimated_days_max' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);
        
        // Verify zone belongs to company
        $zone = ShippingZone::where('company_id', $company->id)
            ->where('id', $validated['shipping_zone_id'])
            ->firstOrFail();
        
        // Verify provider belongs to company
        $provider = ShippingProvider::where('company_id', $company->id)
            ->where('id', $validated['shipping_provider_id'])
            ->firstOrFail();
        
        $rate = ShippingRate::create($validated);
        
        return response()->json([
            'message' => 'Tarifa de envío creada correctamente',
            'rate' => $rate->load(['zone', 'provider'])
        ], 201);
    }
    
    /**
     * Show a shipping rate
     */
    public function show(Request $request, $companyId, $rateId): JsonResponse
    {
        $rate = ShippingRate::whereHas('zone', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->with(['zone', 'provider'])->findOrFail($rateId);
        
        return response()->json($rate);
    }
    
    /**
     * Update a shipping rate
     */
    public function update(Request $request, $companyId, $rateId): JsonResponse
    {
        $rate = ShippingRate::whereHas('zone', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->findOrFail($rateId);
        
        $validated = $request->validate([
            'name' => 'sometimes|string|max:100',
            'description' => 'sometimes|nullable|string|max:500',
            'min_weight' => 'sometimes|nullable|numeric|min:0',
            'max_weight' => 'sometimes|nullable|numeric|min:0',
            'min_amount' => 'sometimes|nullable|numeric|min:0',
            'max_amount' => 'sometimes|nullable|numeric|min:0',
            'price' => 'sometimes|numeric|min:0',
            'free_shipping_threshold' => 'sometimes|nullable|numeric|min:0',
            'estimated_days_min' => 'sometimes|nullable|integer|min:0',
            'estimated_days_max' => 'sometimes|nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);
        
        $rate->update($validated);
        
        return response()->json([
            'message' => 'Tarifa actualizada correctamente',
            'rate' => $rate->fresh()->load(['zone', 'provider'])
        ]);
    }
    
    /**
     * Delete a shipping rate
     */
    public function destroy(Request $request, $companyId, $rateId): JsonResponse
    {
        $rate = ShippingRate::whereHas('zone', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->findOrFail($rateId);
        
        $rate->delete();
        
        return response()->json([
            'message' => 'Tarifa eliminada correctamente'
        ]);
    }
    
    /**
     * Calculate shipping rate for an order
     */
    public function calculate(Request $request): JsonResponse
    {
        $company = $request->route('company');
        
        $validated = $request->validate([
            'district_id' => 'required|string|size:6', // Ubigeo code
            'weight' => 'nullable|numeric|min:0',
            'amount' => 'required|numeric|min:0',
        ]);
        
        // Find zones that include this district
        $zones = ShippingZone::where('company_id', $company->id)
            ->where('is_active', true)
            ->whereHas('districts', function ($q) use ($validated) {
                $q->where('ubigeo', $validated['district_id']);
            })
            ->with(['rates' => function ($q) use ($validated) {
                $q->where('is_active', true)
                  ->with('provider')
                  ->orderBy('price');
            }])
            ->get();
        
        $availableRates = [];
        
        foreach ($zones as $zone) {
            foreach ($zone->rates as $rate) {
                // Check weight constraints
                if ($rate->min_weight && $validated['weight'] < $rate->min_weight) {
                    continue;
                }
                if ($rate->max_weight && $validated['weight'] > $rate->max_weight) {
                    continue;
                }
                
                // Check amount constraints
                if ($rate->min_amount && $validated['amount'] < $rate->min_amount) {
                    continue;
                }
                if ($rate->max_amount && $validated['amount'] > $rate->max_amount) {
                    continue;
                }
                
                // Calculate final price (free shipping if threshold met)
                $finalPrice = $rate->price;
                $isFreeShipping = false;
                
                if ($rate->free_shipping_threshold && $validated['amount'] >= $rate->free_shipping_threshold) {
                    $finalPrice = 0;
                    $isFreeShipping = true;
                }
                
                $availableRates[] = [
                    'rate_id' => $rate->id,
                    'zone_id' => $zone->id,
                    'zone_name' => $zone->name,
                    'provider_id' => $rate->provider->id,
                    'provider_name' => $rate->provider->name,
                    'provider_code' => $rate->provider->code,
                    'rate_name' => $rate->name,
                    'base_price' => $rate->price,
                    'final_price' => $finalPrice,
                    'is_free_shipping' => $isFreeShipping,
                    'estimated_days_min' => $rate->estimated_days_min,
                    'estimated_days_max' => $rate->estimated_days_max,
                ];
            }
        }
        
        // Sort by final price
        usort($availableRates, fn($a, $b) => $a['final_price'] <=> $b['final_price']);
        
        return response()->json([
            'rates' => $availableRates,
            'count' => count($availableRates)
        ]);
    }
}
