<?php

namespace App\Http\Controllers\Api\V1\Reports;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Sale;
use App\Models\Invoice;
use App\Models\Client;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Get dashboard overview
     */
    public function index(Request $request, Company $company): JsonResponse
    {
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();
        $startOfWeek = Carbon::now()->startOfWeek();

        // Today's sales
        $todaySales = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereDate('created_at', $today)
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total), 0) as total')
            ->first();

        // Weekly sales
        $weeklySales = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->where('created_at', '>=', $startOfWeek)
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total), 0) as total')
            ->first();

        // Monthly sales
        $monthlySales = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->where('created_at', '>=', $startOfMonth)
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total), 0) as total')
            ->first();

        // Pending invoices
        $pendingInvoices = Invoice::where('company_id', $company->id)
            ->where('status', 'pending')
            ->count();

        // Active clients
        $activeClients = Client::where('company_id', $company->id)
            ->where('is_active', true)
            ->count();

        // Active products
        $activeProducts = Product::where('company_id', $company->id)
            ->where('is_active', true)
            ->count();

        // Low stock products
        $lowStockProducts = Product::where('company_id', $company->id)
            ->where('is_active', true)
            ->whereRaw('stock <= min_stock')
            ->count();

        return response()->json([
            'data' => [
                'today' => [
                    'sales_count' => $todaySales->count ?? 0,
                    'sales_total' => floatval($todaySales->total ?? 0),
                ],
                'week' => [
                    'sales_count' => $weeklySales->count ?? 0,
                    'sales_total' => floatval($weeklySales->total ?? 0),
                ],
                'month' => [
                    'sales_count' => $monthlySales->count ?? 0,
                    'sales_total' => floatval($monthlySales->total ?? 0),
                ],
                'pending_invoices' => $pendingInvoices,
                'active_clients' => $activeClients,
                'active_products' => $activeProducts,
                'low_stock_products' => $lowStockProducts,
            ],
        ]);
    }

    /**
     * Get dashboard stats/charts data
     */
    public function stats(Request $request, Company $company): JsonResponse
    {
        $days = $request->input('days', 30);
        $startDate = Carbon::now()->subDays($days)->startOfDay();

        // Daily sales trend
        $dailySales = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count, SUM(total) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Sales by payment method
        $byPaymentMethod = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->where('created_at', '>=', $startDate)
            ->selectRaw('payment_method, COUNT(*) as count, SUM(total) as total')
            ->groupBy('payment_method')
            ->get();

        // Top products
        $topProducts = Product::where('products.company_id', $company->id)
            ->join('sale_items', 'products.id', '=', 'sale_items.product_id')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.status', 'completed')
            ->where('sales.created_at', '>=', $startDate)
            ->selectRaw('products.id, products.name, SUM(sale_items.quantity) as qty, SUM(sale_items.total) as revenue')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        // Recent sales
        $recentSales = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->with(['client:id,name', 'seller:id,name'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return response()->json([
            'data' => [
                'daily_sales' => $dailySales,
                'by_payment_method' => $byPaymentMethod,
                'top_products' => $topProducts,
                'recent_sales' => $recentSales,
            ],
        ]);
    }
}
