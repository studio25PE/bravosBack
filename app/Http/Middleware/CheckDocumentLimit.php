<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Company;

class CheckDocumentLimit
{
    /**
     * Verifica que la empresa no haya excedido su límite de documentos
     */
    public function handle(Request $request, Closure $next): Response
    {
        $companyId = $request->route('company') ?? $request->get('current_company_id');
        $subscription = $request->get('subscription');
        $plan = $request->get('plan');

        if (!$subscription || !$plan) {
            return $next($request);
        }

        // Solo verificar para operaciones de creación de documentos
        if (!in_array($request->method(), ['POST']) || 
            !str_contains($request->path(), 'invoices')) {
            return $next($request);
        }

        // Si el plan tiene documentos ilimitados
        if ($plan->max_documents === -1) {
            return $next($request);
        }

        $company = Company::find($companyId);
        $currentMonth = now()->format('Y-m');

        // Contar documentos del mes actual
        $documentsThisMonth = $company->invoices()
            ->whereRaw("TO_CHAR(created_at, 'YYYY-MM') = ?", [$currentMonth])
            ->count();

        if ($documentsThisMonth >= $plan->max_documents) {
            return response()->json([
                'success' => false,
                'message' => 'Document limit exceeded for your plan',
                'code' => 'DOCUMENT_LIMIT_EXCEEDED',
                'current' => $documentsThisMonth,
                'limit' => $plan->max_documents,
            ], 403);
        }

        return $next($request);
    }
}
