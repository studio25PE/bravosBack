<?php

namespace App\Http\Controllers\Api\V1\POS;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CashRegister;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Spatie\QueryBuilder\QueryBuilder;

class CashRegisterController extends Controller
{
    /**
     * Get all cash registers for a company
     */
    public function index(Request $request, Company $company): JsonResponse
    {
        $registers = QueryBuilder::for(CashRegister::class)
            ->where('company_id', $company->id)
            ->allowedFilters(['is_active'])
            ->allowedSorts(['name', 'created_at'])
            ->defaultSort('name')
            ->paginate($request->input('per_page', 15));

        return response()->json($registers);
    }

    /**
     * Create a new cash register
     */
    public function store(Request $request, Company $company): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:20',
            'description' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        // Check if code is unique for company
        if (!empty($validated['code'])) {
            $exists = CashRegister::where('company_id', $company->id)
                ->where('code', $validated['code'])
                ->exists();
            
            if ($exists) {
                return response()->json([
                    'message' => 'El código de caja ya existe',
                ], 422);
            }
        }

        $register = CashRegister::create([
            'company_id' => $company->id,
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => 'Caja registradora creada exitosamente',
            'data' => $register,
        ], 201);
    }

    /**
     * Get specific cash register
     */
    public function show(Company $company, CashRegister $cashRegister): JsonResponse
    {
        if ($cashRegister->company_id !== $company->id) {
            return response()->json([
                'message' => 'Caja registradora no encontrada',
            ], 404);
        }

        return response()->json([
            'data' => $cashRegister,
        ]);
    }

    /**
     * Update cash register
     */
    public function update(Request $request, Company $company, CashRegister $cashRegister): JsonResponse
    {
        if ($cashRegister->company_id !== $company->id) {
            return response()->json([
                'message' => 'Caja registradora no encontrada',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:100',
            'code' => 'nullable|string|max:20',
            'description' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        // Check if code is unique (excluding current record)
        if (!empty($validated['code']) && $validated['code'] !== $cashRegister->code) {
            $exists = CashRegister::where('company_id', $company->id)
                ->where('code', $validated['code'])
                ->where('id', '!=', $cashRegister->id)
                ->exists();
            
            if ($exists) {
                return response()->json([
                    'message' => 'El código de caja ya existe',
                ], 422);
            }
        }

        $cashRegister->update($validated);

        return response()->json([
            'message' => 'Caja registradora actualizada',
            'data' => $cashRegister->fresh(),
        ]);
    }

    /**
     * Delete cash register
     */
    public function destroy(Company $company, CashRegister $cashRegister): JsonResponse
    {
        if ($cashRegister->company_id !== $company->id) {
            return response()->json([
                'message' => 'Caja registradora no encontrada',
            ], 404);
        }

        // Check if there are active sessions
        $hasActiveSessions = $cashRegister->sessions()->where('status', 'open')->exists();
        if ($hasActiveSessions) {
            return response()->json([
                'message' => 'No se puede eliminar una caja con sesiones activas',
            ], 422);
        }

        $cashRegister->delete();

        return response()->json([
            'message' => 'Caja registradora eliminada exitosamente',
        ]);
    }
}
