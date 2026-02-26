<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function index(Request $request, $companyId = null): JsonResponse
    {
        // Use company from route if available, otherwise from user
        $companyId = $companyId ?? $request->user()->company_id;

        $query = Client::where('company_id', $companyId)
            ->with(['category', 'labels']); // Eager load category and labels

        if ($request->filled('search')) {
            $query->search($request->search);
        }
        
        if ($request->filled('category_id')) {
            $query->where('client_category_id', $request->category_id);
        }

        if ($request->filled('label_id')) {
            $query->whereHas('labels', function ($q) use ($request) {
                $q->where('client_labels.id', $request->label_id);
            });
        }

        $perPage = $request->input('per_page', 15);
        $clients = $query->latest()->paginate($perPage);

        return response()->json($clients);
    }

    public function store(Request $request, $companyId = null): JsonResponse
    {
        $companyId = $companyId ?? $request->user()->company_id;

        $validated = $request->validate([
            'document_type' => 'required|string|in:RUC,DNI,CE,PASAPORTE',
            'document_number' => [
                'required',
                'string',
                Rule::unique('clients')->where('company_id', $companyId)
            ],
            'name' => 'required|string|max:255',
            'trade_name' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
            'client_category_id' => 'nullable|exists:client_categories,id',
            'labels' => 'nullable|array',
            'labels.*' => 'exists:client_labels,id',
            'is_active' => 'boolean',
        ]);

        $client = Client::create([
            'company_id' => $companyId,
            ...collect($validated)->except('labels')->toArray()
        ]);

        if (isset($validated['labels'])) {
            $client->labels()->sync($validated['labels']);
        }

        return response()->json($client->load('labels'), 201);
    }

    public function show(Request $request, $companyId, Client $client): JsonResponse
    {
        // Route parameter handling
        if ($client->company_id !== $companyId && $client->company_id !== $request->user()->company_id) {
            abort(403);
        }
        return response()->json($client->load(['category', 'labels']));
    }

    public function update(Request $request, $companyId, Client $client): JsonResponse
    {
        // Handle potential route binding mismatch if companyId is the first param
        if (is_string($companyId) && $client->company_id !== $companyId && $client->company_id !== $request->user()->company_id) {
            abort(403);
        }

        $validated = $request->validate([
            'document_type' => 'sometimes|required|string|in:RUC,DNI,CE,PASAPORTE',
            'document_number' => [
                'sometimes',
                'required',
                'string',
                Rule::unique('clients')->where('company_id', $client->company_id)->ignore($client->id)
            ],
            'name' => 'sometimes|required|string|max:255',
            'trade_name' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
            'client_category_id' => 'nullable|exists:client_categories,id',
            'labels' => 'nullable|array',
            'labels.*' => 'exists:client_labels,id',
            'is_active' => 'boolean',
        ]);

        $client->update(collect($validated)->except('labels')->toArray());

        if (isset($validated['labels'])) {
            $client->labels()->sync($validated['labels']);
        }

        return response()->json($client->load('labels'));
    }

    public function destroy(Request $request, $companyId, Client $client): JsonResponse
    {
        if ($client->company_id !== $companyId && $client->company_id !== $request->user()->company_id) {
            abort(403);
        }

        $client->delete();

        return response()->json(null, 204);
    }
}
