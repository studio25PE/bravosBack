<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\InvoiceItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function getStats(Request $request)
    {
        // TODO: Filter by current user's company when multi-tenancy is fully active.
        // For now, we assume global or company_id=null context for simplicity if not scoped.

        $currentMonth = now()->month;
        $currentYear = now()->year;
        $previousMonthDate = now()->subMonthNoOverflow();
        $previousMonth = $previousMonthDate->month;
        $previousMonthYear = $previousMonthDate->year;

        // 1. Ventas del Mes (Sum of total from Invoices + Sales where status is paid/accepted)
        $invoiceSales = Invoice::whereYear('created_at', $currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->where('sunat_status', 'accepted')
            ->sum('total');
            
        $posSales = Sale::whereYear('created_at', $currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->sum('total');
            
        $totalSalesMonth = $invoiceSales + $posSales;

        // Previous month sales for comparison
        $prevInvoiceSales = Invoice::whereYear('created_at', $previousMonthYear)
            ->whereMonth('created_at', $previousMonth)
            ->where('sunat_status', 'accepted')
            ->sum('total');
        $prevPosSales = Sale::whereYear('created_at', $previousMonthYear)
            ->whereMonth('created_at', $previousMonth)
            ->sum('total');
        $prevTotalSales = $prevInvoiceSales + $prevPosSales;

        // Calculate change percentage
        $salesChange = $prevTotalSales > 0 
            ? (($totalSalesMonth - $prevTotalSales) / $prevTotalSales) * 100 
            : ($totalSalesMonth > 0 ? 100 : 0);

        // 2. Documentos Emitidos (Count of invoices in current month)
        $invoicesCount = Invoice::whereYear('created_at', $currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->count();
        
        $prevInvoicesCount = Invoice::whereYear('created_at', $previousMonthYear)
            ->whereMonth('created_at', $previousMonth)
            ->count();
        
        $docsChange = $prevInvoicesCount > 0 
            ? (($invoicesCount - $prevInvoicesCount) / $prevInvoicesCount) * 100 
            : ($invoicesCount > 0 ? 100 : 0);

        // 3. Clientes Activos (Total active clients)
        $activeClients = Client::where('is_active', true)->count();
        
        // New clients this month
        $newClientsThisMonth = Client::whereYear('created_at', $currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->count();

        // 4. Últimos Comprobantes
        $recentInvoices = Invoice::with('client:id,name,document_number')
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($invoice) {
                return [
                    'id' => $invoice->series . '-' . $invoice->number,
                    'client' => $invoice->client ? $invoice->client->name : 'Cliente General',
                    'amount' => 'S/ ' . number_format($invoice->total, 2),
                    'status' => $invoice->sunat_status,
                    'date' => $invoice->created_at->diffForHumans(),
                ];
            });

        // 5. Productos Más Vendidos (Top 5 by quantity sold in invoices)
        $topProducts = InvoiceItem::select('product_id', DB::raw('sum(quantity) as total_qty'), DB::raw('sum(total) as total_revenue'))
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->take(5)
            ->with(['product:id,name,sale_price'])
            ->get()
            ->map(function ($item) {
                return [
                    'name' => $item->product ? $item->product->name : 'Producto Eliminado',
                    'quantity' => (int) $item->total_qty,
                    'revenue' => 'S/ ' . number_format($item->total_revenue, 2),
                ];
            });

        // 6. Ventas diarias del mes actual (para gráfico de barras)
        $dailySales = $this->getDailySalesData($currentYear, $currentMonth);

        // 7. Ventas por método de pago (para gráfico de dona)
        $salesByPaymentMethod = $this->getSalesByPaymentMethod($currentYear, $currentMonth);

        // 8. Ventas por tipo de documento (para gráfico de dona)
        $salesByDocumentType = $this->getSalesByDocumentType($currentYear, $currentMonth);

        // 9. Comparativa mensual (últimos 6 meses)
        $monthlySalesComparison = $this->getMonthlySalesComparison();

        return response()->json([
            'stats' => [
                'monthly_sales' => [
                    'value' => 'S/ ' . number_format($totalSalesMonth, 2),
                    'change' => ($salesChange >= 0 ? '+' : '') . number_format($salesChange, 1) . '%',
                    'changeType' => $salesChange > 0 ? 'positive' : ($salesChange < 0 ? 'negative' : 'neutral')
                ],
                'documents_issued' => [
                    'value' => (string) $invoicesCount,
                    'change' => ($docsChange >= 0 ? '+' : '') . number_format($docsChange, 1) . '%',
                    'changeType' => $docsChange > 0 ? 'positive' : ($docsChange < 0 ? 'negative' : 'neutral')
                ],
                'pos_sales' => [
                    'value' => 'S/ ' . number_format($posSales, 2),
                    'change' => '+0.0%',
                    'changeType' => 'neutral'
                ],
                'active_clients' => [
                    'value' => (string) $activeClients,
                    'change' => '+' . $newClientsThisMonth . ' este mes',
                    'changeType' => $newClientsThisMonth > 0 ? 'positive' : 'neutral'
                ]
            ],
            'recent_invoices' => $recentInvoices,
            'top_products' => $topProducts,
            'charts' => [
                'daily_sales' => $dailySales,
                'sales_by_payment_method' => $salesByPaymentMethod,
                'sales_by_document_type' => $salesByDocumentType,
                'monthly_comparison' => $monthlySalesComparison,
            ]
        ]);
    }

    /**
     * Get daily sales data for the current month
     */
    private function getDailySalesData(int $year, int $month): array
    {
        $startOfMonth = Carbon::create($year, $month, 1)->startOfDay();
        $endOfMonth = Carbon::create($year, $month, 1)->endOfMonth()->endOfDay();
        $daysInMonth = $startOfMonth->daysInMonth;

        // Get invoice sales by day
        $invoiceSales = Invoice::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total) as total')
            )
            ->where('sunat_status', 'accepted')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('total', 'date')
            ->toArray();

        // Get POS sales by day
        $posSales = Sale::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total) as total')
            )
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('total', 'date')
            ->toArray();

        // Build complete daily data
        $dailyData = [];
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = Carbon::create($year, $month, $day)->format('Y-m-d');
            $shortDate = Carbon::create($year, $month, $day)->format('d M');
            
            $invoiceTotal = $invoiceSales[$date] ?? 0;
            $posTotal = $posSales[$date] ?? 0;
            
            $dailyData[] = [
                'date' => $shortDate,
                'fullDate' => $date,
                'invoices' => round((float) $invoiceTotal, 2),
                'pos' => round((float) $posTotal, 2),
                'total' => round((float) $invoiceTotal + (float) $posTotal, 2),
            ];
        }

        return $dailyData;
    }

    /**
     * Get sales grouped by payment method
     */
    private function getSalesByPaymentMethod(int $year, int $month): array
    {
        $startOfMonth = Carbon::create($year, $month, 1)->startOfDay();
        $endOfMonth = Carbon::create($year, $month, 1)->endOfMonth()->endOfDay();

        // From invoices
        $invoicesByMethod = Invoice::select('payment_method', DB::raw('SUM(total) as total'))
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->whereNotNull('payment_method')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();

        // From POS sales
        $salesByMethod = Sale::select('payment_method', DB::raw('SUM(total) as total'))
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->whereNotNull('payment_method')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();

        // Merge and format
        $methods = [
            'cash' => ['name' => 'Efectivo', 'color' => '#10B981'],
            'card' => ['name' => 'Tarjeta', 'color' => '#3B82F6'],
            'transfer' => ['name' => 'Transferencia', 'color' => '#8B5CF6'],
            'yape' => ['name' => 'Yape/Plin', 'color' => '#EC4899'],
            'credit' => ['name' => 'Crédito', 'color' => '#F59E0B'],
        ];

        $result = [];
        foreach ($methods as $key => $meta) {
            $total = ($invoicesByMethod[$key] ?? 0) + ($salesByMethod[$key] ?? 0);
            if ($total > 0) {
                $result[] = [
                    'name' => $meta['name'],
                    'value' => round((float) $total, 2),
                    'color' => $meta['color'],
                ];
            }
        }

        return $result;
    }

    /**
     * Get sales grouped by document type
     */
    private function getSalesByDocumentType(int $year, int $month): array
    {
        $startOfMonth = Carbon::create($year, $month, 1)->startOfDay();
        $endOfMonth = Carbon::create($year, $month, 1)->endOfMonth()->endOfDay();

        $salesByType = Invoice::select('document_type', DB::raw('SUM(total) as total'), DB::raw('COUNT(*) as count'))
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->groupBy('document_type')
            ->get();

        $types = [
            '01' => ['name' => 'Factura', 'color' => '#3B82F6'],
            '03' => ['name' => 'Boleta', 'color' => '#10B981'],
            '07' => ['name' => 'N. Crédito', 'color' => '#F59E0B'],
            '08' => ['name' => 'N. Débito', 'color' => '#EF4444'],
        ];

        $result = [];
        foreach ($salesByType as $item) {
            $typeKey = $item->document_type;
            $meta = $types[$typeKey] ?? ['name' => 'Otro', 'color' => '#6B7280'];
            
            $result[] = [
                'name' => $meta['name'],
                'value' => round((float) $item->total, 2),
                'count' => (int) $item->count,
                'color' => $meta['color'],
            ];
        }

        return $result;
    }

    /**
     * Get monthly sales comparison (last 6 months)
     */
    private function getMonthlySalesComparison(): array
    {
        $result = [];
        
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonthsNoOverflow($i);
            $year = $date->year;
            $month = $date->month;
            $monthName = $date->locale('es')->monthName;
            
            $invoiceSales = Invoice::whereYear('created_at', $year)
                ->whereMonth('created_at', $month)
                ->where('sunat_status', 'accepted')
                ->sum('total');
                
            $posSales = Sale::whereYear('created_at', $year)
                ->whereMonth('created_at', $month)
                ->sum('total');

            $result[] = [
                'month' => ucfirst(substr($monthName, 0, 3)),
                'fullMonth' => ucfirst($monthName) . ' ' . $year,
                'invoices' => round((float) $invoiceSales, 2),
                'pos' => round((float) $posSales, 2),
                'total' => round((float) $invoiceSales + (float) $posSales, 2),
            ];
        }

        return $result;
    }
}
