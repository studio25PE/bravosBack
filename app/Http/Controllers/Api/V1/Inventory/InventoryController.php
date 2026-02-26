<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    /**
     * Get inventory stats for the dashboard/product page.
     */
    public function stats(Request $request, Company $company)
    {
        // Total products
        $total = $company->products()->count();
        
        // Active products
        $active = $company->products()->active()->count();
        
        // Calculate Low Stock and No Stock
        // This can be heavy if many products, optimized query needed
        // Using withSum to get total stock per product
        
        $productsWithStock = $company->products()
            ->withSum('stocks as total_stock', 'quantity')
            ->select('id', 'min_stock', 'is_service')
            ->get();
            
        // Filter in memory for now (easier than complex SQL unless volume is huge)
        // Ignoring services for stock counts usually? Or assuming services have unlimited stock?
        // Assuming services don't count towards stock alerts.
        
        $lowStock = 0;
        $noStock = 0;
        
        foreach ($productsWithStock as $product) {
            if ($product->is_service) continue;
            
            $stock = (float) ($product->total_stock ?? 0);
            $minStock = (float) $product->min_stock;
            
            if ($stock <= 0) {
                $noStock++;
            } elseif ($stock <= $minStock) {
                // If 0, it falls into noStock (which is <= minStock if minStock >= 0)
                // We should separate them. Logic: 0 is Out of Stock. >0 but <= min is Low Stock.
                $lowStock++;
            }
        }
        
        return response()->json([
            'total_products' => $total,
            'active_products' => $active,
            'low_stock' => $lowStock,
            'out_of_stock' => $noStock,
        ]);
    }

    public function kardex(Request $request, Company $company)
    {
        // Placeholder for Kardex implementation
        return response()->json(['message' => 'Kardex not implemented yet'], 501);
    }

    public function stockAlerts(Request $request, Company $company)
    {
         // Placeholder for specific alerts list
         return response()->json(['message' => 'Alerts not implemented yet'], 501);
    }
}
