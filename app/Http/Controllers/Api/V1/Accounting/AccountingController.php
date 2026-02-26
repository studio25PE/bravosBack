<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AccountingController extends Controller
{
    /**
     * Get accounts receivable
     */
    public function receivables(Request $request, Company $company): JsonResponse
    {
        $invoices = Invoice::where('company_id', $company->id)
            ->where('status', 'accepted')
            ->whereRaw('(SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payable_type = ? AND payable_id = invoices.id) < invoices.total', [Invoice::class])
            ->with(['client'])
            ->orderBy('due_date')
            ->paginate($request->input('per_page', 15));

        $totals = Invoice::where('company_id', $company->id)
            ->where('status', 'accepted')
            ->selectRaw('SUM(total) as total_invoiced')
            ->first();

        return response()->json([
            'data' => $invoices->items(),
            'meta' => [
                'current_page' => $invoices->currentPage(),
                'last_page' => $invoices->lastPage(),
                'per_page' => $invoices->perPage(),
                'total' => $invoices->total(),
            ],
            'summary' => [
                'total_receivable' => $totals->total_invoiced ?? 0,
            ],
        ]);
    }

    /**
     * Get accounts payable (placeholder - would need suppliers invoices)
     */
    public function payables(Request $request, Company $company): JsonResponse
    {
        // Placeholder - would need purchase invoices/supplier invoices table
        return response()->json([
            'data' => [],
            'meta' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 15,
                'total' => 0,
            ],
            'summary' => [
                'total_payable' => 0,
            ],
        ]);
    }

    /**
     * Register a payment for an invoice
     */
    public function registerPayment(Request $request, Company $company, string $receivable): JsonResponse
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,card,transfer,yape_plin,check',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $invoice = Invoice::where('id', $receivable)
            ->where('company_id', $company->id)
            ->firstOrFail();

        // Calculate pending amount
        $paid = DB::table('payments')
            ->where('payable_type', Invoice::class)
            ->where('payable_id', $invoice->id)
            ->sum('amount');
        
        $pending = $invoice->total - $paid;

        if ($validated['amount'] > $pending) {
            return response()->json([
                'message' => 'El monto excede el saldo pendiente',
                'pending' => $pending,
            ], 422);
        }

        // Create payment record
        DB::table('payments')->insert([
            'id' => \Illuminate\Support\Str::uuid(),
            'payable_type' => Invoice::class,
            'payable_id' => $invoice->id,
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'reference' => $validated['reference'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'paid_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Pago registrado exitosamente',
            'data' => [
                'amount_paid' => $validated['amount'],
                'new_pending' => $pending - $validated['amount'],
            ],
        ]);
    }

    /**
     * Get cash flow summary
     */
    public function cashFlow(Request $request, Company $company): JsonResponse
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));

        // Income from sales
        $income = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('total');

        // Group by payment method
        $byMethod = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('payment_method, SUM(total) as total')
            ->groupBy('payment_method')
            ->get()
            ->pluck('total', 'payment_method');

        // Daily breakdown
        $dailyData = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('DATE(created_at) as date, SUM(total) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json([
            'data' => [
                'period' => [
                    'start' => $startDate,
                    'end' => $endDate,
                ],
                'summary' => [
                    'total_income' => $income,
                    'by_payment_method' => $byMethod,
                ],
                'daily' => $dailyData,
            ],
        ]);
    }
}
