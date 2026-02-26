<?php

namespace App\Http\Controllers\Api\V1\Companies;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Spatie\QueryBuilder\QueryBuilder;

class CompanyController extends Controller
{
    /**
     * Display a listing of companies for the authenticated user
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $companies = QueryBuilder::for(Company::class)
            ->whereHas('users', function ($query) use ($user) {
                $query->where('users.id', $user->id);
            })
            ->with(['owner', 'subscription.plan'])
            ->withCount('users')
            ->allowedFilters(['name', 'ruc', 'is_active'])
            ->allowedSorts(['name', 'created_at'])
            ->paginate($request->input('per_page', 15));

        return response()->json($companies);
    }

    /**
     * Store a newly created company
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'ruc' => 'required|string|size:11|unique:companies,ruc',
            'trade_name' => 'nullable|string|max:255',
            'address' => 'required|string|max:500',
            'ubigeo' => 'nullable|string|max:6',
            'department' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'economic_activity' => 'nullable|string|max:255',
            'logo' => 'nullable|string|max:500', // URL or path
        ]);

        $company = Company::create([
            ...$validated,
            'owner_id' => $user->id,
            'is_active' => true,
        ]);

        // Attach user to company as admin
        $company->users()->attach($user->id, [
            'role' => 'admin',
            'is_active' => true,
            'joined_at' => now(),
        ]);

        // If user has no current company, set this as current
        if (!$user->current_company_id) {
            $user->update(['current_company_id' => $company->id]);
        }

        // Assign role
        if (!$user->hasRole('company_admin')) {
            $user->assignRole('company_admin');
        }

        $company->load(['owner', 'users']);

        return response()->json([
            'message' => 'Empresa creada exitosamente',
            'company' => $company,
        ], 201);
    }

    /**
     * Display the specified company
     */
    public function show(Request $request, Company $company): JsonResponse
    {
        $user = $request->user();

        // Check if user has access to this company
        if (!$company->users->contains($user->id)) {
            return response()->json([
                'message' => 'No tienes acceso a esta empresa',
            ], 403);
        }

        $company->load([
            'owner',
            'users' => function ($query) {
                $query->wherePivot('is_active', true);
            },
            'subscription.plan',
        ]);

        return response()->json($company);
    }

    /**
     * Update the specified company
     */
    public function update(Request $request, Company $company): JsonResponse
    {
        $user = $request->user();

        // Check if user is admin of this company
        $pivot = $company->users()->where('users.id', $user->id)->first()?->pivot;
        
        if (!$pivot || $pivot->role !== 'admin') {
            return response()->json([
                'message' => 'No tienes permisos para editar esta empresa',
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'trade_name' => 'nullable|string|max:255',
            'address' => 'sometimes|string|max:500',
            'ubigeo' => 'nullable|string|max:6',
            'department' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'economic_activity' => 'nullable|string|max:255',
            'logo' => 'nullable|string|max:500',
        ]);

        $company->update($validated);

        return response()->json([
            'message' => 'Empresa actualizada exitosamente',
            'company' => $company->fresh(['owner', 'subscription.plan']),
        ]);
    }

    /**
     * Remove the specified company (soft delete)
     */
    public function destroy(Request $request, Company $company): JsonResponse
    {
        $user = $request->user();

        // Only owner can delete company
        if ($company->owner_id !== $user->id) {
            return response()->json([
                'message' => 'Solo el propietario puede eliminar la empresa',
            ], 403);
        }

        $company->delete();

        return response()->json([
            'message' => 'Empresa eliminada exitosamente',
        ]);
    }

    /**
     * Switch current company for the user
     */
    public function switch(Request $request, Company $company): JsonResponse
    {
        $user = $request->user();

        // Check if user has access to this company
        if (!$company->users->contains($user->id)) {
            return response()->json([
                'message' => 'No tienes acceso a esta empresa',
            ], 403);
        }

        $user->update(['current_company_id' => $company->id]);

        return response()->json([
            'message' => 'Empresa cambiada exitosamente',
            'company' => $company->load(['owner', 'subscription.plan']),
        ]);
    }
}
