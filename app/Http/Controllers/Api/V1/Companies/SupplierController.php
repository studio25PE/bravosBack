<?php

namespace App\Http\Controllers\Api\V1\Companies;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Supplier::where('company_id', $request->user()->company_id);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('trade_name', 'like', "%{$search}%")
                    ->orWhere('document_number', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $perPage = $request->input('per_page', 15);
        $suppliers = $query->latest()->paginate($perPage);

        return response()->json($suppliers);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document_type' => 'required|string|in:RUC,DNI,CE,PASAPORTE',
            'document_number' => [
                'required',
                'string',
                Rule::unique('suppliers')->where('company_id', $request->user()->company_id)
            ],
            'name' => 'required|string|max:255',
            'trade_name' => 'nullable|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
            'mobile' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'ubigeo' => 'nullable|string|max:6',
            'department' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'website' => 'nullable|url|max:255',
            'contact_person' => 'nullable|string|max:255',
            'contact_phone' => 'nullable|string|max:20',
            'contact_email' => 'nullable|email',
            'payment_terms' => 'nullable|integer|min:0',
            'credit_limit' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        $validated['company_id'] = $request->user()->company_id;

        $supplier = Supplier::create($validated);

        return response()->json([
            'message' => 'Proveedor creado correctamente',
            'data' => $supplier
        ], 201);
    }

    public function show(Request $request, string $companyId, string $supplierId): JsonResponse
    {
        $supplier = Supplier::where('company_id', $request->user()->company_id)
            ->findOrFail($supplierId);

        return response()->json(['data' => $supplier]);
    }

    public function update(Request $request, string $companyId, string $supplierId): JsonResponse
    {
        $supplier = Supplier::where('company_id', $request->user()->company_id)
            ->findOrFail($supplierId);

        $validated = $request->validate([
            'document_type' => 'sometimes|required|string|in:RUC,DNI,CE,PASAPORTE',
            'document_number' => [
                'sometimes',
                'required',
                'string',
                Rule::unique('suppliers')
                    ->where('company_id', $request->user()->company_id)
                    ->ignore($supplier->id)
            ],
            'name' => 'sometimes|required|string|max:255',
            'trade_name' => 'nullable|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
            'mobile' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'ubigeo' => 'nullable|string|max:6',
            'department' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'website' => 'nullable|url|max:255',
            'contact_person' => 'nullable|string|max:255',
            'contact_phone' => 'nullable|string|max:20',
            'contact_email' => 'nullable|email',
            'payment_terms' => 'nullable|integer|min:0',
            'credit_limit' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        $supplier->update($validated);

        return response()->json([
            'message' => 'Proveedor actualizado correctamente',
            'data' => $supplier->fresh()
        ]);
    }

    public function destroy(Request $request, string $companyId, string $supplierId): JsonResponse
    {
        $supplier = Supplier::where('company_id', $request->user()->company_id)
            ->findOrFail($supplierId);

        $supplier->delete();

        return response()->json([
            'message' => 'Proveedor eliminado correctamente'
        ]);
    }
}
