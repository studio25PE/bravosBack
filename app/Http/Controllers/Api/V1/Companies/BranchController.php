<?php

namespace App\Http\Controllers\Api\V1\Companies;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $branches = Branch::where('company_id', $request->user()->company_id)
            ->withCount('warehouses')
            ->orderBy('is_main', 'desc')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $branches]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => [
                'required', 'string', 'max:4',
                Rule::unique('branches')->where('company_id', $request->user()->company_id)
            ],
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email',
            'ubigeo' => 'nullable|string|max:6',
            'is_main' => 'boolean',
            'is_active' => 'boolean',
        ]);

        // If setting as main, unset others
        if (!empty($validated['is_main']) && $validated['is_main']) {
            Branch::where('company_id', $request->user()->company_id)
                ->update(['is_main' => false]);
        }

        $branch = Branch::create([
            'company_id' => $request->user()->company_id,
            ...$validated
        ]);

        return response()->json(['data' => $branch], 201);
    }

    public function update(Request $request, string $companyId, string $branchId): JsonResponse
    {
        $branch = Branch::where('company_id', $request->user()->company_id)
            ->findOrFail($branchId);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'code' => [
                'sometimes', 'required', 'string', 'max:4',
                Rule::unique('branches')->where('company_id', $request->user()->company_id)->ignore($branch->id)
            ],
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email',
            'ubigeo' => 'nullable|string|max:6',
            'is_main' => 'boolean',
            'is_active' => 'boolean',
        ]);

        if (!empty($validated['is_main']) && $validated['is_main']) {
            Branch::where('company_id', $request->user()->company_id)
                ->where('id', '!=', $branch->id)
                ->update(['is_main' => false]);
        }

        $branch->update($validated);

        return response()->json(['data' => $branch]);
    }

    public function destroy(Request $request, string $companyId, string $branchId): JsonResponse
    {
        $branch = Branch::where('company_id', $request->user()->company_id)
            ->findOrFail($branchId);

        if ($branch->warehouses()->exists()) {
            return response()->json(['message' => 'No se puede eliminar una sede con almacenes asociados.'], 422);
        }

        if ($branch->is_main) {
            return response()->json(['message' => 'No se puede eliminar la sede principal.'], 422);
        }

        $branch->delete();

        return response()->json(['message' => 'Sede eliminada']);
    }
}
