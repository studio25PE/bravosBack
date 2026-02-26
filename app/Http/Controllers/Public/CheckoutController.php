<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\VirtualStore;
use App\Models\StoreCustomer;
use App\Models\StoreOrder;
use App\Models\StoreOrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StorePromotion;
use App\Models\ShippingRate;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    /**
     * Calculate cart totals (for cart page)
     */
    public function calculateCart(Request $request, $storeSlug): JsonResponse
    {
        $store = $this->findStore($storeSlug);
        
        if (!$store) {
            return response()->json(['message' => 'Tienda no encontrada'], 404);
        }
        
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.product_id' => 'required|integer',
            'items.*.variant_id' => 'nullable|integer',
            'items.*.quantity' => 'required|integer|min:1',
            'promo_code' => 'nullable|string',
        ]);
        
        $subtotal = 0;
        $items = [];
        
        foreach ($validated['items'] as $item) {
            $product = Product::where('company_id', $store->company_id)
                ->where('id', $item['product_id'])
                ->where('status', 'active')
                ->first();
            
            if (!$product) {
                continue;
            }
            
            $price = $product->sale_price;
            $variantData = null;
            
            // Check variant
            if (!empty($item['variant_id'])) {
                $variant = ProductVariant::where('product_id', $product->id)
                    ->where('id', $item['variant_id'])
                    ->first();
                
                if ($variant) {
                    $price = $variant->price ?? $price;
                    $variantData = [
                        'id' => $variant->id,
                        'sku' => $variant->sku,
                        'attributes' => $variant->attribute_values,
                    ];
                }
            }
            
            $lineTotal = $price * $item['quantity'];
            $subtotal += $lineTotal;
            
            $items[] = [
                'product_id' => $product->id,
                'variant_id' => $item['variant_id'] ?? null,
                'name' => $product->name,
                'sku' => $variantData['sku'] ?? $product->sku,
                'image' => $product->image,
                'variant' => $variantData,
                'unit_price' => $price,
                'quantity' => $item['quantity'],
                'total' => $lineTotal,
            ];
        }
        
        // Calculate discount
        $discount = 0;
        $promotionApplied = null;
        
        if (!empty($validated['promo_code'])) {
            $promotion = StorePromotion::where('virtual_store_id', $store->id)
                ->where('code', strtoupper($validated['promo_code']))
                ->where('is_active', true)
                ->where('starts_at', '<=', now())
                ->where('ends_at', '>=', now())
                ->first();
            
            if ($promotion && (!$promotion->min_amount || $subtotal >= $promotion->min_amount)) {
                if ($promotion->type === 'percentage') {
                    $discount = $subtotal * ($promotion->value / 100);
                    if ($promotion->max_discount) {
                        $discount = min($discount, $promotion->max_discount);
                    }
                } elseif ($promotion->type === 'fixed') {
                    $discount = $promotion->value;
                }
                
                $promotionApplied = [
                    'id' => $promotion->id,
                    'name' => $promotion->name,
                    'code' => $promotion->code,
                    'type' => $promotion->type,
                ];
            }
        }
        
        return response()->json([
            'items' => $items,
            'subtotal' => round($subtotal, 2),
            'discount' => round($discount, 2),
            'promotion' => $promotionApplied,
            'total' => round($subtotal - $discount, 2),
        ]);
    }
    
    public function getShippingMethods(Request $request, $storeSlug): JsonResponse
    {
        $store = $this->findStore($storeSlug);
        
        if (!$store) {
            return response()->json(['message' => 'Tienda no encontrada'], 404);
        }

        // Devolver proveedores activos como métodos de envío base
        $providers = \App\Models\ShippingProvider::where('company_id', $store->company_id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'code']);

        return response()->json([
            'shipping_methods' => $providers
        ]);
    }

    /**
     * Get available shipping rates for checkout
     */
    public function getShippingRates(Request $request, $storeSlug): JsonResponse
    {
        $store = $this->findStore($storeSlug);
        
        if (!$store) {
            return response()->json(['message' => 'Tienda no encontrada'], 404);
        }
        
        $validated = $request->validate([
            'district_id' => 'required|string|size:6',
            'subtotal' => 'required|numeric|min:0',
            'weight' => 'nullable|numeric|min:0',
        ]);
        
        // Get available shipping rates for this district
        $rates = ShippingRate::whereHas('zone', function ($q) use ($store, $validated) {
            $q->where('company_id', $store->company_id)
              ->where('is_active', true)
              ->whereHas('districts', function ($dq) use ($validated) {
                  $dq->where('ubigeo', $validated['district_id']);
              });
        })
        ->where('is_active', true)
        ->with(['provider', 'zone'])
        ->get()
        ->map(function ($rate) use ($validated) {
            // Check weight constraints
            if ($rate->min_weight && ($validated['weight'] ?? 0) < $rate->min_weight) {
                return null;
            }
            if ($rate->max_weight && ($validated['weight'] ?? 0) > $rate->max_weight) {
                return null;
            }
            
            // Calculate final price
            $finalPrice = $rate->price;
            $isFreeShipping = false;
            
            if ($rate->free_shipping_threshold && $validated['subtotal'] >= $rate->free_shipping_threshold) {
                $finalPrice = 0;
                $isFreeShipping = true;
            }
            
            return [
                'id' => $rate->id,
                'name' => $rate->name,
                'provider' => $rate->provider->name ?? 'Envio estandar',
                'price' => $finalPrice,
                'original_price' => $rate->price,
                'is_free' => $isFreeShipping,
                'estimated_days' => $rate->estimated_days_min && $rate->estimated_days_max
                    ? "{$rate->estimated_days_min}-{$rate->estimated_days_max} dias"
                    : ($rate->estimated_days_min ? "{$rate->estimated_days_min}+ dias" : null),
            ];
        })
        ->filter()
        ->values();
        
        return response()->json([
            'rates' => $rates,
            'count' => $rates->count(),
        ]);
    }
    
    public function getPaymentMethods(Request $request, $storeSlug): JsonResponse
    {
        $store = $this->findStore($storeSlug);
        
        if (!$store) {
            return response()->json(['message' => 'Tienda no encontrada'], 404);
        }

        $methods = PaymentMethod::where('store_id', $store->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function ($method) {
                if ($method->qr_path) {
                    $method->qr_url = asset('storage/' . $method->qr_path);
                }
                return $method;
            });

        return response()->json([
            'payment_methods' => $methods
        ]);
    }

    /**
     * Create order (checkout)
     */
    public function createOrder(Request $request, $storeSlug): JsonResponse
    {
        $store = $this->findStore($storeSlug);
        
        if (!$store) {
            return response()->json(['message' => 'Tienda no encontrada'], 404);
        }
        
        $validated = $request->validate([
            // Customer info
            'customer.email' => 'required|email',
            'customer.first_name' => 'required|string|max:100',
            'customer.last_name' => 'required|string|max:100',
            'customer.phone' => 'required|string|max:20',
            'customer.document_type' => 'nullable|string|in:DNI,RUC,CE',
            'customer.document_number' => 'nullable|string|max:20',
            
            // Shipping address
            'shipping.address' => 'required|string|max:500',
            'shipping.district_id' => 'required|string|size:6',
            'shipping.reference' => 'nullable|string|max:300',
            
            // Billing (optional, for factura)
            'billing.type' => 'nullable|in:boleta,factura',
            'billing.ruc' => 'nullable|required_if:billing.type,factura|string|size:11',
            'billing.business_name' => 'nullable|required_if:billing.type,factura|string|max:200',
            'billing.address' => 'nullable|string|max:500',
            
            // Cart
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.variant_id' => 'nullable|integer',
            'items.*.quantity' => 'required|integer|min:1',
            
            // Shipping & Payment
            'shipping_method_name' => 'nullable|string',
            'shipping_rate_id' => 'nullable|integer',
            'payment_method' => 'required|string',
            'payment_method_id' => 'nullable|integer|exists:payment_methods,id',
            'payment_receipt' => 'nullable|image|max:5120', // Hasta 5MB
            'promo_code' => 'nullable|string',
            
            // Notes
            'notes' => 'nullable|string|max:500',
        ]);
        
        DB::beginTransaction();
        
        try {
            $user = $request->user();
            $customer = null;

            if ($user) {
                // Try to find customer linked to this user for this store
                $customer = StoreCustomer::where('company_id', $store->company_id)
                    ->where('user_id', $user->id)
                    ->first();
                
                // If not found, try by email
                if (!$customer) {
                    $customer = StoreCustomer::where('company_id', $store->company_id)
                        ->where('email', $user->email)
                        ->first();
                    
                    // If found by email, link it to the user
                    if ($customer) {
                        $customer->update(['user_id' => $user->id]);
                    }
                }
            }

            // If still no customer (guest or new user in this store), create or find by email form data
            if (!$customer) {
                $customer = StoreCustomer::firstOrCreate(
                    [
                        'company_id' => $store->company_id,
                        'email' => $validated['customer']['email'],
                    ],
                    [
                        'user_id' => $user?->id,
                        'first_name' => $validated['customer']['first_name'],
                        'last_name' => $validated['customer']['last_name'],
                        'phone' => $validated['customer']['phone'],
                        'document_type' => $validated['customer']['document_type'] ?? null,
                        'document_number' => $validated['customer']['document_number'] ?? null,
                        'password' => Hash::make(Str::random(12)), // Random password, customer can reset
                    ]
                );
            }
            
            // Calculate cart
            $subtotal = 0;
            $orderItems = [];
            
            foreach ($validated['items'] as $item) {
                $product = Product::where('company_id', $store->company_id)
                    ->where('id', $item['product_id'])
                    ->where('status', 'active')
                    ->first();
                
                if (!$product) {
                    throw new \Exception("Producto no encontrado: {$item['product_id']}");
                }
                
                $price = $product->sale_price;
                $sku = $product->sku;
                
                if (!empty($item['variant_id'])) {
                    $variant = ProductVariant::where('product_id', $product->id)
                        ->where('id', $item['variant_id'])
                        ->first();
                    
                    if ($variant) {
                        $price = $variant->price ?? $price;
                        $sku = $variant->sku ?? $sku;
                    }
                }
                
                $lineTotal = $price * $item['quantity'];
                $subtotal += $lineTotal;
                
                $orderItems[] = [
                    'product_id' => $product->id,
                    'variant_id' => $item['variant_id'] ?? null,
                    'sku' => $sku,
                    'name' => $product->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $price,
                    'total_price' => $lineTotal,
                ];
            }
            
            // Get shipping rate
            $shippingRate = ShippingRate::find($validated['shipping_rate_id']);
            $shippingAmount = $shippingRate ? $shippingRate->price : 0;
            
            // Check free shipping threshold
            if ($shippingRate && $shippingRate->free_shipping_threshold && $subtotal >= $shippingRate->free_shipping_threshold) {
                $shippingAmount = 0;
            }
            
            // Calculate discount
            $discountAmount = 0;
            $promotionId = null;
            
            if (!empty($validated['promo_code'])) {
                $promotion = StorePromotion::where('virtual_store_id', $store->id)
                    ->where('code', strtoupper($validated['promo_code']))
                    ->where('is_active', true)
                    ->where('starts_at', '<=', now())
                    ->where('ends_at', '>=', now())
                    ->first();
                
                if ($promotion && (!$promotion->min_amount || $subtotal >= $promotion->min_amount)) {
                    if ($promotion->type === 'percentage') {
                        $discountAmount = $subtotal * ($promotion->value / 100);
                        if ($promotion->max_discount) {
                            $discountAmount = min($discountAmount, $promotion->max_discount);
                        }
                    } elseif ($promotion->type === 'fixed') {
                        $discountAmount = $promotion->value;
                    } elseif ($promotion->type === 'free_shipping') {
                        $shippingAmount = 0;
                    }
                    
                    $promotionId = $promotion->id;
                    $promotion->increment('usage_count');
                }
            }
            
            // Calculate total
            $total = $subtotal - $discountAmount + $shippingAmount;
            
            // Generate order number
            $orderNumber = 'ORD-' . strtoupper(Str::random(8));
            
            // Check if receipt is uploaded
            $paymentReceiptPath = null;
            $initialPaymentStatus = 'pending';
            
            if ($request->hasFile('payment_receipt')) {
                $paymentReceiptPath = $request->file('payment_receipt')->store('orders/receipts', 'public');
                $initialPaymentStatus = 'verifying';
            }

            // Create order
            $order = StoreOrder::create([
                'virtual_store_id' => $store->id,
                'store_customer_id' => $customer->id,
                'user_id' => $user?->id, // Link to global user
                'order_number' => $orderNumber,
                'status' => 'pending',
                'payment_status' => $initialPaymentStatus,
                'shipping_status' => 'pending',
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'shipping_amount' => $shippingAmount,
                'tax_amount' => 0, // IGV included in prices
                'total' => $total,
                'currency' => 'PEN',
                'payment_method' => $validated['payment_method'],
                'payment_method_id' => $validated['payment_method_id'] ?? null,
                'payment_proof' => $paymentReceiptPath,
                'shipping_method' => $validated['shipping_method_name'] ?? ($shippingRate?->name ?? 'Envío regular'),
                'shipping_rate_id' => $shippingRate?->id,
                'promotion_id' => $promotionId,
                'shipping_address' => [
                    'name' => $validated['customer']['first_name'] . ' ' . $validated['customer']['last_name'],
                    'phone' => $validated['customer']['phone'],
                    'address' => $validated['shipping']['address'],
                    'district_id' => $validated['shipping']['district_id'],
                    'reference' => $validated['shipping']['reference'] ?? null,
                ],
                'billing_address' => isset($validated['billing']) ? $validated['billing'] : null,
                'notes' => $validated['notes'] ?? null,
            ]);
            
            // Create order items
            foreach ($orderItems as $item) {
                StoreOrderItem::create([
                    'store_order_id' => $order->id,
                    ...$item,
                ]);
            }
            
            DB::commit();
            
            // TODO: Send confirmation email
            // TODO: Create payment intent if card payment
            
            return response()->json([
                'success' => true,
                'message' => 'Pedido creado correctamente',
                'order' => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'total' => $order->total,
                    'payment_method' => $order->payment_method,
                ],
            ], 201);
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Error al crear el pedido: ' . $e->getMessage(),
            ], 500);
        }
    }
    
    /**
     * Get order status (for tracking)
     */
    public function getOrderStatus(Request $request, $storeSlug, $orderNumber): JsonResponse
    {
        $store = $this->findStore($storeSlug);
        
        if (!$store) {
            return response()->json(['message' => 'Tienda no encontrada'], 404);
        }
        
        $order = StoreOrder::where('virtual_store_id', $store->id)
            ->where('order_number', $orderNumber)
            ->with(['items', 'shipment'])
            ->first();
        
        if (!$order) {
            return response()->json(['message' => 'Pedido no encontrado'], 404);
        }
        
        return response()->json([
            'order_number' => $order->order_number,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'shipping_status' => $order->shipping_status,
            'total' => $order->total,
            'items' => $order->items->map(fn($item) => [
                'name' => $item->name,
                'quantity' => $item->quantity,
                'total' => $item->total_price,
            ]),
            'tracking' => $order->shipment ? [
                'tracking_number' => $order->shipment->external_tracking ?? $order->shipment->tracking_number,
                'carrier' => $order->shipment->provider?->name,
                'status' => $order->shipment->status,
                'events' => $order->shipment->tracking_events ?? [],
            ] : null,
            'created_at' => $order->created_at,
        ]);
    }
    
    public function uploadPaymentProof(Request $request, $storeSlug, $orderNumber): JsonResponse
    {
        $store = $this->findStore($storeSlug);
        
        if (!$store) {
            return response()->json(['message' => 'Tienda no encontrada'], 404);
        }
        
        $order = StoreOrder::where('virtual_store_id', $store->id)
            ->where('order_number', $orderNumber)
            ->first();
        
        if (!$order) {
            return response()->json(['message' => 'Pedido no encontrado'], 404);
        }

        $request->validate([
            'payment_receipt' => 'required|image|max:5120',
        ]);

        if ($request->hasFile('payment_receipt')) {
            $path = $request->file('payment_receipt')->store('orders/receipts', 'public');
            $order->update([
                'payment_proof' => $path,
                'payment_status' => 'verifying',
                'payment_rejection_reason' => null
            ]);
            
            // TODO: Notificar al admin por websocket/email
            
            return response()->json([
                'success' => true,
                'message' => 'Comprobante subido correctamente',
                'payment_status' => 'verifying'
            ]);
        }

        return response()->json(['message' => 'Archivo no proporcionado'], 400);
    }

    /**
     * Find store by slug
     */
    private function findStore($storeSlug): ?VirtualStore
    {
        return VirtualStore::where('subdomain', $storeSlug)
            ->orWhere('custom_domain', $storeSlug)
            ->where('is_active', true)
            ->first();
    }
}
