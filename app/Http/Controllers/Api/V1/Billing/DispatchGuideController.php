<?php

namespace App\Http\Controllers\Api\V1\Billing;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\DispatchGuide;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\QueryBuilder;

class DispatchGuideController extends Controller
{
    /**
     * Get all dispatch guides for a company
     */
    public function index(Request $request, Company $company): JsonResponse
    {
        $guides = QueryBuilder::for(DispatchGuide::class)
            ->where('company_id', $company->id)
            ->with(['client'])
            ->allowedFilters([
                'status',
                'type',
                'client_id',
            ])
            ->allowedSorts(['issue_date', 'created_at'])
            ->defaultSort('-created_at')
            ->paginate($request->input('per_page', 15));

        return response()->json($guides);
    }

    /**
     * Create a new dispatch guide
     */
    public function store(Request $request, Company $company): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => 'nullable|uuid|exists:clients,id',
            'type' => 'required|in:REMITENTE,TRANSPORTISTA',
            'transfer_start_date' => 'required|date',
            'transfer_reason' => 'required|string|max:2',
            'transfer_description' => 'nullable|string|max:500',
            'origin_ubigeo' => 'required|string|size:6',
            'origin_address' => 'required|string|max:500',
            'destination_ubigeo' => 'required|string|size:6',
            'destination_address' => 'required|string|max:500',
            'transport_mode' => 'required|in:01,02',
            'gross_weight' => 'nullable|numeric|min:0',
            'vehicle_plate' => 'nullable|string|max:20',
            'driver_document_type' => 'nullable|string|max:2',
            'driver_document_number' => 'nullable|string|max:20',
            'driver_license' => 'nullable|string|max:20',
            'driver_name' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|uuid|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
        ]);

        DB::beginTransaction();

        try {
            // Get series and correlative
            $series = 'T001';
            $correlative = $this->getNextCorrelative($company->id, $series);

            // Create dispatch guide
            $guide = DispatchGuide::create([
                'company_id' => $company->id,
                'client_id' => $validated['client_id'] ?? null,
                'type' => $validated['type'],
                'series' => $series,
                'correlative' => $correlative,
                'issue_date' => now(),
                'transfer_start_date' => $validated['transfer_start_date'],
                'transfer_reason' => $validated['transfer_reason'],
                'transfer_description' => $validated['transfer_description'] ?? null,
                'origin_ubigeo' => $validated['origin_ubigeo'],
                'origin_address' => $validated['origin_address'],
                'destination_ubigeo' => $validated['destination_ubigeo'],
                'destination_address' => $validated['destination_address'],
                'transport_mode' => $validated['transport_mode'],
                'gross_weight' => $validated['gross_weight'] ?? null,
                'vehicle_plate' => $validated['vehicle_plate'] ?? null,
                'driver_document_type' => $validated['driver_document_type'] ?? null,
                'driver_document_number' => $validated['driver_document_number'] ?? null,
                'driver_license' => $validated['driver_license'] ?? null,
                'driver_name' => $validated['driver_name'] ?? null,
                'status' => 'draft',
            ]);

            DB::commit();

            $guide->load(['client']);

            return response()->json([
                'message' => 'Guía de remisión creada exitosamente',
                'data' => $guide,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'message' => 'Error al crear guía de remisión',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get specific dispatch guide
     */
    public function show(Company $company, DispatchGuide $dispatchGuide): JsonResponse
    {
        if ($dispatchGuide->company_id !== $company->id) {
            return response()->json([
                'message' => 'Guía de remisión no encontrada',
            ], 404);
        }

        $dispatchGuide->load(['client']);

        return response()->json([
            'data' => $dispatchGuide,
        ]);
    }

    /**
     * Update dispatch guide
     */
    public function update(Request $request, Company $company, DispatchGuide $dispatchGuide): JsonResponse
    {
        if ($dispatchGuide->company_id !== $company->id) {
            return response()->json([
                'message' => 'Guía de remisión no encontrada',
            ], 404);
        }

        if ($dispatchGuide->status !== 'draft') {
            return response()->json([
                'message' => 'Solo se pueden editar guías en borrador',
            ], 422);
        }

        $validated = $request->validate([
            'transfer_description' => 'nullable|string|max:500',
            'driver_name' => 'nullable|string|max:255',
            'vehicle_plate' => 'nullable|string|max:20',
        ]);

        $dispatchGuide->update($validated);

        return response()->json([
            'message' => 'Guía de remisión actualizada',
            'data' => $dispatchGuide->fresh(['client']),
        ]);
    }

    /**
     * Cancel dispatch guide
     */
    public function destroy(Company $company, DispatchGuide $dispatchGuide): JsonResponse
    {
        if ($dispatchGuide->company_id !== $company->id) {
            return response()->json([
                'message' => 'Guía de remisión no encontrada',
            ], 404);
        }

        if ($dispatchGuide->status === 'accepted') {
            return response()->json([
                'message' => 'No se puede anular una guía aceptada por SUNAT',
            ], 422);
        }

        $dispatchGuide->update(['status' => 'cancelled']);

        return response()->json([
            'message' => 'Guía de remisión anulada exitosamente',
        ]);
    }

    /**
     * Get next correlative for series
     */
    protected function getNextCorrelative(string $companyId, string $series): int
    {
        $lastGuide = DispatchGuide::where('company_id', $companyId)
            ->where('series', $series)
            ->orderByDesc('correlative')
            ->first();

        return $lastGuide ? $lastGuide->correlative + 1 : 1;
    }
}
