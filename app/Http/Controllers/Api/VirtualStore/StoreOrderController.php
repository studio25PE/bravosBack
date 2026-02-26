<?php

namespace App\Http\Controllers\Api\VirtualStore;

use App\Http\Controllers\Controller;
use App\Models\StoreOrder;
use App\Models\VirtualStore;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StoreOrderController extends Controller
{
    /**
     * List orders for the store.
     */
    public function index(Request $request): JsonResponse
    {
        $companyId = $request->route('company');
        
        $store = VirtualStore::where('company_id', $companyId)->first();
        
        if (!$store) {
            return response()->json(['data' => [], 'meta' => null]);
        }

        $query = StoreOrder::with(['customer', 'items', 'shipment'])
            ->where('store_id', $store->id);

        // Filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%");
            });
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $orders = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json($orders);
    }

    /**
     * Get order details.
     */
    public function show(Request $request, string $orderId): JsonResponse
    {
        $companyId = $request->route('company');
        
        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();
        
        $order = StoreOrder::with([
            'customer',
            'items.product',
            'items.variant',
            'shipment',
            'promotion',
        ])
            ->where('store_id', $store->id)
            ->findOrFail($orderId);

        return response()->json([
            'data' => $order
        ]);
    }

    /**
     * Update order status.
     */
    public function updateStatus(Request $request, string $orderId): JsonResponse
    {
        $companyId = $request->route('company');
        
        $validated = $request->validate([
            'status' => 'required|in:pending,confirmed,preparing,ready,shipped,delivered,cancelled',
            'notes' => 'nullable|string|max:500',
        ]);

        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();
        
        $order = StoreOrder::where('store_id', $store->id)->findOrFail($orderId);

        // Update based on status
        switch ($validated['status']) {
            case 'confirmed':
                $order->confirm();
                break;
            case 'preparing':
                $order->markAsPreparing();
                break;
            case 'ready':
                $order->markAsReady();
                break;
            case 'shipped':
                $order->markAsShipped();
                break;
            case 'delivered':
                $order->markAsDelivered();
                break;
            case 'cancelled':
                $order->cancel($validated['notes'] ?? null);
                break;
            default:
                $order->update(['status' => $validated['status']]);
        }

        if ($validated['notes'] ?? null) {
            $order->update(['internal_notes' => $validated['notes']]);
        }

        return response()->json([
            'data' => $order->fresh(['customer', 'items', 'shipment']),
            'message' => 'Order status updated successfully'
        ]);
    }

    /**
     * Update payment status.
     */
    public function updatePayment(Request $request, string $orderId): JsonResponse
    {
        $companyId = $request->route('company');
        
        $validated = $request->validate([
            'payment_status' => 'required|in:pending,verifying,partial,paid,rejected,refunded',
            'payment_method' => 'nullable|string|max:50',
            'payment_rejection_reason' => 'nullable|string|max:500'
        ]);

        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();
        
        $order = StoreOrder::where('store_id', $store->id)->findOrFail($orderId);

        if ($validated['payment_status'] === 'paid') {
            $order->markAsPaid($validated['payment_method'] ?? null);
        } else {
            $order->update([
                'payment_status' => $validated['payment_status'],
                'payment_method' => $validated['payment_method'] ?? $order->payment_method,
                'payment_rejection_reason' => $validated['payment_rejection_reason'] ?? null
            ]);
        }

        return response()->json([
            'data' => $order->fresh(),
            'message' => 'Payment status updated successfully'
        ]);
    }

    /**
     * Get order stats.
     */
    public function stats(Request $request): JsonResponse
    {
        $companyId = $request->route('company');
        
        $store = VirtualStore::where('company_id', $companyId)->first();
        
        if (!$store) {
            return response()->json([
                'data' => [
                    'pending' => 0,
                    'confirmed' => 0,
                    'preparing' => 0,
                    'shipped' => 0,
                    'delivered' => 0,
                    'total_today' => 0,
                    'revenue_today' => 0,
                ]
            ]);
        }

        $stats = [
            'pending' => StoreOrder::where('store_id', $store->id)->pending()->count(),
            'confirmed' => StoreOrder::where('store_id', $store->id)->confirmed()->count(),
            'preparing' => StoreOrder::where('store_id', $store->id)->where('status', 'preparing')->count(),
            'shipped' => StoreOrder::where('store_id', $store->id)->where('status', 'shipped')->count(),
            'delivered' => StoreOrder::where('store_id', $store->id)->delivered()->count(),
            'total_today' => StoreOrder::where('store_id', $store->id)
                ->whereDate('created_at', today())
                ->count(),
            'revenue_today' => StoreOrder::where('store_id', $store->id)
                ->whereDate('created_at', today())
                ->where('payment_status', 'paid')
                ->sum('total'),
        ];

        return response()->json(['data' => $stats]);
    }
}
