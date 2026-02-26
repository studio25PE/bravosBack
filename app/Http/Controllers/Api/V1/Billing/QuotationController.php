<?php

namespace App\Http\Controllers\Api\V1\Billing;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Quotation;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\QueryBuilder;

class QuotationController extends Controller
{
    /**
     * Get all quotations for a company
     */
    public function index(Request $request, Company $company): JsonResponse
    {
        $quotations = QueryBuilder::for(Quotation::class)
            ->where('company_id', $company->id)
            ->with(['client', 'seller'])
            ->allowedFilters([
                'status',
                'client_id',
                'seller_id',
            ])
            ->allowedSorts(['issue_date', 'total', 'created_at'])
            ->defaultSort('-created_at')
            ->paginate($request->input('per_page', 15));

        return response()->json($quotations);
    }

    /**
     * Create a new quotation
     */
    public function store(Request $request, Company $company): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => 'nullable|uuid|exists:clients,id',
            'validity_date' => 'nullable|date|after:today',
            'currency' => 'nullable|in:PEN,USD',
            'notes' => 'nullable|string|max:500',
            'terms' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|uuid|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percentage' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();

        try {
            // Generate quotation number
            $number = $this->generateQuotationNumber($company->id);

            // Calculate totals
            $subtotal = 0;
            $taxIgv = 0;

            foreach ($validated['items'] as $item) {
                $amount = $item['quantity'] * $item['unit_price'];
                $discount = $amount * (($item['discount_percentage'] ?? 0) / 100);
                $netAmount = $amount - $discount;
                $base = $netAmount / 1.18;
                $tax = $netAmount - $base;
                $subtotal += $base;
                $taxIgv += $tax;
            }

            // Create quotation
            $quotation = Quotation::create([
                'company_id' => $company->id,
                'client_id' => $validated['client_id'] ?? null,
                'seller_id' => $request->user()->id,
                'number' => $number,
                'issue_date' => now(),
                'validity_date' => $validated['validity_date'] ?? now()->addDays(15),
                'currency' => $validated['currency'] ?? 'PEN',
                'subtotal' => $subtotal,
                'tax_igv' => $taxIgv,
                'total' => $subtotal + $taxIgv,
                'notes' => $validated['notes'] ?? null,
                'terms' => $validated['terms'] ?? null,
                'status' => 'draft',
            ]);

            DB::commit();

            $quotation->load(['client', 'seller']);

            return response()->json([
                'message' => 'Cotización creada exitosamente',
                'data' => $quotation,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'message' => 'Error al crear cotización',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get specific quotation
     */
    public function show(Company $company, Quotation $quotation): JsonResponse
    {
        if ($quotation->company_id !== $company->id) {
            return response()->json([
                'message' => 'Cotización no encontrada',
            ], 404);
        }

        $quotation->load(['client', 'seller']);

        return response()->json([
            'data' => $quotation,
        ]);
    }

    /**
     * Update quotation
     */
    public function update(Request $request, Company $company, Quotation $quotation): JsonResponse
    {
        if ($quotation->company_id !== $company->id) {
            return response()->json([
                'message' => 'Cotización no encontrada',
            ], 404);
        }

        if (!in_array($quotation->status, ['draft', 'sent'])) {
            return response()->json([
                'message' => 'Solo se pueden editar cotizaciones en borrador o enviadas',
            ], 422);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:500',
            'terms' => 'nullable|string|max:1000',
            'validity_date' => 'nullable|date',
        ]);

        $quotation->update($validated);

        return response()->json([
            'message' => 'Cotización actualizada',
            'data' => $quotation->fresh(['client', 'seller']),
        ]);
    }

    /**
     * Delete quotation
     */
    public function destroy(Company $company, Quotation $quotation): JsonResponse
    {
        if ($quotation->company_id !== $company->id) {
            return response()->json([
                'message' => 'Cotización no encontrada',
            ], 404);
        }

        if ($quotation->status === 'converted') {
            return response()->json([
                'message' => 'No se puede eliminar una cotización convertida a factura',
            ], 422);
        }

        $quotation->delete();

        return response()->json([
            'message' => 'Cotización eliminada exitosamente',
        ]);
    }

    /**
     * Convert quotation to invoice
     */
    public function convertToInvoice(Request $request, Company $company, Quotation $quotation): JsonResponse
    {
        if ($quotation->company_id !== $company->id) {
            return response()->json([
                'message' => 'Cotización no encontrada',
            ], 404);
        }

        if ($quotation->status === 'converted') {
            return response()->json([
                'message' => 'Esta cotización ya fue convertida a factura',
            ], 422);
        }

        $validated = $request->validate([
            'document_type' => 'required|in:01,03',
        ]);

        DB::beginTransaction();

        try {
            // Get series and correlative for new invoice
            $series = $validated['document_type'] === '01' ? 'F001' : 'B001';
            $correlative = Invoice::where('company_id', $company->id)
                ->where('series', $series)
                ->max('correlative') ?? 0;
            $correlative++;

            // Create invoice from quotation
            $invoice = Invoice::create([
                'company_id' => $company->id,
                'client_id' => $quotation->client_id,
                'seller_id' => $request->user()->id,
                'document_type' => $validated['document_type'],
                'series' => $series,
                'correlative' => $correlative,
                'issue_date' => now(),
                'currency' => $quotation->currency,
                'subtotal' => $quotation->subtotal,
                'tax_igv' => $quotation->tax_igv,
                'total' => $quotation->total,
                'notes' => $quotation->notes,
                'status' => 'pending',
            ]);

            // Update quotation status
            $quotation->update([
                'status' => 'converted',
                'converted_to_invoice_id' => $invoice->id,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Cotización convertida a factura exitosamente',
                'data' => [
                    'quotation' => $quotation->fresh(),
                    'invoice' => $invoice->load(['client', 'seller']),
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'message' => 'Error al convertir cotización',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate quotation number
     */
    protected function generateQuotationNumber(string $companyId): string
    {
        $year = now()->format('Y');
        $lastQuotation = Quotation::where('company_id', $companyId)
            ->where('number', 'like', "COT-{$year}-%")
            ->orderByDesc('number')
            ->first();

        if ($lastQuotation) {
            $lastNumber = (int) substr($lastQuotation->number, -6);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return sprintf("COT-%s-%06d", $year, $newNumber);
    }
}
