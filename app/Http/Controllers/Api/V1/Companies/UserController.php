<?php

namespace App\Http\Controllers\Api\V1\Companies;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Spatie\QueryBuilder\QueryBuilder;

class UserController extends Controller
{
    /**
     * Display a listing of users in the company
     */
    public function index(Request $request, Company $company): JsonResponse
    {
        $this->authorize('view', $company);

        $users = QueryBuilder::for(User::class)
            ->whereHas('companies', function ($query) use ($company) {
                $query->where('companies.id', $company->id);
            })
            ->with(['roles', 'permissions'])
            ->allowedFilters(['name', 'email', 'is_active'])
            ->allowedSorts(['name', 'email', 'created_at'])
            ->paginate($request->input('per_page', 15));

        // Add pivot data for each user
        $users->getCollection()->transform(function ($user) use ($company) {
            $pivot = $user->companies()->where('companies.id', $company->id)->first()?->pivot;
            $user->company_role = $pivot?->role;
            $user->company_is_active = $pivot?->is_active;
            $user->joined_at = $pivot?->joined_at;
            return $user;
        });

        return response()->json($users);
    }

    /**
     * Store a newly created user in the company
     */
    public function store(Request $request, Company $company): JsonResponse
    {
        $this->authorize('manage', $company);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
            'phone' => 'nullable|string|max:20',
            'document_type' => 'nullable|in:DNI,RUC,CE,PASAPORTE',
            'document_number' => 'nullable|string|max:20',
            'role' => 'required|in:admin,employee,cashier,viewer',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'document_type' => $validated['document_type'] ?? null,
            'document_number' => $validated['document_number'] ?? null,
            'is_active' => true,
            'current_company_id' => $company->id,
        ]);

        // Attach user to company
        $company->users()->attach($user->id, [
            'role' => $validated['role'],
            'is_active' => true,
            'joined_at' => now(),
        ]);

        // Assign role based on company role
        $roleName = match($validated['role']) {
            'admin' => 'company_admin',
            'employee' => 'employee',
            'cashier' => 'cashier',
            default => 'viewer',
        };
        $user->assignRole($roleName);

        // Assign additional permissions if provided
        if (!empty($validated['permissions'])) {
            $user->givePermissionTo($validated['permissions']);
        }

        return response()->json([
            'message' => 'Usuario creado exitosamente',
            'user' => $user->load(['roles', 'permissions']),
        ], 201);
    }

    /**
     * Display the specified user
     */
    public function show(Request $request, Company $company, User $user): JsonResponse
    {
        $this->authorize('view', $company);

        // Check if user belongs to company
        if (!$user->companies->contains($company->id)) {
            return response()->json([
                'message' => 'Usuario no pertenece a esta empresa',
            ], 404);
        }

        $pivot = $user->companies()->where('companies.id', $company->id)->first()?->pivot;
        $user->company_role = $pivot?->role;
        $user->company_is_active = $pivot?->is_active;
        $user->joined_at = $pivot?->joined_at;

        $user->load(['roles', 'permissions']);

        return response()->json($user);
    }

    /**
     * Update the specified user
     */
    public function update(Request $request, Company $company, User $user): JsonResponse
    {
        $this->authorize('manage', $company);

        // Check if user belongs to company
        if (!$user->companies->contains($company->id)) {
            return response()->json([
                'message' => 'Usuario no pertenece a esta empresa',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:20',
            'document_type' => 'nullable|in:DNI,RUC,CE,PASAPORTE',
            'document_number' => 'nullable|string|max:20',
            'role' => 'sometimes|in:admin,employee,cashier,viewer',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        // Update user basic info
        $user->update($validated);

        // Update company role if provided
        if (isset($validated['role'])) {
            $company->users()->updateExistingPivot($user->id, [
                'role' => $validated['role'],
            ]);

            // Update role
            $user->roles()->detach();
            $roleName = match($validated['role']) {
                'admin' => 'company_admin',
                'employee' => 'employee',
                'cashier' => 'cashier',
                default => 'viewer',
            };
            $user->assignRole($roleName);
        }

        // Update permissions if provided
        if (isset($validated['permissions'])) {
            $user->syncPermissions($validated['permissions']);
        }

        return response()->json([
            'message' => 'Usuario actualizado exitosamente',
            'user' => $user->fresh(['roles', 'permissions']),
        ]);
    }

    /**
     * Remove the specified user from company
     */
    public function destroy(Request $request, Company $company, User $user): JsonResponse
    {
        $this->authorize('manage', $company);

        // Check if user belongs to company
        if (!$user->companies->contains($company->id)) {
            return response()->json([
                'message' => 'Usuario no pertenece a esta empresa',
            ], 404);
        }

        // Cannot remove owner
        if ($company->owner_id === $user->id) {
            return response()->json([
                'message' => 'No se puede eliminar al propietario de la empresa',
            ], 403);
        }

        // Detach user from company
        $company->users()->detach($user->id);

        // If user has no more companies, deactivate
        if ($user->companies()->count() === 0) {
            $user->update(['is_active' => false]);
        }

        return response()->json([
            'message' => 'Usuario eliminado de la empresa',
        ]);
    }

    /**
     * Toggle user active status in company
     */
    public function toggleStatus(Request $request, Company $company, User $user): JsonResponse
    {
        $this->authorize('manage', $company);

        // Check if user belongs to company
        if (!$user->companies->contains($company->id)) {
            return response()->json([
                'message' => 'Usuario no pertenece a esta empresa',
            ], 404);
        }

        // Cannot deactivate owner
        if ($company->owner_id === $user->id) {
            return response()->json([
                'message' => 'No se puede desactivar al propietario',
            ], 403);
        }

        $pivot = $user->companies()->where('companies.id', $company->id)->first()?->pivot;
        $newStatus = !$pivot->is_active;

        $company->users()->updateExistingPivot($user->id, [
            'is_active' => $newStatus,
        ]);

        return response()->json([
            'message' => $newStatus ? 'Usuario activado' : 'Usuario desactivado',
            'is_active' => $newStatus,
        ]);
    }
}
