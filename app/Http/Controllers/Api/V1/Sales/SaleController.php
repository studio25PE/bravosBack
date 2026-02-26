<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;

class SaleController extends Controller
{
    /**
     * Get all sales with filters
     */
    public function index(Request $request, Company $company): JsonResponse
    {
        $query = Sale::where('company_id', $company->id)
            ->with(['client', 'seller', 'invoice', 'items.product']);

        // Date filters
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        // Period filter (today, week, month, year)
        if ($request->has('period')) {
            $period = $request->input('period');
            $now = Carbon::now();
            
            switch ($period) {
                case 'today':
                    $query->whereDate('created_at', $now->toDateString());
                    break;
                case 'yesterday':
                    $query->whereDate('created_at', $now->subDay()->toDateString());
                    break;
                case 'week':
                    $query->where('created_at', '>=', $now->startOfWeek());
                    break;
                case 'month':
                    $query->where('created_at', '>=', $now->startOfMonth());
                    break;
                case 'year':
                    $query->where('created_at', '>=', $now->startOfYear());
                    break;
            }
        }

        // Other filters
        if ($request->has('client_id')) {
            $query->where('client_id', $request->input('client_id'));
        }
        if ($request->has('seller_id')) {
            $query->where('seller_id', $request->input('seller_id'));
        }
        if ($request->has('payment_method')) {
            $query->where('payment_method', $request->input('payment_method'));
        }
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->has('document_type')) {
            $query->where('document_type', $request->input('document_type'));
        }

