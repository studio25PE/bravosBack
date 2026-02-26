<?php

namespace App\Http\Controllers\Api\VirtualStore;

use App\Http\Controllers\Controller;
use App\Models\StoreCustomer;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StoreCustomerController extends Controller
{
    /**
     * List all store customers
     */
    public function index(Request $request): JsonResponse
    {
        $company = $request->route('company');
        $companyId = $company instanceof \App\Models\Company ? $company->id : $company;
        
        $query = StoreCustomer::where('company_id', $companyId);
        
        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }
        
        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        
        // Filter by verified
        if ($request->has('verified')) {
            $query->where('email_verified', $request->boolean('verified'));
        }
        
        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        
        $customers = $query->withCount('orders')
                          ->withSum('orders as total_spent', 'total')
                          ->paginate($request->get('per_page', 15));
        
        return response()->json($customers);
    }
    
    /**
     * Get single customer details
     */
    public function show(Request $request, $companyId, $customerId): JsonResponse
    {
        $customer = StoreCustomer::where('company_id', $companyId)
            ->with(['orders' => function ($query) {
                $query->latest()->limit(10);
            }])
            ->withCount('orders')
            ->withSum('orders as total_spent', 'total')
            ->findOrFail($customerId);
        
        return response()->json($customer);
    }
    
    /**
     * Get customer orders
     */
    public function orders(Request $request, $companyId, $customerId): JsonResponse
    {
        $customer = StoreCustomer::where('company_id', $companyId)->findOrFail($customerId);
        
        $orders = $customer->orders()
            ->with('items.product')
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));
        
        return response()->json($orders);
    }
    
    /**
     * Update customer
     */
    public function update(Request $request, $companyId, $customerId): JsonResponse
    {
        $customer = StoreCustomer::where('company_id', $companyId)->findOrFail($customerId);
        
        $validated = $request->validate([
            'first_name' => 'sometimes|string|max:100',
            'last_name' => 'sometimes|string|max:100',
            'phone' => 'sometimes|nullable|string|max:20',
            'status' => 'sometimes|in:active,blocked',
            'notes' => 'sometimes|nullable|string',
        ]);
        
        $customer->update($validated);
        
        return response()->json([
            'message' => 'Cliente actualizado correctamente',
            'customer' => $customer->fresh()
        ]);
    }
    
    /**
     * Delete customer
     */
    public function destroy(Request $request, $companyId, $customerId): JsonResponse
    {
        $customer = StoreCustomer::where('company_id', $companyId)->findOrFail($customerId);
        
        // Check if customer has orders
        if ($customer->orders()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un cliente con pedidos asociados'
            ], 422);
        }
        
        $customer->delete();
        
        return response()->json([
            'message' => 'Cliente eliminado correctamente'
        ]);
    }
}
