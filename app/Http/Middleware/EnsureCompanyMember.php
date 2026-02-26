<?php

namespace App\Http\Middleware;

use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyMember
{
    /**
     * Verifica que el usuario pertenezca a la empresa solicitada
     */
    public function handle(Request $request, Closure $next): Response
    {
        $company = $request->route('company');
        $companyId = null;

        // Handle both model binding and raw ID
        if ($company instanceof Company) {
            $companyId = $company->id;
        } elseif (is_string($company) || is_numeric($company)) {
            $companyId = $company;
        }

        if (!$companyId) {
            return response()->json([
                'success' => false,
                'message' => 'Company ID is required',
            ], 400);
        }

        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        // Verificar si el usuario pertenece a la empresa
        $belongsToCompany = $user->companies()
            ->where('companies.id', $companyId)
            ->exists();

        if (!$belongsToCompany && !$user->hasRole('superadmin')) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have access to this company',
            ], 403);
        }

        // Agregar la empresa al request para uso posterior
        $request->merge(['current_company_id' => $companyId]);

        return $next($request);
    }
}
