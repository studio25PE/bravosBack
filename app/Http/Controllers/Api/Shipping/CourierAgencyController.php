<?php

namespace App\Http\Controllers\Api\Shipping;

use App\Http\Controllers\Controller;
use App\Models\CourierAgency;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CourierAgencyController extends Controller
{
    /**
     * List all courier agencies
     */
    public function index(Request $request): JsonResponse
    {
        $company = $request->route('company');
        
        $query = CourierAgency::whereHas('provider', function ($q) use ($company) {
            $q->where('company_id', $company->id);
        })->with(['provider', 'district']);
        
        // Filter by provider
        if ($request->has('provider_id')) {
            $query->where('shipping_provider_id', $request->provider_id);
        }
        
        // Filter by district
        if ($request->has('district_id')) {
            $query->where('district_id', $request->district_id);
        }
        
        // Filter by active
        if ($request->has('active')) {
            $query->where('is_active', $request->boolean('active'));
        }
        
        // Search by name
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }
        
        $agencies = $query->orderBy('name')->get();
        
        return response()->json($agencies);
    }
    
    /**
     * Store a new courier agency
     */
    public function store(Request $request): JsonResponse
    {
        $company = $request->route('company');
        
        $validated = $request->validate([
            'shipping_provider_id' => 'required|exists:shipping_providers,id',
            'name' => 'required|string|max:200',
            'code' => 'nullable|string|max:50',
            'address' => 'required|string|max:500',
            'district_id' => 'required|string|size:6', // Ubigeo code
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'schedule' => 'nullable|array',
            'is_pickup_point' => 'boolean',
            'is_delivery_point' => 'boolean',
            'is_active' => 'boolean',
        ]);
        
        // Verify provider belongs to company
        $provider = \App\Models\ShippingProvider::where('company_id', $company->id)
            ->where('id', $validated['shipping_provider_id'])
            ->firstOrFail();
        
        $agency = CourierAgency::create($validated);
        
        return response()->json([
            'message' => 'Agencia creada correctamente',
            'agency' => $agency->load(['provider', 'district'])
        ], 201);
    }
    
    /**
     * Show a courier agency
     */
    public function show(Request $request, $companyId, $agencyId): JsonResponse
    {
        $agency = CourierAgency::whereHas('provider', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->with(['provider', 'district'])->findOrFail($agencyId);
        
        return response()->json($agency);
    }
    
    /**
     * Update a courier agency
     */
    public function update(Request $request, $companyId, $agencyId): JsonResponse
    {
        $agency = CourierAgency::whereHas('provider', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->findOrFail($agencyId);
        
        $validated = $request->validate([
            'name' => 'sometimes|string|max:200',
            'code' => 'sometimes|nullable|string|max:50',
            'address' => 'sometimes|string|max:500',
            'district_id' => 'sometimes|string|size:6',
            'latitude' => 'sometimes|nullable|numeric',
            'longitude' => 'sometimes|nullable|numeric',
            'phone' => 'sometimes|nullable|string|max:20',
            'email' => 'sometimes|nullable|email|max:100',
            'schedule' => 'sometimes|nullable|array',
            'is_pickup_point' => 'sometimes|boolean',
            'is_delivery_point' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ]);
        
        $agency->update($validated);
        
        return response()->json([
            'message' => 'Agencia actualizada correctamente',
            'agency' => $agency->fresh()->load(['provider', 'district'])
        ]);
    }
    
    /**
     * Delete a courier agency
     */
    public function destroy(Request $request, $companyId, $agencyId): JsonResponse
    {
        $agency = CourierAgency::whereHas('provider', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->findOrFail($agencyId);
        
        $agency->delete();
        
        return response()->json([
            'message' => 'Agencia eliminada correctamente'
        ]);
    }
    
    /**
     * Get agencies by provider
     */
    public function byProvider(Request $request, $companyId, $providerId): JsonResponse
    {
        $agencies = CourierAgency::whereHas('provider', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })
        ->where('shipping_provider_id', $providerId)
        ->where('is_active', true)
        ->with('district')
        ->orderBy('name')
        ->get();
        
        return response()->json($agencies);
    }
    
    /**
     * Get agencies by district
     */
    public function byDistrict(Request $request, $companyId, $districtId): JsonResponse
    {
        $agencies = CourierAgency::whereHas('provider', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })
        ->where('district_id', $districtId)
        ->where('is_active', true)
        ->with('provider')
        ->orderBy('name')
        ->get();
        
        return response()->json($agencies);
    }
}