        // Search
        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->whereHas('client', function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('document_number', 'like', "%{$search}%");
                })
                ->orWhereHas('invoice', function($q) use ($search) {
                    $q->where('series', 'like', "%{$search}%")
                      ->orWhere('correlative', 'like', "%{$search}%");
                });
            });
        }

        // Sorting
        $sortBy = $request->input('sort_by', 'created_at');
        $sortDir = $request->input('sort_dir', 'desc');
        $query->orderBy($sortBy, $sortDir);

        $sales = $query->paginate($request->input('per_page', 20));

        // Calculate summary
        $summaryQuery = Sale::where('company_id', $company->id)
            ->where('status', 'completed');
        
        // Apply same filters to summary
        if ($request->has('date_from')) {
            $summaryQuery->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->has('date_to')) {
            $summaryQuery->whereDate('created_at', '<=', $request->input('date_to'));
        }
        if ($request->has('period')) {
            $period = $request->input('period');
            $now = Carbon::now();
            switch ($period) {
                case 'today':
                    $summaryQuery->whereDate('created_at', Carbon::today());
                    break;
                case 'week':
                    $summaryQuery->where('created_at', '>=', Carbon::now()->startOfWeek());
                    break;
                case 'month':
                    $summaryQuery->where('created_at', '>=', Carbon::now()->startOfMonth());
                    break;
            }
        }

        $summary = $summaryQuery->selectRaw('
            COUNT(*) as total_transactions,
            COALESCE(SUM(total), 0) as total_amount,
            COALESCE(SUM(tax_amount), 0) as total_tax,
            COALESCE(AVG(total), 0) as average_ticket
        ')->first();

        return response()->json([
            'data' => $sales->items(),
            'meta' => [
                'current_page' => $sales->currentPage(),
                'last_page' => $sales->lastPage(),
                'per_page' => $sales->perPage(),
                'total' => $sales->total(),
            ],
            'summary' => [
                'total_transactions' => $summary->total_transactions ?? 0,
                'total_amount' => floatval($summary->total_amount ?? 0),
                'total_tax' => floatval($summary->total_tax ?? 0),
                'average_ticket' => floatval($summary->average_ticket ?? 0),
            ],
        ]);
    }

    /**
     * Get a specific sale
     */
    public function show(Company $company, Sale $sale): JsonResponse
    {
        if ($sale->company_id !== $company->id) {
            return response()->json([
                'message' => 'Venta no encontrada',
            ], 404);
        }

        $sale->load(['client', 'seller', 'invoice', 'items.product', 'posSession']);

        return response()->json([
            'data' => $sale,
        ]);
    }

    /**
     * Update sale (only notes for completed sales)
     */
    public function update(Request $request, Company $company, Sale $sale): JsonResponse
    {
        if ($sale->company_id !== $company->id) {
            return response()->json([
                'message' => 'Venta no encontrada',
            ], 404);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        $sale->update($validated);

        return response()->json([
            'message' => 'Venta actualizada',
            'data' => $sale->fresh(['client', 'seller', 'invoice', 'items.product']),
        ]);
    }

    /**
     * Cancel/void a sale
     */
    public function destroy(Company $company, Sale $sale): JsonResponse
    {
        if ($sale->company_id !== $company->id) {
            return response()->json([
                'message' => 'Venta no encontrada',
            ], 404);
        }

        if ($sale->status === 'cancelled') {
            return response()->json([
                'message' => 'Esta venta ya fue anulada',
            ], 422);
        }

        // Check if invoice was sent to SUNAT
        if ($sale->invoice && $sale->invoice->status === 'accepted') {
            return response()->json([
                'message' => 'No se puede anular una venta con comprobante aceptado por SUNAT. Debe emitir una nota de crédito.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Update sale status
            $sale->update(['status' => 'cancelled']);

            // If there's an associated invoice, cancel it too
            if ($sale->invoice && $sale->invoice->status !== 'accepted') {
                $sale->invoice->update(['status' => 'cancelled']);
            }

            // TODO: Restore stock if needed

            DB::commit();

            return response()->json([
                'message' => 'Venta anulada exitosamente',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Error al anular la venta',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get sales statistics
     */
    public function stats(Request $request, Company $company): JsonResponse
    {
        $period = $request->input('period', 'month');
        $now = Carbon::now();

        // Determine date range based on period
        switch ($period) {
            case 'today':
                $startDate = $now->copy()->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;
            case 'week':
                $startDate = $now->copy()->startOfWeek();
                $endDate = $now->copy()->endOfWeek();
                break;
            case 'month':
                $startDate = $now->copy()->startOfMonth();
                $endDate = $now->copy()->endOfMonth();
                break;
            case 'year':
                $startDate = $now->copy()->startOfYear();
                $endDate = $now->copy()->endOfYear();
                break;
            default:
                $startDate = $now->copy()->startOfMonth();
                $endDate = $now->copy()->endOfMonth();
        }

        // Total sales
        $totals = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('
                COUNT(*) as count,
                COALESCE(SUM(total), 0) as total,
                COALESCE(SUM(tax_amount), 0) as tax,
                COALESCE(AVG(total), 0) as average
            ')
            ->first();

        // By payment method
        $byPaymentMethod = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('payment_method, COUNT(*) as count, SUM(total) as total')
            ->groupBy('payment_method')
            ->get();

        // By document type
        $byDocumentType = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('document_type, COUNT(*) as count, SUM(total) as total')
            ->groupBy('document_type')
            ->get();

        // Daily trend
        $dailyTrend = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count, SUM(total) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Hourly distribution (for today/week)
        $hourlyDistribution = [];
        if (in_array($period, ['today', 'week'])) {
            $hourlyDistribution = Sale::where('company_id', $company->id)
                ->where('status', 'completed')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw('strftime("%H", created_at) as hour, COUNT(*) as count, SUM(total) as total')
                ->groupBy('hour')
                ->orderBy('hour')
                ->get();
        }

        // Top sellers
        $topSellers = Sale::where('sales.company_id', $company->id)
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', [$startDate, $endDate])
            ->join('users', 'sales.seller_id', '=', 'users.id')
            ->selectRaw('users.id, users.name, COUNT(sales.id) as count, SUM(sales.total) as total')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        // Top products
        $topProducts = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.company_id', $company->id)
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', [$startDate, $endDate])
            ->selectRaw('products.id, products.name, products.code, SUM(sale_items.quantity) as qty, SUM(sale_items.total) as revenue')
            ->groupBy('products.id', 'products.name', 'products.code')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        return response()->json([
            'data' => [
                'period' => [
                    'name' => $period,
                    'start' => $startDate->toDateString(),
                    'end' => $endDate->toDateString(),
                ],
                'totals' => [
                    'count' => $totals->count ?? 0,
                    'total' => floatval($totals->total ?? 0),
                    'tax' => floatval($totals->tax ?? 0),
                    'average' => floatval($totals->average ?? 0),
                ],
                'by_payment_method' => $byPaymentMethod,
                'by_document_type' => $byDocumentType,
                'daily_trend' => $dailyTrend,
                'hourly_distribution' => $hourlyDistribution,
                'top_sellers' => $topSellers,
                'top_products' => $topProducts,
            ],
        ]);
    }

    /**
     * Export sales to Excel/PDF
     */
    public function export(Request $request, Company $company): JsonResponse
    {
        $format = $request->input('format', 'excel');
        $dateFrom = $request->input('date_from', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $dateTo = $request->input('date_to', Carbon::now()->format('Y-m-d'));

        $sales = Sale::where('company_id', $company->id)
            ->whereBetween('created_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->with(['client', 'seller', 'invoice'])
            ->orderBy('created_at', 'desc')
            ->get();

        // For now, return JSON data - actual export would use Laravel Excel or similar
        return response()->json([
            'message' => 'Exportación preparada',
            'data' => [
                'format' => $format,
                'period' => ['from' => $dateFrom, 'to' => $dateTo],
                'records' => $sales->count(),
                'total' => $sales->sum('total'),
                // In production, this would return a download URL
                'download_url' => null,
            ],
        ]);
    }
}
