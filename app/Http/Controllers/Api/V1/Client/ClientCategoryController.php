<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Models\ClientCategory;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class ClientCategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ClientCategory::where('company_id', $request->user()->company_id);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where('name', 'ilike', "%{$search}%");
        }

        if ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        $categories = $query->orderBy('name')->get();

        return response()->json($categories);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:50',
            'image' => 'nullable|image|max:2048', // 2MB max
            'is_active' => 'boolean',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('client-categories', 'public');
        }

        $category = ClientCategory::create([
            'company_id' => $request->user()->company_id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'icon' => $validated['icon'] ?? null,
            'image_path' => $imagePath,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json($category, 201);
    }

    public function show(ClientCategory $category): JsonResponse
    {
        $this->authorize('view', $category);
        return response()->json($category);
    }

    public function update(Request $request, ClientCategory $clientCategory): JsonResponse
    {
        // Simple auth check for company ownership if policy not ready
        if ($clientCategory->company_id !== $request->user()->company_id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:50',
            'image' => 'nullable|image|max:2048',
            'is_active' => 'boolean',
        ]);

        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($clientCategory->image_path) {
                Storage::disk('public')->delete($clientCategory->image_path);
            }
            $clientCategory->image_path = $request->file('image')->store('client-categories', 'public');
        }

        $clientCategory->update($request->only(['name', 'description', 'icon', 'is_active']));
        // Force save for image_path if it was set directly
        if ($request->hasFile('image')) {
            $clientCategory->save();
        }

        return response()->json($clientCategory);
    }

    public function destroy(Request $request, ClientCategory $clientCategory): JsonResponse
    {
        if ($clientCategory->company_id !== $request->user()->company_id) {
            abort(403);
        }
        
        if ($clientCategory->clients()->exists()) {
             return response()->json(['message' => 'No se puede eliminar una categoría que tiene clientes asignados.'], 422);
        }

        if ($clientCategory->image_path) {
            Storage::disk('public')->delete($clientCategory->image_path);
        }

        $clientCategory->delete();

        return response()->json(null, 204);
    }
}
