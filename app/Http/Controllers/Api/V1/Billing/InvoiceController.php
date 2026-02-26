<?php

namespace App\Http\Controllers\Api\V1\Billing;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Client;
use App\Services\Sunat\ApiSunatService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\QueryBuilder;

class InvoiceController extends Controller
{
    protected ApiSunatService $sunatService;

    public function __construct(ApiSunatService $sunatService)
    {
        $this->sunatService = $sunatService;
    }

    /**
     * Get all invoices for a company
     */
    public function index(Request $request, Company $company): JsonResponse
    {
        $invoices = QueryBuilder::for(Invoice::class)
            ->where('company_id', $company->id)
            ->with(['client', 'seller', 'items.product'])
            ->allowedFilters([
                'document_type',
                'series',
                'status',
                'client_id'
            ])
            ->allowedSorts(['issue_date', 'total', 'created_at'])
            ->defaultSort('-created_at')
            ->paginate($request->input('per_page', 15));

        return response()->json($invoices);
    }

    /**
     * Create a new invoice
     */
    public function store(Request $request, Company $company): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => 'required|uuid|exists:clients,id',
            'document_type' => 'required|in:01,03', // 01=Factura, 03=Boleta
            'currency' => 'nullable|in:PEN,USD',
            'exchange_rate' => 'nullable|numeric|min:0',
            'issue_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:issue_date',
            'payment_method' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|uuid|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percentage' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();

