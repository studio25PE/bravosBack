<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, string $companyId)
    {
        $company = Company::findOrFail($companyId);
        $query = $company->categories();

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->has('active')) {
            $query->where('is_active', filter_var($request->active, FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = $request->input('per_page', 15);
        
        // If per_page is -1 or very large, we can return all, but pagination is safer
        // We will default to pagination. To get all for a select, frontend can request a large page.
        
        return $query->orderBy('sort_order')->orderBy('name')->paginate($perPage);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, string $companyId)
    {
        $company = Company::findOrFail($companyId);
        $validated = $request->validate([
            'parent_id' => [
                'nullable', 
                Rule::exists('categories', 'id')->where(function ($query) use ($company) {
                    return $query->where('company_id', $company->id);
                })
            ],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $validated['company_id'] = $company->id;
        $validated['slug'] = \Illuminate\Support\Str::slug($validated['name']);
        
        // Ensure slug uniqueness within company
        $originalSlug = $validated['slug'];
        $count = 1;
        while ($company->categories()->where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = $originalSlug . '-' . $count++;
        }

        $category = Category::create($validated);

        return response()->json($category, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $companyId, Category $category)
    {
        // $company check is redundant if we trust middleware, but for consistency:
        if ($category->company_id !== $companyId) {
            abort(404);
        }
        return response()->json($category);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $companyId, Category $category)
    {
        $company = Company::findOrFail($companyId);
        if ($category->company_id !== $company->id) {
            abort(404);
        }

        $validated = $request->validate([
            'parent_id' => [
                'nullable', 
                Rule::exists('categories', 'id')->where(function ($query) use ($company) {
                    return $query->where('company_id', $company->id);
                })
            ],
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        if (isset($validated['name'])) {
            $validated['slug'] = \Illuminate\Support\Str::slug($validated['name']);
            // Ensure slug uniqueness (excluding current)
             $originalSlug = $validated['slug'];
             $count = 1;
             while ($company->categories()->where('slug', $validated['slug'])->where('id', '!=', $category->id)->exists()) {
                 $validated['slug'] = $originalSlug . '-' . $count++;
             }
        }

        $category->update($validated);

        return response()->json($category);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $companyId, Category $category)
    {
        if ($category->company_id !== $companyId) {
            abort(404);
        }

        $category->delete();

        return response()->json(null, 204);
    }

    /**
     * Get attributes assigned to a category
     */
    public function getAttributes(string $companyId, Category $category)
    {
        if ($category->company_id !== $companyId) {
            abort(404);
        }

        return response()->json([
            'success' => true,
            'data' => $category->attributes()->with('values')->get(),
        ]);
    }

    /**
     * Sync attributes for a category
     */
    public function syncAttributes(Request $request, string $companyId, Category $category)
    {
        if ($category->company_id !== $companyId) {
            abort(404);
        }

        $validated = $request->validate([
            'attribute_ids' => 'required|array',
            'attribute_ids.*' => 'uuid|exists:attributes,id',
        ]);

        // Build sync data with pivot info
        $syncData = [];
        foreach ($validated['attribute_ids'] as $index => $attributeId) {
            $syncData[$attributeId] = [
                'sort_order' => $index,
                'is_required' => false, // Can be extended to accept per-attribute settings
            ];
        }

        $category->attributes()->sync($syncData);

        return response()->json([
            'success' => true,
            'message' => 'Atributos actualizados exitosamente',
            'data' => $category->attributes()->with('values')->get(),
        ]);
    }
}
