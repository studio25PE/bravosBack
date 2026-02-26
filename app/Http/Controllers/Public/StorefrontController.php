<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\VirtualStore;
use App\Models\Product;
use App\Models\Category;
use App\Models\StoreBanner;
use App\Models\StorePromotion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StorefrontController extends Controller
{
    /**
     * Get store by subdomain or custom domain
     */
    public function getStore(Request $request, $storeSlug = null): JsonResponse
    {
        $store = null;

        // 1. Try to find by explicit slug in route param (e.g. /api/store/my-shop)
        if ($storeSlug) {
             $store = VirtualStore::where('slug', $storeSlug)->first();
        }

        // 2. If not found or no slug provided, try by Host (custom domain)
        if (!$store) {
            $host = $request->getHost();
            
            // Check for custom domain
            $store = VirtualStore::where('custom_domain', $host)
                ->where('is_active', true)
                ->first();
            
            // 3. Check subdomain from host
            if (!$store) {
                $subdomain = explode('.', $host)[0];
                $store = VirtualStore::where('slug', $subdomain)->first();
            }
        }
        
        if (!$store) {
            return response()->json([
                'message' => 'Tienda no encontrada'
            ], 404);
        }
        
        // Check maintenance mode
        if ($store->maintenance_mode) {
            return response()->json([
                'message' => 'Tienda en mantenimiento',
                'maintenance' => true,
                'store' => [
                    'name' => $store->name,
                    'logo_url' => $store->logo_url,
                ]
            ], 503);
        }
        
        return response()->json([
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'description' => $store->description,
                'logo_url' => $store->logo_url,
                'favicon_url' => $store->favicon_url,
                'theme_config' => $store->theme_config,
                'seo_config' => $store->seo_config,
                'email' => $store->email,
                'whatsapp' => $store->whatsapp,
                'facebook' => $store->facebook,
                'instagram' => $store->instagram,
                'tiktok' => $store->tiktok,
            ]
        ]);
    }
    
    /**
     * Get store homepage data (banners, featured products, etc.)
     */
    public function getHomepage(Request $request, $storeSlug): JsonResponse
    {
        $store = $this->findStore($storeSlug);
        
        if (!$store) {
            return response()->json(['message' => 'Tienda no encontrada'], 404);
        }
        
        // Get active banners
        $banners = StoreBanner::where('store_id', $store->id)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            })
            ->orderBy('position')
            ->get();
        
        // Get featured products
        $featuredProducts = Product::where('company_id', $store->company_id)
            ->where('is_active', true)
            ->where('is_visible_in_store', true)
            ->where('is_featured', true)
            ->with(['category', 'brand'])
            ->limit(8)
            ->get()
            ->map(fn($product) => $this->formatProduct($product));
        
        // Get new arrivals
        $newArrivals = Product::where('company_id', $store->company_id)
            ->where('is_active', true)
            ->where('is_visible_in_store', true)
            ->with(['category', 'brand'])
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn($product) => $this->formatProduct($product));
        
        // Get categories with product count
        $categories = Category::where('company_id', $store->company_id)
            ->where('is_active', true)
            ->withCount(['products' => function ($query) {
                $query->where('is_active', true)
                    ->where('is_visible_in_store', true);
            }])
            // Replace invalid HAVING with has() for better compatibility
            ->whereHas('products', function ($query) {
                $query->where('is_active', true)
                    ->where('is_visible_in_store', true);
            })
            ->limit(12)
            ->get();
        
        // Get active promotions (for homepage banner)
        $promotions = StorePromotion::where('store_id', $store->id)
            ->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->limit(3)
            ->get();
        
        return response()->json([
            'banners' => $banners,
            'featured_products' => $featuredProducts,
            'new_arrivals' => $newArrivals,
            'categories' => $categories,
            'promotions' => $promotions,
        ]);
    }
    
    /**
     * Get store categories
     */
    public function getCategories(Request $request, $storeSlug): JsonResponse
    {
        $store = $this->findStore($storeSlug);
        
        if (!$store) {
            return response()->json(['message' => 'Tienda no encontrada'], 404);
        }
        
        $categories = Category::where('company_id', $store->company_id)
            ->where('is_active', true)
            ->withCount(['products' => function ($query) {
                $query->where('is_active', true)
                    ->where('is_visible_in_store', true);
            }])
            ->get()
            ->filter(fn($cat) => $cat->products_count > 0)
            ->values();
        
        return response()->json($categories);
    }
    
    /**
     * Get products listing
     */
    public function getProducts(Request $request, $storeSlug): JsonResponse
    {
        $store = $this->findStore($storeSlug);
        
        if (!$store) {
            return response()->json(['message' => 'Tienda no encontrada'], 404);
        }
        
        $query = Product::where('company_id', $store->company_id)
            ->where('is_active', true)
            ->where('is_visible_in_store', true)
            ->with(['category', 'brand', 'variants']);
        
        // Filter by category
        if ($request->has('category')) {
            $query->where('category_id', $request->category);
        }
        
        // Filter by brand
        if ($request->has('brand')) {
            $query->where('brand_id', $request->brand);
        }
        
        // Filter by price range
        if ($request->has('min_price')) {
            $query->where('sale_price', '>=', $request->min_price);
        }
        if ($request->has('max_price')) {
            $query->where('sale_price', '<=', $request->max_price);
        }
        
        // Search
        if ($request->has('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }
        
        // Sorting
        $sortBy = $request->get('sort', 'newest');
        switch ($sortBy) {
            case 'price_asc':
                $query->orderBy('sale_price', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('sale_price', 'desc');
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            case 'bestselling':
                $query->orderBy('total_sold', 'desc');
                break;
            case 'newest':
            default:
                $query->latest();
                break;
        }
        
        $products = $query->paginate($request->get('per_page', 12));
        
        // Format products
        $products->getCollection()->transform(fn($product) => $this->formatProduct($product));
        
        return response()->json($products);
    }
    
    /**
     * Get single product detail
     */
    public function getProduct(Request $request, $storeSlug, $productSlug): JsonResponse
    {
        $store = $this->findStore($storeSlug);
        
        if (!$store) {
            return response()->json(['message' => 'Tienda no encontrada'], 404);
        }
        
        $product = Product::where('company_id', $store->company_id)
            ->where('is_active', true)
            ->where('is_visible_in_store', true)
            ->where(function ($query) use ($productSlug) {
                $query->where('slug', $productSlug)
                    ->orWhere('id', $productSlug);
            })
            ->with(['category', 'brand', 'variants.attributeValues', 'images'])
            ->first();
        
        if (!$product) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }
        
        // Get related products
        $relatedProducts = Product::where('company_id', $store->company_id)
            ->where('is_active', true)
            ->where('is_visible_in_store', true)
            ->where('id', '!=', $product->id)
            ->where('category_id', $product->category_id)
            ->limit(4)
            ->get()
            ->map(fn($p) => $this->formatProduct($p));
        
        return response()->json([
            'product' => $this->formatProduct($product, true),
            'related_products' => $relatedProducts,
        ]);
    }
    
    /**
     * Search products
     */
    public function searchProducts(Request $request, $storeSlug): JsonResponse
    {
        $store = $this->findStore($storeSlug);
        
        if (!$store) {
            return response()->json(['message' => 'Tienda no encontrada'], 404);
        }
        
        $search = $request->get('q', '');
        
        if (strlen($search) < 2) {
            return response()->json([
                'products' => [],
                'categories' => [],
            ]);
        }
        
        // Search products
        $products = Product::where('company_id', $store->company_id)
            ->where('is_active', true)
            ->where('is_visible_in_store', true)
            ->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            })
            ->limit(10)
            ->get()
            ->map(fn($p) => $this->formatProduct($p));
        
        // Search categories
        $categories = Category::where('company_id', $store->company_id)
            ->where('is_active', true)
            ->where('name', 'like', "%{$search}%")
            ->limit(5)
            ->get();
        
        return response()->json([
            'products' => $products,
            'categories' => $categories,
            'query' => $search,
        ]);
    }
    
    /**
     * Validate promo code
     */
    public function validatePromoCode(Request $request, $storeSlug): JsonResponse
    {
        $store = $this->findStore($storeSlug);
        
        if (!$store) {
            return response()->json(['message' => 'Tienda no encontrada'], 404);
        }
        
        $request->validate([
            'code' => 'required|string',
            'subtotal' => 'required|numeric|min:0',
        ]);
        
        $promotion = StorePromotion::where('virtual_store_id', $store->id)
            ->where('code', strtoupper($request->code))
            ->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->first();
        
        if (!$promotion) {
            return response()->json([
                'valid' => false,
                'message' => 'Codigo de promocion no valido o expirado'
            ]);
        }
        
        // Check usage limit
        if ($promotion->usage_limit && $promotion->usage_count >= $promotion->usage_limit) {
            return response()->json([
                'valid' => false,
                'message' => 'Este codigo ha alcanzado su limite de uso'
            ]);
        }
        
        // Check minimum amount
        if ($promotion->min_amount && $request->subtotal < $promotion->min_amount) {
            return response()->json([
                'valid' => false,
                'message' => "Monto minimo requerido: S/ " . number_format($promotion->min_amount, 2)
            ]);
        }
        
        // Calculate discount
        $discount = 0;
        if ($promotion->type === 'percentage') {
            $discount = $request->subtotal * ($promotion->value / 100);
            if ($promotion->max_discount) {
                $discount = min($discount, $promotion->max_discount);
            }
        } elseif ($promotion->type === 'fixed') {
            $discount = $promotion->value;
        } elseif ($promotion->type === 'free_shipping') {
            $discount = 0; // Shipping discount handled separately
        }
        
        return response()->json([
            'valid' => true,
            'promotion' => [
                'id' => $promotion->id,
                'name' => $promotion->name,
                'type' => $promotion->type,
                'value' => $promotion->value,
            ],
            'discount' => round($discount, 2),
            'message' => 'Codigo aplicado correctamente'
        ]);
    }
    
    /**
     * Find store by slug (subdomain or custom domain)
     */
    private function findStore($storeSlug): ?VirtualStore
    {
        return VirtualStore::where('slug', $storeSlug)
            ->orWhere('custom_domain', $storeSlug)
            // Allow finding unpublished stores for admin preview
            // ->where('is_active', true) 
            ->first();
    }
    
    /**
     * Format product for public display
     */
    private function formatProduct(Product $product, bool $detailed = false): array
    {
        $data = [
            'id' => $product->id,
            'slug' => $product->slug ?? $product->id,
            'sku' => $product->sku,
            'name' => $product->name,
            'short_description' => $product->short_description,
            'price' => $product->sale_price,
            'compare_at_price' => $product->purchase_price > $product->sale_price ? null : $product->purchase_price,
            'image' => $product->image,
            'category' => $product->category ? [
                'id' => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
            ] : null,
            'brand' => $product->brand ? [
                'id' => $product->brand->id,
                'name' => $product->brand->name,
            ] : null,
            'in_stock' => $product->current_stock > 0,
            'stock_quantity' => $product->track_inventory ? $product->current_stock : null,
        ];
        
        if ($detailed) {
            $data['description'] = $product->description;
            $data['images'] = $product->images ?? [$product->image];
            $data['variants'] = $product->variants->map(fn($v) => [
                'id' => $v->id,
                'sku' => $v->sku,
                'price' => $v->price ?? $product->sale_price,
                'stock' => $v->stock,
                'attributes' => $v->attributeValues,
            ]);
            $data['specifications'] = $product->specifications ?? [];
            $data['weight'] = $product->weight;
            $data['dimensions'] = [
                'length' => $product->length,
                'width' => $product->width,
                'height' => $product->height,
            ];
        }
        
        return $data;
    }
}
