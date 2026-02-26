<?php

namespace App\Http\Controllers\Api\V1\Reports;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * General sales report
     */
    public function sales(Request $request, Company $company): JsonResponse
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->format('Y-m-d'));

        $sales = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->with(['client', 'seller', 'invoice'])
            ->orderByDesc('created_at')
            ->paginate($request->input('per_page', 50));

        $totals = Sale::where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->selectRaw('
                COUNT(*) as total_transactions,
                SUM(total) as total_amount,
                SUM(tax_amount) as total_tax,
                AVG(total) as average_ticket
            ')
            ->first();

        return response()->json([
            'data' => $sales->items(),
            'meta' => [
                'current_page' => $sales->currentPage(),
                'last_page' => $sales->lastPage(),
                'per_page' => $sales->perPage(),
                'total' => $sales->total(),
            ],
            'summary' => [
                'period' => ['start' => $startDate, 'end' => $endDate],
                'total_transactions' => $totals->total_transactions ?? 0,
                'total_amount' => floatval($totals->total_amount ?? 0),
                'total_tax' => floatval($totals->total_tax ?? 0),
                'average_ticket' => floatval($totals->average_ticket ?? 0),
            ],
        ]);
    }

    /**
     * Sales by product report
     */
    public function salesByProduct(Request $request, Company $company): JsonResponse
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->format('Y-m-d'));

        $products = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.company_id', $company->id)
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->selectRaw('
                products.id,
                products.name,
                products.code,
                SUM(sale_items.quantity) as total_quantity,
                SUM(sale_items.total) as total_revenue,
                COUNT(DISTINCT sales.id) as times_sold
            ')
            ->groupBy('products.id', 'products.name', 'products.code')
            ->orderByDesc('total_revenue')
            ->limit(50)
            ->get();

        return response()->json([
            'data' => $products,
            'summary' => [
                'period' => ['start' => $startDate, 'end' => $endDate],
                'total_products' => $products->count(),
                'total_revenue' => $products->sum('total_revenue'),
            ],
        ]);
    }

    /**
     * Sales by client report
     */
    public function salesByClient(Request $request, Company $company): JsonResponse
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->format('Y-m-d'));

        $clients = Sale::join('clients', 'sales.client_id', '=', 'clients.id')
            ->where('sales.company_id', $company->id)
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->selectRaw('
                clients.id,
                clients.name,
                clients.document_number,
                COUNT(sales.id) as total_purchases,
                SUM(sales.total) as total_spent
            ')
            ->groupBy('clients.id', 'clients.name', 'clients.document_number')
            ->orderByDesc('total_spent')
            ->limit(50)
            ->get();

        return response()->json([
            'data' => $clients,
            'summary' => [
                'period' => ['start' => $startDate, 'end' => $endDate],
                'total_clients' => $clients->count(),
                'total_revenue' => $clients->sum('total_spent'),
            ],
        ]);
    }

    /**
     * Sales by seller report
     */
    public function salesBySeller(Request $request, Company $company): JsonResponse
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->format('Y-m-d'));

        $sellers = Sale::join('users', 'sales.seller_id', '=', 'users.id')
            ->where('sales.company_id', $company->id)
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->selectRaw('
                users.id,
                users.name,
                COUNT(sales.id) as total_sales,
                SUM(sales.total) as total_amount,
                AVG(sales.total) as average_ticket
            ')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total_amount')
            ->get();

        return response()->json([
            'data' => $sellers,
            'summary' => [
                'period' => ['start' => $startDate, 'end' => $endDate],
                'total_sellers' => $sellers->count(),
                'total_revenue' => $sellers->sum('total_amount'),
            ],
        ]);
    }

    /**
     * Inventory report
     */
    public function inventory(Request $request, Company $company): JsonResponse
    {
        $products = Product::where('company_id', $company->id)
            ->with(['category', 'brand'])
            ->withSum('stocks as total_stock', 'quantity')
            ->orderBy('name')
            ->paginate($request->input('per_page', 50));

        $summary = Product::where('company_id', $company->id)
            ->selectRaw('
                COUNT(*) as total_products,
                SUM(stock * purchase_price) as total_cost_value,
                SUM(stock * sale_price) as total_sale_value
            ')
            ->first();

        $lowStock = Product::where('company_id', $company->id)
            ->whereRaw('stock <= min_stock')
            ->count();

        return response()->json([
            'data' => $products->items(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
            'summary' => [
                'total_products' => $summary->total_products ?? 0,
                'total_cost_value' => floatval($summary->total_cost_value ?? 0),
                'total_sale_value' => floatval($summary->total_sale_value ?? 0),
                'low_stock_count' => $lowStock,
            ],
        ]);
    }

    /**
     * Profitability report
     */
    public function profitability(Request $request, Company $company): JsonResponse
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->format('Y-m-d'));

        $data = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.company_id', $company->id)
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->selectRaw('
                SUM(sale_items.total) as total_revenue,
                SUM(sale_items.quantity * products.purchase_price) as total_cost,
                SUM(sale_items.total - (sale_items.quantity * products.purchase_price)) as gross_profit
            ')
            ->first();

        $revenue = floatval($data->total_revenue ?? 0);
        $cost = floatval($data->total_cost ?? 0);
        $grossProfit = floatval($data->gross_profit ?? 0);
        $margin = $revenue > 0 ? ($grossProfit / $revenue) * 100 : 0;

        return response()->json([
            'data' => [
                'period' => ['start' => $startDate, 'end' => $endDate],
                'total_revenue' => $revenue,
                'total_cost' => $cost,
                'gross_profit' => $grossProfit,
                'gross_margin_percentage' => round($margin, 2),
            ],
        ]);
    }

    /**
     * SUNAT sales register
     */
    public function sunatSalesRegister(Request $request, Company $company): JsonResponse
    {
        $month = $request->input('month', Carbon::now()->format('m'));
        $year = $request->input('year', Carbon::now()->format('Y'));

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $invoices = Invoice::where('company_id', $company->id)
            ->whereIn('document_type', ['01', '03'])
            ->whereBetween('issue_date', [$startDate, $endDate])
            ->with(['client'])
            ->orderBy('issue_date')
            ->orderBy('series')
            ->orderBy('correlative')
            ->get();

        return response()->json([
            'data' => $invoices,
            'summary' => [
                'period' => ['month' => $month, 'year' => $year],
                'total_invoices' => $invoices->count(),
                'total_base' => $invoices->sum('subtotal'),
                'total_igv' => $invoices->sum('tax_igv'),
                'total' => $invoices->sum('total'),
            ],
        ]);
    }

    /**
     * SUNAT purchases register (placeholder)
     */
    public function sunatPurchasesRegister(Request $request, Company $company): JsonResponse
    {
        // Placeholder - would need purchase invoices table
        return response()->json([
            'data' => [],
            'summary' => [
                'period' => [
                    'month' => $request->input('month', Carbon::now()->format('m')),
                    'year' => $request->input('year', Carbon::now()->format('Y')),
                ],
                'total_purchases' => 0,
                'total_base' => 0,
                'total_igv' => 0,
                'total' => 0,
            ],
        ]);
    }
}
