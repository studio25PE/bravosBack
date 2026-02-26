<?php

namespace App\Http\Controllers\Api\Shipping;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShippingProvider;
use App\Models\StoreOrder;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ShipmentController extends Controller
{
    /**
     * List all shipments
     */
    public function index(Request $request): JsonResponse
    {
        $company = $request->route('company');
        $companyId = $company instanceof \App\Models\Company ? $company->id : $company;
        
        $query = Shipment::where('company_id', $companyId)
            ->with(['provider', 'order.customer']);
        
        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        
        // Filter by provider
        if ($request->has('provider_id')) {
            $query->where('shipping_provider_id', $request->provider_id);
        }
        
        // Filter by date range
        if ($request->has('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }
        
        // Search by tracking number
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('tracking_number', 'like', "%{$search}%")
                  ->orWhere('external_tracking', 'like', "%{$search}%")
                  ->orWhereHas('order', function ($oq) use ($search) {
                      $oq->where('order_number', 'like', "%{$search}%");
                  });
            });
        }
        
        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        
        $shipments = $query->paginate($request->get('per_page', 15));
        
        return response()->json($shipments);
    }
    
    /**
     * Get shipment statistics
     */
    public function stats(Request $request): JsonResponse
    {
        $company = $request->route('company');
        $companyId = $company instanceof \App\Models\Company ? $company->id : $company;
        
        $stats = [
            'total' => Shipment::where('company_id', $companyId)->count(),
            'pending' => Shipment::where('company_id', $companyId)->where('status', 'pending')->count(),
            'label_generated' => Shipment::where('company_id', $companyId)->where('status', 'label_generated')->count(),
            'picked_up' => Shipment::where('company_id', $companyId)->where('status', 'picked_up')->count(),
            'in_transit' => Shipment::where('company_id', $companyId)->where('status', 'in_transit')->count(),
            'delivered' => Shipment::where('company_id', $companyId)->where('status', 'delivered')->count(),
            'failed' => Shipment::where('company_id', $companyId)->where('status', 'failed')->count(),
            'returned' => Shipment::where('company_id', $companyId)->where('status', 'returned')->count(),
        ];
        
        // Stats by provider
        $byProvider = Shipment::where('company_id', $companyId)
            ->selectRaw('shipping_provider_id, status, COUNT(*) as count')
            ->groupBy('shipping_provider_id', 'status')
            ->with('provider:id,name,code')
            ->get()
            ->groupBy('shipping_provider_id');
        
        return response()->json([
            'summary' => $stats,
            'by_provider' => $byProvider
        ]);
    }
    
    /**
     * Store a new shipment
     */
    public function store(Request $request): JsonResponse
    {
        $company = $request->route('company');
        
        $validated = $request->validate([
            'store_order_id' => 'required|exists:store_orders,id',
            'shipping_provider_id' => 'required|exists:shipping_providers,id',
            'shipping_rate_id' => 'nullable|exists:shipping_rates,id',
            'recipient_name' => 'required|string|max:200',
            'recipient_phone' => 'required|string|max:20',
            'recipient_email' => 'nullable|email|max:100',
            'delivery_address' => 'required|string|max:500',
            'delivery_district_id' => 'required|string|size:6',
            'delivery_reference' => 'nullable|string|max:300',
            'delivery_notes' => 'nullable|string|max:500',
            'package_weight' => 'nullable|numeric|min:0',
            'package_length' => 'nullable|numeric|min:0',
            'package_width' => 'nullable|numeric|min:0',
            'package_height' => 'nullable|numeric|min:0',
            'declared_value' => 'nullable|numeric|min:0',
            'shipping_cost' => 'required|numeric|min:0',
            'insurance_cost' => 'nullable|numeric|min:0',
            'is_cod' => 'boolean',
            'cod_amount' => 'nullable|numeric|min:0',
        ]);
        
        // Verify order belongs to company
        $order = StoreOrder::whereHas('virtualStore', function ($q) use ($company) {
            $q->where('company_id', $company->id);
        })->findOrFail($validated['store_order_id']);
        
        // Verify provider belongs to company
        $provider = ShippingProvider::where('company_id', $company->id)
            ->findOrFail($validated['shipping_provider_id']);
        
        // Generate internal tracking number
        $validated['company_id'] = $company->id;
        $validated['tracking_number'] = $this->generateTrackingNumber($company->id);
        $validated['status'] = 'pending';
        
        $shipment = Shipment::create($validated);
        
        // Update order shipping status
        $order->update(['shipping_status' => 'pending']);
        
        return response()->json([
            'message' => 'Envío creado correctamente',
            'shipment' => $shipment->load(['provider', 'order'])
        ], 201);
    }
    
    /**
     * Show a shipment
     */
    public function show(Request $request, $companyId, $shipmentId): JsonResponse
    {
        $shipment = Shipment::where('company_id', $companyId)
            ->with(['provider', 'order.customer', 'order.items.product', 'rate'])
            ->findOrFail($shipmentId);
        
        return response()->json($shipment);
    }
    
    /**
     * Update a shipment
     */
    public function update(Request $request, $companyId, $shipmentId): JsonResponse
    {
        $shipment = Shipment::where('company_id', $companyId)->findOrFail($shipmentId);
        
        // Only allow updates if not yet shipped
        if (!in_array($shipment->status, ['pending', 'label_generated'])) {
            return response()->json([
                'message' => 'No se puede modificar un envío que ya está en tránsito'
            ], 422);
        }
        
        $validated = $request->validate([
            'recipient_name' => 'sometimes|string|max:200',
            'recipient_phone' => 'sometimes|string|max:20',
            'recipient_email' => 'sometimes|nullable|email|max:100',
            'delivery_address' => 'sometimes|string|max:500',
            'delivery_district_id' => 'sometimes|string|size:6',
            'delivery_reference' => 'sometimes|nullable|string|max:300',
            'delivery_notes' => 'sometimes|nullable|string|max:500',
            'package_weight' => 'sometimes|nullable|numeric|min:0',
            'package_length' => 'sometimes|nullable|numeric|min:0',
            'package_width' => 'sometimes|nullable|numeric|min:0',
            'package_height' => 'sometimes|nullable|numeric|min:0',
        ]);
        
        $shipment->update($validated);
        
        return response()->json([
            'message' => 'Envío actualizado correctamente',
            'shipment' => $shipment->fresh()->load(['provider', 'order'])
        ]);
    }
    
    /**
     * Delete a shipment
     */
    public function destroy(Request $request, $companyId, $shipmentId): JsonResponse
    {
        $shipment = Shipment::where('company_id', $companyId)->findOrFail($shipmentId);
        
        // Only allow deletion if pending
        if ($shipment->status !== 'pending') {
            return response()->json([
                'message' => 'Solo se pueden eliminar envíos pendientes'
            ], 422);
        }
        
        $shipment->delete();
        
        return response()->json([
            'message' => 'Envío eliminado correctamente'
        ]);
    }
    
    /**
     * Generate shipping label
     */
    public function generateLabel(Request $request, $companyId, $shipmentId): JsonResponse
    {
        $shipment = Shipment::where('company_id', $companyId)
            ->with('provider')
            ->findOrFail($shipmentId);
        
        if ($shipment->status !== 'pending') {
            return response()->json([
                'message' => 'La etiqueta ya fue generada'
            ], 422);
        }
        
        // TODO: Implement actual label generation based on provider
        // For now, simulate label generation
        $labelUrl = null;
        $externalTracking = null;
        
        switch ($shipment->provider->code) {
            case 'olva':
                // Call Olva API
                $externalTracking = 'OLVA' . Str::random(10);
                break;
            case 'shalom':
                // Call Shalom API
                $externalTracking = 'SHLM' . Str::random(10);
                break;
            case '99minutos':
                // Call 99 Minutos API
                $externalTracking = '99M' . Str::random(10);
                break;
            case 'chazki':
                // Call Chazki API
                $externalTracking = 'CHZ' . Str::random(10);
                break;
            default:
                $externalTracking = 'MAN' . Str::random(10);
        }
        
        $shipment->update([
            'status' => 'label_generated',
            'external_tracking' => $externalTracking,
            'label_url' => $labelUrl,
            'label_generated_at' => now(),
        ]);
        
        // Update order shipping status
        $shipment->order->update(['shipping_status' => 'label_generated']);
        
        return response()->json([
            'message' => 'Etiqueta generada correctamente',
            'shipment' => $shipment->fresh(),
            'tracking_number' => $externalTracking
        ]);
    }
    
    /**
     * Get tracking information
     */
    public function getTracking(Request $request, $companyId, $shipmentId): JsonResponse
    {
        $shipment = Shipment::where('company_id', $companyId)
            ->with('provider')
            ->findOrFail($shipmentId);
        
        // TODO: Implement actual tracking based on provider API
        // For now, return mock tracking events
        $events = $shipment->tracking_events ?? [];
        
        return response()->json([
            'tracking_number' => $shipment->tracking_number,
            'external_tracking' => $shipment->external_tracking,
            'status' => $shipment->status,
            'provider' => $shipment->provider->name,
            'events' => $events,
            'estimated_delivery' => $shipment->estimated_delivery_date,
        ]);
    }
    
    /**
     * Request pickup from courier
     */
    public function requestPickup(Request $request, $companyId, $shipmentId): JsonResponse
    {
        $shipment = Shipment::where('company_id', $companyId)->findOrFail($shipmentId);
        
        if ($shipment->status !== 'label_generated') {
            return response()->json([
                'message' => 'Debe generar la etiqueta antes de solicitar recojo'
            ], 422);
        }
        
        $validated = $request->validate([
            'pickup_date' => 'required|date|after:today',
            'pickup_time_from' => 'required|date_format:H:i',
            'pickup_time_to' => 'required|date_format:H:i|after:pickup_time_from',
            'pickup_address' => 'sometimes|string|max:500',
            'pickup_notes' => 'nullable|string|max:300',
        ]);
        
        // TODO: Implement actual pickup request based on provider API
        
        $shipment->update([
            'status' => 'pickup_scheduled',
            'pickup_scheduled_at' => $validated['pickup_date'] . ' ' . $validated['pickup_time_from'],
            'pickup_notes' => $validated['pickup_notes'] ?? null,
        ]);
        
        return response()->json([
            'message' => 'Recojo programado correctamente',
            'shipment' => $shipment->fresh()
        ]);
    }
    
    /**
     * Cancel shipment
     */
    public function cancel(Request $request, $companyId, $shipmentId): JsonResponse
    {
        $shipment = Shipment::where('company_id', $companyId)->findOrFail($shipmentId);
        
        if (in_array($shipment->status, ['delivered', 'returned'])) {
            return response()->json([
                'message' => 'No se puede cancelar un envío entregado o devuelto'
            ], 422);
        }
        
        $validated = $request->validate([
            'reason' => 'required|string|max:500'
        ]);
        
        // TODO: Cancel with provider API if needed
        
        $shipment->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancel_reason' => $validated['reason'],
        ]);
        
        // Update order
        $shipment->order->update(['shipping_status' => 'cancelled']);
        
        return response()->json([
            'message' => 'Envío cancelado correctamente',
            'shipment' => $shipment->fresh()
        ]);
    }
    
    /**
     * Download shipping label PDF
     */
    public function downloadLabel(Request $request, $companyId, $shipmentId)
    {
        $shipment = Shipment::where('company_id', $companyId)->findOrFail($shipmentId);
        
        if (!$shipment->label_url) {
            return response()->json([
                'message' => 'No hay etiqueta disponible para este envío'
            ], 404);
        }
        
        // TODO: Return actual label file or redirect to URL
        return response()->json([
            'label_url' => $shipment->label_url
        ]);
    }
    
    /**
     * Bulk generate labels
     */
    public function bulkGenerateLabels(Request $request): JsonResponse
    {
        $company = $request->route('company');
        
        $validated = $request->validate([
            'shipment_ids' => 'required|array',
            'shipment_ids.*' => 'exists:shipments,id'
        ]);
        
        $results = [];
        
        foreach ($validated['shipment_ids'] as $shipmentId) {
            $shipment = Shipment::where('company_id', $company->id)
                ->where('id', $shipmentId)
                ->where('status', 'pending')
                ->first();
            
            if ($shipment) {
                // Generate label (simplified)
                $externalTracking = strtoupper(substr($shipment->provider->code ?? 'MAN', 0, 3)) . Str::random(10);
                
                $shipment->update([
                    'status' => 'label_generated',
                    'external_tracking' => $externalTracking,
                    'label_generated_at' => now(),
                ]);
                
                $results[] = [
                    'shipment_id' => $shipmentId,
                    'success' => true,
                    'tracking' => $externalTracking
                ];
            } else {
                $results[] = [
                    'shipment_id' => $shipmentId,
                    'success' => false,
                    'error' => 'Envío no encontrado o ya procesado'
                ];
            }
        }
        
        return response()->json([
            'message' => 'Proceso completado',
            'results' => $results
        ]);
    }
    
    /**
     * Bulk request pickup
     */
    public function bulkRequestPickup(Request $request): JsonResponse
    {
        $company = $request->route('company');
        
        $validated = $request->validate([
            'shipment_ids' => 'required|array',
            'shipment_ids.*' => 'exists:shipments,id',
            'pickup_date' => 'required|date|after:today',
            'pickup_time_from' => 'required|date_format:H:i',
            'pickup_time_to' => 'required|date_format:H:i|after:pickup_time_from',
        ]);
        
        $updated = Shipment::where('company_id', $company->id)
            ->whereIn('id', $validated['shipment_ids'])
            ->where('status', 'label_generated')
            ->update([
                'status' => 'pickup_scheduled',
                'pickup_scheduled_at' => $validated['pickup_date'] . ' ' . $validated['pickup_time_from'],
            ]);
        
        return response()->json([
            'message' => "Se programó recojo para {$updated} envíos",
            'updated_count' => $updated
        ]);
    }
    
    /**
     * Generate internal tracking number
     */
    private function generateTrackingNumber($companyId): string
    {
        $prefix = 'SHP';
        $date = now()->format('ymd');
        $random = strtoupper(Str::random(6));
        
        return "{$prefix}{$date}{$random}";
    }
}