        try {
            // Get series and correlative
            $series = $this->getSeriesForDocumentType($company->id, $validated['document_type']);
            $correlative = $this->getNextCorrelative($company->id, $series);

            // Create invoice
            $invoice = Invoice::create([
                'company_id' => $company->id,
                'client_id' => $validated['client_id'],
                'seller_id' => $request->user()->id,
                'document_type' => $validated['document_type'],
                'series' => $series,
                'correlative' => $correlative,
                'issue_date' => $validated['issue_date'] ?? now(),
                'due_date' => $validated['due_date'] ?? null,
                'currency' => $validated['currency'] ?? 'PEN',
                'exchange_rate' => $validated['exchange_rate'] ?? 1,
                'payment_method' => $validated['payment_method'] ?? 'cash',
                'notes' => $validated['notes'] ?? null,
                'status' => 'pending',
            ]);

            // Create invoice items
            $subtotal = 0;
            $totalTax = 0;
            $totalDiscount = 0;

            foreach ($validated['items'] as $itemData) {
                $product = \App\Models\Product::find($itemData['product_id']);
                
                $quantity = $itemData['quantity'];
                $unitPrice = $itemData['unit_price'];
                $discountPercentage = $itemData['discount_percentage'] ?? 0;
                
                $grossAmount = $quantity * $unitPrice;
                $discountAmount = $grossAmount * ($discountPercentage / 100);
                $netAmount = $grossAmount - $discountAmount;
                
                // Calculate tax
                $taxPercentage = $product->igv_percentage ?? 18;
                $baseAmount = $netAmount / (1 + $taxPercentage / 100);
                $taxAmount = $netAmount - $baseAmount;

                $invoice->items()->create([
                    'product_id' => $product->id,
                    'code' => $product->code,
                    'description' => $product->name,
                    'unit_code' => $product->unit_code,
                    'unit_name' => $product->unit_name,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount_percentage' => $discountPercentage,
                    'discount_amount' => $discountAmount,
                    'subtotal' => $baseAmount,
                    'tax_type' => $product->tax_type,
                    'tax_percentage' => $taxPercentage,
                    'tax_amount' => $taxAmount,
                    'total' => $netAmount,
                ]);

                $subtotal += $baseAmount;
                $totalTax += $taxAmount;
                $totalDiscount += $discountAmount;
            }

            // Update invoice totals
            $invoice->update([
                'subtotal' => $subtotal,
                'discount_amount' => $totalDiscount,
                'tax_igv' => $totalTax,
                'total' => $subtotal + $totalTax,
            ]);

            DB::commit();

            $invoice->load(['client', 'items.product']);

            return response()->json([
                'message' => 'Factura creada exitosamente',
                'data' => $invoice,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'message' => 'Error al crear la factura',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get specific invoice
     */
    public function show(Company $company, Invoice $invoice): JsonResponse
    {
        if ($invoice->company_id !== $company->id) {
            return response()->json([
                'message' => 'Factura no encontrada',
            ], 404);
        }

        $invoice->load(['client', 'seller', 'items.product']);

        return response()->json([
            'data' => $invoice,
        ]);
    }

    /**
     * Update invoice (only if pending)
     */
    public function update(Request $request, Company $company, Invoice $invoice): JsonResponse
    {
        if ($invoice->company_id !== $company->id) {
            return response()->json([
                'message' => 'Factura no encontrada',
            ], 404);
        }

        if ($invoice->status !== 'pending') {
            return response()->json([
                'message' => 'Solo se pueden editar facturas pendientes',
            ], 422);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:500',
            'payment_method' => 'nullable|string|max:50',
        ]);

        $invoice->update($validated);

        return response()->json([
            'message' => 'Factura actualizada',
            'data' => $invoice->fresh(['client', 'items.product']),
        ]);
    }

    /**
     * Cancel invoice
     */
    public function destroy(Company $company, Invoice $invoice): JsonResponse
    {
        if ($invoice->company_id !== $company->id) {
            return response()->json([
                'message' => 'Factura no encontrada',
            ], 404);
        }

        if ($invoice->status === 'accepted') {
            return response()->json([
                'message' => 'No se puede anular una factura aceptada. Debes crear una nota de crédito.',
            ], 422);
        }

        $invoice->update(['status' => 'cancelled']);

        return response()->json([
            'message' => 'Factura anulada exitosamente',
        ]);
    }

    /**
     * Send invoice to SUNAT
     */
    public function sendToSunat(Company $company, Invoice $invoice): JsonResponse
    {
        if ($invoice->company_id !== $company->id) {
            return response()->json([
                'message' => 'Factura no encontrada',
            ], 404);
        }

        if ($invoice->status === 'accepted') {
            return response()->json([
                'message' => 'Esta factura ya fue aceptada por SUNAT',
            ], 422);
        }

        try {
            // Send to SUNAT via ApiSunat service
            $result = $this->sunatService->sendInvoice($invoice);

            $invoice->update([
                'status' => $result['success'] ? 'accepted' : 'rejected',
                'sunat_response' => $result,
                'sunat_sent_at' => now(),
            ]);

            return response()->json([
                'message' => $result['success'] 
                    ? 'Factura enviada y aceptada por SUNAT' 
                    : 'Factura rechazada por SUNAT',
                'data' => $invoice->fresh(),
                'sunat_response' => $result,
            ], $result['success'] ? 200 : 422);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al enviar a SUNAT',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Download invoice PDF
     */
    public function downloadPdf(Company $company, Invoice $invoice)
    {
        if ($invoice->company_id !== $company->id) {
            return response()->json([
                'message' => 'Factura no encontrada',
            ], 404);
        }

        // TODO: Generate PDF
        return response()->json([
            'message' => 'Funcionalidad de PDF en desarrollo',
        ], 501);
    }

    /**
     * Download invoice XML
     */
    public function downloadXml(Company $company, Invoice $invoice)
    {
        if ($invoice->company_id !== $company->id) {
            return response()->json([
                'message' => 'Factura no encontrada',
            ], 404);
        }

        // TODO: Generate XML
        return response()->json([
            'message' => 'Funcionalidad de XML en desarrollo',
        ], 501);
    }

    /**
     * Get series for document type
     */
    protected function getSeriesForDocumentType(string $companyId, string $documentType): string
    {
        // 01 = Factura -> F001
        // 03 = Boleta -> B001
        return $documentType === '01' ? 'F001' : 'B001';
    }

    /**
     * Get next correlative for series
     */
    protected function getNextCorrelative(string $companyId, string $series): int
    {
        $lastInvoice = Invoice::where('company_id', $companyId)
            ->where('series', $series)
            ->orderByDesc('correlative')
            ->first();

        return $lastInvoice ? $lastInvoice->correlative + 1 : 1;
    }
}
