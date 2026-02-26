<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\StockMovement;
use App\Models\Stock;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\QueryBuilder;

class StockMovementController extends Controller
{
    /**
     * Get all stock movements for a company
     */
    public function index(Request $request, Company $company): JsonResponse
    {
        $movements = QueryBuilder::for(StockMovement::class)
            ->where('company_id', $company->id)
            ->with(['product', 'warehouse', 'user'])
            ->allowedFilters([
                'type',
                'product_id',
                'warehouse_id',
            ])
            ->allowedSorts(['created_at', 'quantity'])
            ->defaultSort('-created_at')
            ->paginate($request->input('per_page', 15));

        return response()->json($movements);
    }

    /**
     * Create a new stock movement
     */
    public function store(Request $request, Company $company): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|uuid|exists:products,id',
            'warehouse_id' => 'required|uuid|exists:warehouses,id',
            'type' => 'required|in:in,out,adjustment,transfer',
            'quantity' => 'required|numeric|min:0.01',
            'unit_cost' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string|max:255',
            'reference_type' => 'nullable|string|max:50',
            'reference_id' => 'nullable|uuid',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();

        try {
            // Get or create stock record
            $stock = Stock::firstOrCreate(
                [
                    'company_id' => $company->id,
                    'product_id' => $validated['product_id'],
                    'warehouse_id' => $validated['warehouse_id'],
                ],
                [
                    'quantity' => 0,
                    'reserved_quantity' => 0,
                ]
            );

            $previousQuantity = $stock->quantity;
            $movementQuantity = $validated['quantity'];

            // Adjust quantity based on movement type
            if ($validated['type'] === 'out') {
                $movementQuantity = -$movementQuantity;
            }

            $newQuantity = $previousQuantity + $movementQuantity;

            // Prevent negative stock
            if ($newQuantity < 0) {
                return response()->json([
                    'message' => 'Stock insuficiente para este movimiento',
                    'available' => $previousQuantity,
                ], 422);
            }

            // Update stock
            $stock->update(['quantity' => $newQuantity]);

            // Create movement record
            $movement = StockMovement::create([
                'company_id' => $company->id,
                'product_id' => $validated['product_id'],
                'warehouse_id' => $validated['warehouse_id'],
                'user_id' => $request->user()->id,
                'type' => $validated['type'],
                'quantity' => abs($validated['quantity']),
                'previous_quantity' => $previousQuantity,
                'new_quantity' => $newQuantity,
                'unit_cost' => $validated['unit_cost'] ?? 0,
                'reason' => $validated['reason'] ?? null,
                'reference_type' => $validated['reference_type'] ?? null,
                'reference_id' => $validated['reference_id'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            DB::commit();

            $movement->load(['product', 'warehouse', 'user']);

            return response()->json([
                'message' => 'Movimiento registrado exitosamente',
                'data' => $movement,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'message' => 'Error al registrar movimiento',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get specific stock movement
     */
    public function show(Company $company, StockMovement $stockMovement): JsonResponse
    {
        if ($stockMovement->company_id !== $company->id) {
            return response()->json([
                'message' => 'Movimiento no encontrado',
            ], 404);
        }

        $stockMovement->load(['product', 'warehouse', 'user']);

        return response()->json([
            'data' => $stockMovement,
        ]);
    }
}
