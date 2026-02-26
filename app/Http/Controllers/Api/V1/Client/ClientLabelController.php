<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Models\ClientLabel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ClientLabelController extends Controller
{
    public function index(Request $request, $companyId = null): JsonResponse
    {
        $companyId = $companyId ?? $request->current_company_id ?? $request->user()->company_id;

        $labels = ClientLabel::where('company_id', $companyId)
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $labels]);
    }

    public function store(Request $request, $companyId = null): JsonResponse
    {
        $companyId = $companyId ?? $request->current_company_id ?? $request->user()->company_id;
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'color' => 'required|string|max:7',
            'description' => 'nullable|string',
        ]);

        // Check if label exists for company
        $exists = ClientLabel::where('company_id', $companyId)
            ->where('name', $validated['name'])
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'La etiqueta ya existe'], 422);
        }

        $label = ClientLabel::create([
            'company_id' => $companyId,
            'name' => $validated['name'],
            'color' => $validated['color'],
            'description' => $validated['description'] ?? null,
        ]);

        return response()->json(['data' => $label], 201);
    }

    public function update(Request $request, string $companyId, string $labelId): JsonResponse
    {
        // Handle route binding or raw ID
        $companyId = $companyId ?? $request->current_company_id;

        $label = ClientLabel::where('company_id', $companyId)
            ->findOrFail($labelId);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'color' => 'sometimes|required|string|max:7',
            'description' => 'nullable|string',
        ]);

        $label->update($validated);

        return response()->json(['data' => $label]);
    }

    public function destroy(Request $request, string $companyId, string $labelId): JsonResponse
    {
        $companyId = $companyId ?? $request->current_company_id;
        
        $label = ClientLabel::where('company_id', $companyId)
            ->findOrFail($labelId);

        $label->delete();

        return response()->json(['message' => 'Etiqueta eliminada']);
    }
}
