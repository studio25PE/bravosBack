<?php

namespace App\Http\Controllers\Api\Shipping;

use App\Http\Controllers\Controller;
use App\Models\ShippingZone;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ShippingZoneController extends Controller
{
    /**
     * List all shipping zones
     */
    public function index(Request $request): JsonResponse
    {
        $company = $request->route('company');
        
        $zones = ShippingZone::where('company_id', $company->id)
            ->with(['rates', 'districts'])
            ->orderBy('name')
            ->get();
        
        return response()->json($zones);
    }
    
    /**
     * Store a new shipping zone
     */
    public function store(Request $request): JsonResponse
    {
        $company = $request->route('company');
        
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'type' => 'required|in:department,province,district,custom',
            'locations' => 'nullable|array', // For custom zones: array of ubigeo codes
            'is_active' => 'boolean',
        ]);
        
        $validated['company_id'] = $company->id;
        
        $zone = ShippingZone::create($validated);
        
        // Sync districts if provided
        if (!empty($validated['locations']) && $validated['type'] === 'district') {
            $zone->districts()->sync($validated['locations']);
        }
        
        return response()->json([
            'message' => 'Zona de envío creada correctamente',
            'zone' => $zone->load('districts')
        ], 201);
    }
    
    /**
     * Show a shipping zone
     */
    public function show(Request $request, $companyId, $zoneId): JsonResponse
    {
        $zone = ShippingZone::where('company_id', $companyId)
            ->with(['rates.provider', 'districts'])
            ->findOrFail($zoneId);
        
        return response()->json($zone);
    }
    
    /**
     * Update a shipping zone
     */
    public function update(Request $request, $companyId, $zoneId): JsonResponse
    {
        $zone = ShippingZone::where('company_id', $companyId)
            ->findOrFail($zoneId);
        
        $validated = $request->validate([
            'name' => 'sometimes|string|max:100',
            'description' => 'sometimes|nullable|string|max:500',
            'type' => 'sometimes|in:department,province,district,custom',
            'locations' => 'sometimes|nullable|array',
            'is_active' => 'sometimes|boolean',
        ]);
        
        $zone->update($validated);
        
        // Sync districts if provided
        if (isset($validated['locations']) && $zone->type === 'district') {
            $zone->districts()->sync($validated['locations']);
        }
        
        return response()->json([
            'message' => 'Zona actualizada correctamente',
            'zone' => $zone->fresh()->load('districts')
        ]);
    }
    
    /**
     * Delete a shipping zone
     */
    public function destroy(Request $request, $companyId, $zoneId): JsonResponse
    {
        $zone = ShippingZone::where('company_id', $companyId)
            ->findOrFail($zoneId);
        
        // Check if zone has rates
        if ($zone->rates()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar una zona con tarifas asociadas'
            ], 422);
        }
        
        $zone->districts()->detach();
        $zone->delete();
        
        return response()->json([
            'message' => 'Zona eliminada correctamente'
        ]);
    }
    
    /**
     * Sync districts to a zone
     */
    public function syncDistricts(Request $request, $companyId, $zoneId): JsonResponse
    {
        $zone = ShippingZone::where('company_id', $companyId)
            ->findOrFail($zoneId);
        
        $validated = $request->validate([
            'district_ids' => 'required|array',
            'district_ids.*' => 'string|size:6' // Ubigeo codes are 6 characters
        ]);
        
        $zone->districts()->sync($validated['district_ids']);
        
        return response()->json([
            'message' => 'Distritos actualizados correctamente',
            'zone' => $zone->fresh()->load('districts')
        ]);
    }
}
