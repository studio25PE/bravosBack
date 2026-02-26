<?php

namespace App\Http\Controllers\Api\V1\POS;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\PosSession;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Product;
use App\Models\Invoice;
use App\Models\CashMovement;
use App\Services\Sunat\ApiSunatService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class POSController extends Controller
{
    protected ApiSunatService $sunatService;

    public function __construct(ApiSunatService $sunatService)
    {
        $this->sunatService = $sunatService;
    }

    /**
     * Get current POS session for authenticated user
     */
    public function currentSession(Request $request, Company $company): JsonResponse
    {
        $session = PosSession::where('company_id', $company->id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->with(['cashRegister', 'sales'])
            ->first();

        return response()->json([
            'session' => $session,
            'has_open_session' => $session !== null,
        ]);
    }

    /**
     * Open a new POS session
     */
    public function openSession(Request $request, Company $company): JsonResponse
    {
        $request->validate([
            'cash_register_id' => 'required|uuid|exists:cash_registers,id',
            'opening_amount' => 'required|numeric|min:0',
        ]);

        // Check if user already has an open session
        $existingSession = PosSession::where('company_id', $company->id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->first();

        if ($existingSession) {
            return response()->json([
                'message' => 'Ya tienes una sesión abierta',
                'session' => $existingSession,
            ], 422);
        }

        $session = PosSession::create([
            'company_id' => $company->id,
            'user_id' => $request->user()->id,
            'cash_register_id' => $request->cash_register_id,
            'opening_amount' => $request->opening_amount,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        $session->load('cashRegister');

        return response()->json([
            'message' => 'Sesión abierta exitosamente',
            'session' => $session,
        ], 201);
    }

    /**
     * Close current POS session
     */
    public function closeSession(Request $request, Company $company): JsonResponse
    {
        $request->validate([
            'closing_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $session = PosSession::where('company_id', $company->id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->first();

        if (!$session) {
            return response()->json([
                'message' => 'No tienes una sesión abierta',
            ], 404);
        }

        // Calculate totals
        $sales = $session->sales;
        $session->total_sales = $sales->sum('total');
        $session->total_cash = $sales->where('payment_method', 'cash')->sum('total');
        $session->total_card = $sales->where('payment_method', 'card')->sum('total');
        $session->total_transfer = $sales->where('payment_method', 'transfer')->sum('total');
        $session->total_yape_plin = $sales->where('payment_method', 'yape_plin')->sum('total');
        $session->total_credit = $sales->where('payment_method', 'credit')->sum('total');
        $session->notes = $request->notes;

        $session->close($request->closing_amount);

        return response()->json([
            'message' => 'Sesión cerrada exitosamente',
            'session' => $session,
        ]);
    }

    /**
     * Create a new sale
     */
    public function createSale(Request $request, Company $company): JsonResponse
    {
        $request->validate([
            'client_id' => 'nullable|uuid|exists:clients,id',
            'document_type' => 'required|in:03,01', // 03=Boleta, 01=Factura
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|uuid|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percentage' => 'nullable|numeric|min:0|max:100',
            'payment_method' => 'required|in:cash,card,transfer,yape_plin,credit,mixed',
            'payment_details' => 'nullable|array',
            'cash_received' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        // Get current session
        $session = PosSession::where('company_id', $company->id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->first();

        if (!$session) {
            return response()->json([
                'message' => 'Debes abrir una sesión de caja primero',
            ], 422);
        }

        DB::beginTransaction();

        try {
            // Create sale
            $sale = Sale::create([
                'company_id' => $company->id,
                'pos_session_id' => $session->id,
                'client_id' => $request->client_id,
                'seller_id' => $request->user()->id,
                'document_type' => $request->document_type,
                'payment_method' => $request->payment_method,
                'payment_details' => $request->payment_details,
                'cash_received' => $request->cash_received,
                'notes' => $request->notes,
                'status' => 'completed',
            ]);

            // Create sale items
            $subtotal = 0;
            $taxAmount = 0;
            $discountAmount = 0;

            foreach ($request->items as $itemData) {
                $product = Product::find($itemData['product_id']);
                
                $quantity = $itemData['quantity'];
                $unitPrice = $itemData['unit_price'];
                $discountPercentage = $itemData['discount_percentage'] ?? 0;
                
                $grossAmount = $quantity * $unitPrice;
                $itemDiscount = $grossAmount * ($discountPercentage / 100);
                $itemSubtotal = $grossAmount - $itemDiscount;
                
                // Calculate tax based on product tax type
                $taxPercentage = $product->tax_percentage ?? 18;
                $baseAmount = $itemSubtotal / (1 + $taxPercentage / 100);
                $itemTax = $itemSubtotal - $baseAmount;

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'code' => $product->code,
                    'description' => $product->name,
                    'unit_code' => $product->unit_code,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount_percentage' => $discountPercentage,
                    'discount_amount' => $itemDiscount,
                    'subtotal' => $baseAmount,
                    'tax_type' => $product->tax_type,
                    'tax_percentage' => $taxPercentage,
                    'tax_amount' => $itemTax,
                    'total' => $itemSubtotal,
                ]);

                $subtotal += $baseAmount;
                $taxAmount += $itemTax;
                $discountAmount += $itemDiscount;

                // Update stock (if not a service)
                if (!$product->is_service) {
                    // Reduce stock from default warehouse
                    // This would trigger stock movement creation
                }
            }

            // Update sale totals
            $sale->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total' => $subtotal + $taxAmount,
                'change_amount' => $request->cash_received 
                    ? max(0, $request->cash_received - ($subtotal + $taxAmount))
                    : 0,
            ]);

            // Create invoice for SUNAT
            $invoice = $this->createInvoiceFromSale($sale, $company);
            
            // Update sale with invoice reference
            $sale->update(['invoice_id' => $invoice->id]);

            // Send to SUNAT (async in production)
            // dispatch(new SendInvoiceToSunat($invoice));

            // Notify company users about new sale
            try {
                // Ensure invoice relation is loaded for validation/message
                $sale->setRelation('invoice', $invoice);
                
                $company->users->each(function($user) use ($sale) {
                    $user->notify(new \App\Notifications\NewSaleNotification($sale));
                });
            } catch (\Exception $e) {
                // Silently fail notification to not disrupt sale process
            }

            DB::commit();

            $sale->load(['items.product', 'client', 'invoice']);

            return response()->json([
                'message' => 'Venta realizada exitosamente',
                'sale' => $sale,
                'invoice' => $invoice,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'message' => 'Error al procesar la venta',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Search products for POS
     */
    public function searchProducts(Request $request, Company $company): JsonResponse
    {
        $request->validate([
            'query' => 'required|string|min:1',
        ]);

        $query = $request->input('query');
        
        $products = Product::where('company_id', $company->id)
            ->where('is_active', true)
            ->where(function ($q) use ($query) {
                $q->where('name', 'ilike', "%{$query}%")
                  ->orWhere('code', 'ilike', "%{$query}%")
                  ->orWhere('barcode', $query);
            })
            ->with(['category', 'stocks'])
            ->limit(20)
            ->get();

        return response()->json([
            'products' => $products,
        ]);
    }

    /**
     * Get frequent/favorite products
     */
    public function frequentProducts(Request $request, Company $company): JsonResponse
    {
        // Get most sold products in the last 30 days
        $products = Product::where('company_id', $company->id)
            ->where('is_active', true)
            ->withCount(['saleItems as sales_count' => function ($query) {
                $query->whereHas('sale', function ($q) {
                    $q->where('created_at', '>=', now()->subDays(30));
                });
            }])
            ->orderByDesc('sales_count')
            ->limit(20)
            ->get();

        return response()->json([
            'products' => $products,
        ]);
    }

    /**
     * Register cash movement (income/expense)
     */
    public function registerMovement(Request $request, Company $company): JsonResponse
    {
        $request->validate([
            'type' => 'required|in:income,expense',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
        ]);

        $session = PosSession::where('company_id', $company->id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->first();

        if (!$session) {
            return response()->json([
                'message' => 'No tienes una sesión abierta',
            ], 422);
        }

        $movement = CashMovement::create([
            'pos_session_id' => $session->id,
            'type' => $request->type,
            'amount' => $request->amount,
            'description' => $request->description,
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Movimiento registrado',
            'movement' => $movement,
        ], 201);
    }

    /**
     * Get session summary
     */
    public function sessionSummary(Request $request, Company $company): JsonResponse
    {
        $session = PosSession::where('company_id', $company->id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->with(['sales', 'movements'])
            ->first();

        if (!$session) {
            return response()->json([
                'message' => 'No tienes una sesión abierta',
            ], 404);
        }

        $sales = $session->sales;
        $movements = $session->movements;

        $summary = [
            'total_sales' => $sales->sum('total'),
            'total_transactions' => $sales->count(),
            'by_payment_method' => [
                'cash' => $sales->where('payment_method', 'cash')->sum('total'),
                'card' => $sales->where('payment_method', 'card')->sum('total'),
                'transfer' => $sales->where('payment_method', 'transfer')->sum('total'),
                'yape_plin' => $sales->where('payment_method', 'yape_plin')->sum('total'),
                'credit' => $sales->where('payment_method', 'credit')->sum('total'),
            ],
            'cash_movements' => [
                'incomes' => $movements->where('type', 'income')->sum('amount'),
                'expenses' => $movements->where('type', 'expense')->sum('amount'),
            ],
            'expected_cash' => $session->opening_amount + 
                              $sales->where('payment_method', 'cash')->sum('total') +
                              $movements->where('type', 'income')->sum('amount') -
                              $movements->where('type', 'expense')->sum('amount'),
        ];

        return response()->json([
            'session' => $session,
            'summary' => $summary,
        ]);
    }

    /**
     * Create invoice from sale
     */
    protected function createInvoiceFromSale(Sale $sale, Company $company): Invoice
    {
        // Get next correlative
        $series = $sale->document_type === '01' ? 'F001' : 'B001';
        $lastInvoice = Invoice::where('company_id', $company->id)
            ->where('series', $series)
            ->orderByDesc('correlative')
            ->first();
        
        $correlative = $lastInvoice ? $lastInvoice->correlative + 1 : 1;

        $invoice = Invoice::create([
            'company_id' => $company->id,
            'client_id' => $sale->client_id,
            'seller_id' => $sale->seller_id,
            'document_type' => $sale->document_type,
            'series' => $series,
            'correlative' => $correlative,
            'issue_date' => now(),
            'currency' => 'PEN',
            'exchange_rate' => 1,
            'subtotal' => $sale->subtotal,
            'tax_igv' => $sale->tax_amount,
            'total' => $sale->total,
            'status' => 'pending',
            'payment_method' => $sale->payment_method,
        ]);

        // Create invoice items from sale items
        foreach ($sale->items as $saleItem) {
            $invoice->items()->create([
                'product_id' => $saleItem->product_id,
                'code' => $saleItem->code,
                'description' => $saleItem->description,
                'unit_code' => $saleItem->unit_code,
                'unit_name' => $saleItem->unit_name ?? 'UNIDAD',
                'quantity' => $saleItem->quantity,
                'unit_price' => $saleItem->unit_price,
                'discount_percentage' => $saleItem->discount_percentage,
                'discount_amount' => $saleItem->discount_amount,
                'subtotal' => $saleItem->subtotal,
                'tax_type' => $saleItem->tax_type,
                'tax_percentage' => $saleItem->tax_percentage,
                'tax_amount' => $saleItem->tax_amount,
                'total' => $saleItem->total,
            ]);
        }

        return $invoice;
    }
}
