<?php

namespace App\Http\Controllers\Api\V1\Billing;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DocumentSeriesController extends Controller
{
    public function index(Request $request, Company $company): JsonResponse
    {
        $series = DB::table('document_series')
            ->where('company_id', $company->id)
            ->orderBy('document_type')
            ->orderBy('series')
            ->get();

        return response()->json(['data' => $series]);
    }

    public function store(Request $request, Company $company): JsonResponse
    {
        $validated = $request->validate([
            'document_type' => 'required|string|max:2',
            'series' => 'required|string|max:4',
            'is_default' => 'boolean',
        ]);

        $id = DB::table('document_series')->insertGetId([
            'id' => \Illuminate\Support\Str::uuid(),
            'company_id' => $company->id,
            'document_type' => $validated['document_type'],
            'series' => $validated['series'],
            'current_correlative' => 0,
            'is_active' => true,
            'is_default' => $validated['is_default'] ?? false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Serie creada exitosamente',
        ], 201);
    }

    public function show(Company $company, string $documentSeries): JsonResponse
    {
        $series = DB::table('document_series')
            ->where('company_id', $company->id)
            ->where('id', $documentSeries)
            ->first();

        return response()->json(['data' => $series]);
    }

    public function update(Request $request, Company $company, string $documentSeries): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ]);

        DB::table('document_series')
            ->where('company_id', $company->id)
            ->where('id', $documentSeries)
            ->update($validated);

        return response()->json([
            'message' => 'Serie actualizada',
        ]);
    }

    public function destroy(Company $company, string $documentSeries): JsonResponse
    {
        DB::table('document_series')
            ->where('company_id', $company->id)
            ->where('id', $documentSeries)
            ->delete();

        return response()->json([
            'message' => 'Serie eliminada',
        ]);
    }
}
