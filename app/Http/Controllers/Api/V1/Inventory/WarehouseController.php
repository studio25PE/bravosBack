<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class WarehouseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Warehouse::where('company_id', $request->user()->company_id)
            ->with('branch');

        if ($request->has('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $warehouses = $query->orderBy('name')->get();

        return response()->json(['data' => $warehouses]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
            'name' => 'required|string|max:255',
            'code' => [
                'nullable', 'string', 'max:10',
                Rule::unique('warehouses')->where('company_id', $request->user()->company_id)
            ],
            'address' => 'nullable|string',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ]);

        if (!empty($validated['is_default']) && $validated['is_default']) {
            Warehouse::where('company_id', $request->user()->company_id)
                ->update(['is_default' => false]);
        }

        $warehouse = Warehouse::create([
            'company_id' => $request->user()->company_id,
            ...$validated
        ]);

        return response()->json(['data' => $warehouse->load('branch')], 201);
    }

    public function update(Request $request, string $companyId, string $warehouseId): JsonResponse
    {
        $warehouse = Warehouse::where('company_id', $request->user()->company_id)
            ->findOrFail($warehouseId);

        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
            'name' => 'sometimes|required|string|max:255',
            'code' => [
                'nullable', 'string', 'max:10',
                Rule::unique('warehouses')->where('company_id', $request->user()->company_id)->ignore($warehouse->id)
            ],
            'address' => 'nullable|string',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ]);

        if (!empty($validated['is_default']) && $validated['is_default']) {
            Warehouse::where('company_id', $request->user()->company_id)
                ->where('id', '!=', $warehouse->id)
                ->update(['is_default' => false]);
        }

        $warehouse->update($validated);

        return response()->json(['data' => $warehouse->load('branch')]);
    }

    public function destroy(Request $request, string $companyId, string $warehouseId): JsonResponse
    {
        $warehouse = Warehouse::where('company_id', $request->user()->company_id)
            ->findOrFail($warehouseId);

        // Check for stocks before deleting
        if ($warehouse->stocks()->where('quantity', '>', 0)->exists()) {
            return response()->json(['message' => 'No se puede eliminar un almacén con stock.'], 422);
        }

        $warehouse->delete();

        return response()->json(['message' => 'Almacén eliminado']);
    }
}
