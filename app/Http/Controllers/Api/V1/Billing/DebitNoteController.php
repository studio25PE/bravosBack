<?php

namespace App\Http\Controllers\Api\V1\Billing;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\DebitNote;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\QueryBuilder;

class DebitNoteController extends Controller
{
    /**
     * Get all debit notes for a company
     */
    public function index(Request $request, Company $company): JsonResponse
    {
        $debitNotes = QueryBuilder::for(DebitNote::class)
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

        return response()->json($debitNotes);
    }

    /**
     * Create a new debit note
     */
    public function store(Request $request, Company $company): JsonResponse
    {
        $validated = $request->validate([
            'invoice_id' => 'required|uuid|exists:invoices,id',
            'reason_code' => 'required|string|max:2',
            'reason_description' => 'required|string|max:500',
            'amount' => 'required|numeric|min:0.01',
        ]);

        // Get original invoice
        $invoice = Invoice::where('id', $validated['invoice_id'])
            ->where('company_id', $company->id)
            ->firstOrFail();

        if ($invoice->status !== 'accepted') {
            return response()->json([
                'message' => 'Solo se pueden crear notas de débito para facturas aceptadas por SUNAT',
            ], 422);
        }

        DB::beginTransaction();

        try {
            // Get series and correlative
            $series = $invoice->document_type === '01' ? 'FD01' : 'BD01';
            $correlative = $this->getNextCorrelative($company->id, $series);

            // Calculate totals
            $total = $validated['amount'];
            $base = $total / 1.18;
            $taxIgv = $total - $base;

            // Create debit note
            $debitNote = DebitNote::create([
                'company_id' => $company->id,
                'invoice_id' => $invoice->id,
                'client_id' => $invoice->client_id,
                'series' => $series,
                'correlative' => $correlative,
                'issue_date' => now(),
                'currency' => $invoice->currency,
                'reason_code' => $validated['reason_code'],
                'reason_description' => $validated['reason_description'],
                'subtotal' => $base,
                'tax_igv' => $taxIgv,
                'total' => $total,
                'status' => 'pending',
            ]);

            DB::commit();

            $debitNote->load(['client', 'invoice']);

            return response()->json([
                'message' => 'Nota de débito creada exitosamente',
                'data' => $debitNote,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'message' => 'Error al crear nota de débito',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get specific debit note
     */
    public function show(Company $company, DebitNote $debitNote): JsonResponse
    {
        if ($debitNote->company_id !== $company->id) {
            return response()->json([
                'message' => 'Nota de débito no encontrada',
            ], 404);
        }

        $debitNote->load(['client', 'invoice']);

        return response()->json([
            'data' => $debitNote,
        ]);
    }

    /**
     * Update debit note (only if pending)
     */
    public function update(Request $request, Company $company, DebitNote $debitNote): JsonResponse
    {
        if ($debitNote->company_id !== $company->id) {
            return response()->json([
                'message' => 'Nota de débito no encontrada',
            ], 404);
        }

        if ($debitNote->status !== 'pending' && $debitNote->status !== 'draft') {
            return response()->json([
                'message' => 'Solo se pueden editar notas de débito pendientes',
            ], 422);
        }

        $validated = $request->validate([
            'reason_description' => 'nullable|string|max:500',
        ]);

        $debitNote->update($validated);

        return response()->json([
            'message' => 'Nota de débito actualizada',
            'data' => $debitNote->fresh(['client', 'invoice']),
        ]);
    }

    /**
     * Cancel debit note
     */
    public function destroy(Company $company, DebitNote $debitNote): JsonResponse
    {
        if ($debitNote->company_id !== $company->id) {
            return response()->json([
                'message' => 'Nota de débito no encontrada',
            ], 404);
        }

        if ($debitNote->status === 'accepted') {
            return response()->json([
                'message' => 'No se puede anular una nota de débito aceptada por SUNAT',
            ], 422);
        }

        $debitNote->update(['status' => 'cancelled']);

        return response()->json([
            'message' => 'Nota de débito anulada exitosamente',
        ]);
    }

    /**
     * Get next correlative for series
     */
    protected function getNextCorrelative(string $companyId, string $series): int
    {
        $lastNote = DebitNote::where('company_id', $companyId)
            ->where('series', $series)
            ->orderByDesc('correlative')
            ->first();

        return $lastNote ? $lastNote->correlative + 1 : 1;
    }
}
