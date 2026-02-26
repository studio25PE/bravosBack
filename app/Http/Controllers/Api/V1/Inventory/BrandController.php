<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BrandController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, string $companyId)
    {
        $company = Company::findOrFail($companyId);
        $query = $company->brands();

        if ($request->has('search')) {
            $query->search($request->search);
        }

        if ($request->has('active')) {
            $query->where('is_active', filter_var($request->active, FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = $request->input('per_page', 15);
        return $query->orderBy('name')->paginate($perPage);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, string $companyId)
    {
        $company = Company::findOrFail($companyId);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'image' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['company_id'] = $companyId;
        $validated['slug'] = Str::slug($validated['name']);

        // Unique slug check
        $originalSlug = $validated['slug'];
        $count = 1;
        while ($company->brands()->where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = $originalSlug . '-' . $count++;
        }

        $brand = Brand::create($validated);

        return response()->json($brand, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $companyId, Brand $brand)
    {
        if ($brand->company_id !== $companyId) {
            abort(404);
        }
        return response()->json($brand);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $companyId, Brand $brand)
    {
        $company = Company::findOrFail($companyId);
        
        if ($brand->company_id !== $company->id) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'image' => 'nullable|string', 
            'is_active' => 'boolean',
        ]);

        if (isset($validated['name'])) {
            $validated['slug'] = Str::slug($validated['name']);
            // Unique slug check
            $originalSlug = $validated['slug'];
            $count = 1;
            while ($company->brands()->where('slug', $validated['slug'])->where('id', '!=', $brand->id)->exists()) {
                $validated['slug'] = $originalSlug . '-' . $count++;
            }
        }

        $brand->update($validated);

        return response()->json($brand);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $companyId, Brand $brand)
    {
        if ($brand->company_id !== $companyId) {
            abort(404);
        }

        // Check for attached products usage? Likely soft verification.
        if ($brand->products()->exists()) {
            return response()->json(['message' => 'No se puede eliminar la marca porque tiene productos asociados.'], 400);
        }

        $brand->delete();

        return response()->json(null, 204);
    }
}
