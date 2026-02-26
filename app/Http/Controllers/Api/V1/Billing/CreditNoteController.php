<?php

namespace App\Http\Controllers\Api\V1\Billing;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CreditNote;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\QueryBuilder;

class CreditNoteController extends Controller
{
    /**
     * Get all credit notes for a company
     */
    public function index(Request $request, Company $company): JsonResponse
    {
        $creditNotes = QueryBuilder::for(CreditNote::class)
            ->where('company_id', $company->id)
            ->with(['client', 'invoice'])
            ->allowedFilters([
                'status',
                'client_id',
                'invoice_id',
            ])
            ->allowedSorts(['issue_date', 'total', 'created_at'])
            ->defaultSort('-created_at')
            ->paginate($request->input('per_page', 15));

        return response()->json($creditNotes);
    }

    /**
     * Create a new credit note
     */
    public function store(Request $request, Company $company): JsonResponse
    {
        $validated = $request->validate([
            'invoice_id' => 'required|uuid|exists:invoices,id',
            'reason_code' => 'required|string|max:2',
            'reason_description' => 'required|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|uuid|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        // Get original invoice
        $invoice = Invoice::where('id', $validated['invoice_id'])
            ->where('company_id', $company->id)
            ->firstOrFail();

        if ($invoice->status !== 'accepted') {
            return response()->json([
                'message' => 'Solo se pueden crear notas de crédito para facturas aceptadas por SUNAT',
            ], 422);
        }

        DB::beginTransaction();

        try {
            // Get series and correlative
            $series = $invoice->document_type === '01' ? 'FC01' : 'BC01';
            $correlative = $this->getNextCorrelative($company->id, $series);

            // Calculate totals
            $subtotal = 0;
            $taxIgv = 0;

            foreach ($validated['items'] as $item) {
                $amount = $item['quantity'] * $item['unit_price'];
                $base = $amount / 1.18;
                $tax = $amount - $base;
                $subtotal += $base;
                $taxIgv += $tax;
            }

            // Create credit note
            $creditNote = CreditNote::create([
                'company_id' => $company->id,
                'invoice_id' => $invoice->id,
                'client_id' => $invoice->client_id,
                'series' => $series,
                'correlative' => $correlative,
                'issue_date' => now(),
                'currency' => $invoice->currency,
                'reason_code' => $validated['reason_code'],
                'reason_description' => $validated['reason_description'],
                'subtotal' => $subtotal,
                'tax_igv' => $taxIgv,
                'total' => $subtotal + $taxIgv,
                'status' => 'pending',
            ]);

            DB::commit();

            $creditNote->load(['client', 'invoice']);

            return response()->json([
                'message' => 'Nota de crédito creada exitosamente',
                'data' => $creditNote,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'message' => 'Error al crear nota de crédito',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get specific credit note
     */
    public function show(Company $company, CreditNote $creditNote): JsonResponse
    {
        if ($creditNote->company_id !== $company->id) {
            return response()->json([
                'message' => 'Nota de crédito no encontrada',
            ], 404);
        }

        $creditNote->load(['client', 'invoice']);

        return response()->json([
            'data' => $creditNote,
        ]);
    }

    /**
     * Update credit note (only if pending)
     */
    public function update(Request $request, Company $company, CreditNote $creditNote): JsonResponse
    {
        if ($creditNote->company_id !== $company->id) {
            return response()->json([
                'message' => 'Nota de crédito no encontrada',
            ], 404);
        }

        if ($creditNote->status !== 'pending' && $creditNote->status !== 'draft') {
            return response()->json([
                'message' => 'Solo se pueden editar notas de crédito pendientes',
            ], 422);
        }

        $validated = $request->validate([
            'reason_description' => 'nullable|string|max:500',
        ]);

        $creditNote->update($validated);

        return response()->json([
            'message' => 'Nota de crédito actualizada',
            'data' => $creditNote->fresh(['client', 'invoice']),
        ]);
    }

    /**
     * Cancel credit note
     */
    public function destroy(Company $company, CreditNote $creditNote): JsonResponse
    {
        if ($creditNote->company_id !== $company->id) {
            return response()->json([
                'message' => 'Nota de crédito no encontrada',
            ], 404);
        }

        if ($creditNote->status === 'accepted') {
            return response()->json([
                'message' => 'No se puede anular una nota de crédito aceptada por SUNAT',
            ], 422);
        }

        $creditNote->update(['status' => 'cancelled']);

        return response()->json([
            'message' => 'Nota de crédito anulada exitosamente',
        ]);
    }

    /**
     * Get next correlative for series
     */
    protected function getNextCorrelative(string $companyId, string $series): int
    {
        $lastNote = CreditNote::where('company_id', $companyId)
            ->where('series', $series)
            ->orderByDesc('correlative')
            ->first();

        return $lastNote ? $lastNote->correlative + 1 : 1;
    }
}
