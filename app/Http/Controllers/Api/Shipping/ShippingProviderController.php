<?php

namespace App\Http\Controllers\Api\Shipping;

use App\Http\Controllers\Controller;
use App\Models\ShippingProvider;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Crypt;

class ShippingProviderController extends Controller
{
    /**
     * List all shipping providers
     */
    public function index(Request $request, $companyId): JsonResponse
    {
        $providers = ShippingProvider::where('company_id', $companyId)
            ->orderBy('name')
            ->get()
            ->map(function ($provider) {
                // Don't expose credentials
                $provider->makeHidden('credentials');
                $provider->has_credentials = !empty($provider->credentials);
                return $provider;
            });
        
        return response()->json($providers);
    }
    
    /**
     * Store a new shipping provider
     */
    public function store(Request $request, $companyId): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:100',
            'type' => 'required|in:courier,pickup,delivery,manual',
            'credentials' => 'nullable|array',
            'settings' => 'nullable|array',
            'is_active' => 'boolean',
        ]);
        
        // Check if provider already exists for this company
        $exists = ShippingProvider::where('company_id', $companyId)
            ->where('code', $validated['code'])
            ->exists();
            
        if ($exists) {
            return response()->json([
                'message' => 'Este proveedor ya está configurado'
            ], 422);
        }
        
        $validated['company_id'] = $companyId;
        
        $provider = ShippingProvider::create($validated);
        
        return response()->json([
            'message' => 'Proveedor de envío creado correctamente',
            'provider' => $provider->makeHidden('credentials')
        ], 201);
    }
    
    /**
     * Show a shipping provider
     */
    public function show(Request $request, $companyId, $providerId): JsonResponse
    {
        $provider = ShippingProvider::where('company_id', $companyId)
            ->findOrFail($providerId);
        
        // Don't expose full credentials, just indicate if they exist
        $providerData = $provider->toArray();
        unset($providerData['credentials']);
        $providerData['has_credentials'] = !empty($provider->credentials);
        
        // Show which credential fields are configured
        if (!empty($provider->credentials)) {
            $providerData['configured_credentials'] = array_keys($provider->credentials);
        }
        
        return response()->json($providerData);
    }
    
    /**
     * Update a shipping provider
     */
    public function update(Request $request, $companyId, $providerId): JsonResponse
    {
        $provider = ShippingProvider::where('company_id', $companyId)
            ->findOrFail($providerId);
        
        $validated = $request->validate([
            'name' => 'sometimes|string|max:100',
            'type' => 'sometimes|in:courier,pickup,delivery,manual',
            'credentials' => 'sometimes|nullable|array',
            'settings' => 'sometimes|nullable|array',
            'is_active' => 'sometimes|boolean',
        ]);
        
        $provider->update($validated);
        
        return response()->json([
            'message' => 'Proveedor actualizado correctamente',
            'provider' => $provider->fresh()->makeHidden('credentials')
        ]);
    }
    
    /**
     * Delete a shipping provider
     */
    public function destroy(Request $request, $companyId, $providerId): JsonResponse
    {
        $provider = ShippingProvider::where('company_id', $companyId)
            ->findOrFail($providerId);
        
        // Check if provider has shipments
        if ($provider->shipments()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un proveedor con envíos asociados'
            ], 422);
        }
        
        $provider->delete();
        
        return response()->json([
            'message' => 'Proveedor eliminado correctamente'
        ]);
    }
    
    /**
     * Toggle provider status
     */
    public function toggle(Request $request, $companyId, $providerId): JsonResponse
    {
        $provider = ShippingProvider::where('company_id', $companyId)
            ->findOrFail($providerId);
        
        $provider->update(['is_active' => !$provider->is_active]);
        
        return response()->json([
            'message' => $provider->is_active ? 'Proveedor activado' : 'Proveedor desactivado',
            'is_active' => $provider->is_active
        ]);
    }
    
    /**
     * Test connection with provider API
     */
    public function testConnection(Request $request, $companyId, $providerId): JsonResponse
    {
        $provider = ShippingProvider::where('company_id', $companyId)
            ->findOrFail($providerId);
        
        if (empty($provider->credentials)) {
            return response()->json([
                'success' => false,
                'message' => 'No hay credenciales configuradas'
            ], 422);
        }
        
        // TODO: Implement actual connection test based on provider code
        // For now, return a mock response
        $success = true;
        $message = 'Conexión exitosa con ' . $provider->name;
        
        switch ($provider->code) {
            case 'olva':
                // Test Olva API connection
                break;
            case 'shalom':
                // Test Shalom API connection
                break;
            case '99minutos':
                // Test 99 Minutos API connection
                break;
            case 'chazki':
                // Test Chazki API connection
                break;
            case 'manual':
                $message = 'Proveedor manual no requiere conexión';
                break;
        }
        
        return response()->json([
            'success' => $success,
            'message' => $message
        ]);
    }
}
