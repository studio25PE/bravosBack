<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Company;

class CheckSubscription
{
    /**
     * Verifica que la empresa tenga una suscripción activa
     */
    public function handle(Request $request, Closure $next): Response
    {
        $companyId = $request->route('company') ?? $request->get('current_company_id');

        if (!$companyId) {
            return $next($request);
        }

        $company = Company::with('subscription.plan')->find($companyId);

        if (!$company) {
            return response()->json([
                'success' => false,
                'message' => 'Company not found',
            ], 404);
        }

        $subscription = $company->subscription;

        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'No active subscription found',
                'code' => 'NO_SUBSCRIPTION',
            ], 403);
        }

        if ($subscription->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Subscription is not active',
                'code' => 'SUBSCRIPTION_INACTIVE',
                'status' => $subscription->status,
            ], 403);
        }

        if ($subscription->ends_at && $subscription->ends_at < now()) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription has expired',
                'code' => 'SUBSCRIPTION_EXPIRED',
                'expired_at' => $subscription->ends_at,
            ], 403);
        }

        // Agregar información de suscripción al request
        $request->merge([
            'subscription' => $subscription,
            'plan' => $subscription->plan,
        ]);

        return $next($request);
    }
}
