<?php

namespace App\Http\Controllers\Api\V1\Subscriptions;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SubscriptionController extends Controller
{
    public function current(Request $request): JsonResponse
    {
        $user = $request->user();
        $companyId = $user->current_company_id ?? $user->companies()->first()?->id;
        
        if (!$companyId) {
            return response()->json(['data' => null]);
        }

        $subscription = Subscription::where('company_id', $companyId)
            ->with('plan')
            ->first();

        return response()->json(['data' => $subscription]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        // Placeholder
        return response()->json([
            'message' => 'Suscripción procesada',
        ]);
    }

    public function cancel(Request $request): JsonResponse
    {
        // Placeholder
        return response()->json([
            'message' => 'Suscripción cancelada',
        ]);
    }

    public function billingHistory(Request $request): JsonResponse
    {
        return response()->json(['data' => []]);
    }
}
