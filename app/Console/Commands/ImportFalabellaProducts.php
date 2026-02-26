<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use Illuminate\Support\Facades\DB;

class ImportFalabellaProducts extends Command
{
    protected $signature = 'import:falabella';
    protected $description = 'Import products from Falabella URLs for demo user';

    protected $urls = [
        'https://www.falabella.com.pe/falabella-pe/collection/ous-refrigeracion-v2',
        'https://www.falabella.com.pe/falabella-pe/collection/ous-climatizacion',
        'https://www.falabella.com.pe/falabella-pe/collection/ous-electrodomesticos',
        'https://www.falabella.com.pe/falabella-pe/collection/ous-muebles-y-decoracion',
        'https://www.falabella.com.pe/falabella-pe/collection/ous-dormitorio',
        'https://www.falabella.com.pe/falabella-pe/collection/ous-vestuario-mujer',
        'https://www.falabella.com.pe/falabella-pe/collection/ous-lentes-de-sol',
        'https://www.falabella.com.pe/falabella-pe/collection/ous-carteras',
        'https://www.falabella.com.pe/falabella-pe/category/cat1480500/Zapatillas-urbanas-hombre',
        'https://www.falabella.com.pe/falabella-pe/category/CATG15651/Zapatillas-deportivas-hombre',
        'https://www.falabella.com.pe/falabella-pe/category/cat4100486/Shorts-y-Bermudas',
        'https://www.falabella.com.pe/falabella-pe/category/cat13870467/Ropa-de-Bano',
        'https://www.falabella.com.pe/falabella-pe/category/cat9090478/Relojes'
    ];

    public function handle()
    {
        $this->info('Starting Falabella Import...');

        // 1. Get Target User and Company
        $user = User::where('email', 'demo@bravos.pe')->first();
        if (!$user) {
            $this->error('User demo@bravos.pe not found!');
            return 1;
        }

        // Load company relationship
        $user->load('companies');
        $company = $user->companies->first(); // Take the first company
        
        if (!$company) {
            // Try to find if user is owner of a company
            $company = \App\Models\Company::where('owner_id', $user->id)->first();
            if (!$company) {
                $this->error('User has no associated company!');
                return 1;
            }
        }

        $this->info("Importing for User: {$user->name} ({$user->email})");
        $this->info("Target Company: {$company->name} (ID: {$company->id})");

        foreach ($this->urls as $url) {
            $this->info("Processing URL: {$url}");
            $this->processUrl($url, $company->id);
            sleep(2); // Be polite
        }

        $this->info('Import completed successfully!');
        return 0;
    }

    protected function processUrl($url, $companyId)
    {
        try {
            // Fetch HTML
            // Add headers to mimic browser
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
            ])->get($url);

            if ($response->failed()) {
                $this->error("Failed to fetch URL: {$url}");
                return;
            }

            $html = $response->body();

            // Extract __NEXT_DATA__
            // Regex to match <script id="__NEXT_DATA__" type="application/json">...</script>
            // Note: Falabella JSON might contain special chars so regex is safer than string slice if implemented carefully
            // But usually Str::between works well if tags are standard
            
            $jsonStr = null;
            if (preg_match('/<script id="__NEXT_DATA__" type="application\/json">(.*?)<\/script>/s', $html, $matches)) {
                $jsonStr = $matches[1];
            }

            if (!$jsonStr) {
                $this->error("Could not find __NEXT_DATA__ in {$url}");
                // Fallback attempt: look for just __NEXT_DATA__ =
                return;
            }

            $data = json_decode($jsonStr, true);
            if (!$data) {
                $this->error("Failed to decode JSON from {$url}");
                return;
            }

            // Locate Products
            // props.pageProps.initialState.search.searchResult.products
            // OR props.pageProps.results (collections sometimes differ)
            
            $products = data_get($data, 'props.pageProps.initialState.search.searchResult.products') 
                     ?? data_get($data, 'props.pageProps.results');

            if (!$products || !is_array($products)) {
                $this->warn("No products found in JSON structure for {$url}");
                return;
            }

            // Determine Category Name from URL or Breadcrumbs
            $categoryName = $this->extractCategoryName($url, $data);
            $this->info("  Target Category: {$categoryName}");

            // Create or Get Category
            $category = $this->getOrCreateCategory($categoryName, $companyId);

            $count = 0;
            foreach ($products as $item) {
                try {
                    $this->importProduct($item, $category, $companyId);
                    $count++;
                } catch (\Exception $e) {
                    $this->error("  Error importing product {$item['displayName']}: " . $e->getMessage());
                }
            }
            $this->info("  Imported {$count} products from {$url}");

        } catch (\Exception $e) {
            $this->error("Exception processing URL {$url}: " . $e->getMessage());
        }
    }

    protected function extractCategoryName($url, $data)
    {
        // Try to get from breadcrumbs
        $crumbs = data_get($data, 'props.pageProps.initialState.search.searchResult.breadcrumbs');
        if ($crumbs && count($crumbs) > 0) {
            return end($crumbs)['label'];
        }

        // Try from URL
        $segments = explode('/', parse_url($url, PHP_URL_PATH));
        $lastSegment = end($segments);
        
        // Remove 'ous-' prefix if present
        $name = str_replace('ous-', '', $lastSegment);
        // Replace dashes with spaces and capitalize
        return Str::title(str_replace('-', ' ', $name));
    }

    protected function getOrCreateCategory($name, $companyId)
    {
        // Check if exists
        $category = Category::where('company_id', $companyId)
            ->where('name', $name)
            ->first();

        if (!$category) {
            $category = Category::create([
                'company_id' => $companyId,
                'name' => $name,
                'slug' => Str::slug($name),
                'is_active' => true,
                'parent_id' => null, // Top level for now
                'description' => "Imported from Falabella"
            ]);
        }

        return $category;
    }

    protected function importProduct($item, $category, $companyId)
    {
        $name = $item['displayName'];
        $sku = $item['skuId'] ?? $item['productId'];
        
        // Check duplication
        if (Product::where('company_id', $companyId)->where('code', $sku)->exists()) {
            return; // Skip existing
        }

        // Brand
        $brandName = $item['brand'] ?? 'Generic';
        $brand = Brand::firstOrCreate(
            ['company_id' => $companyId, 'name' => $brandName],
            ['slug' => Str::slug($brandName), 'is_active' => true]
        );

        // Prices
        $prices = $item['prices'] ?? [];
        $salePrice = 0;
        $normalPrice = 0;

        foreach ($prices as $price) {
            // Convert "2,099" to 2099.00
            $amount = floatval(str_replace([',', 'S/', '$'], '', $price['price'][0] ?? '0'));
            
            if ($price['type'] === 'cmrPrice' || $price['type'] === 'internetPrice') {
                $salePrice = $amount;
            } else if ($price['type'] === 'normalPrice') {
                $normalPrice = $amount;
            }
        }
        
        if ($salePrice == 0 && $normalPrice > 0) $salePrice = $normalPrice;
        if ($normalPrice == 0 && $salePrice > 0) $normalPrice = $salePrice;

        // Image
        $imageUrl = $item['mediaUrls'][0] ?? null;
        $imagePath = null;
        
        if ($imageUrl) {
            $imagePath = $this->downloadImage($imageUrl, $sku);
        }

        // Create Product
        $product = Product::create([
            'company_id' => $companyId,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'code' => $sku,
            'barcode' => $sku, // Assuming barcode same as sku for now
            'name' => $name,
            'description' => $name, 
            'unit_code' => 'NIU', 
            'unit_name' => 'Unidad',
            'purchase_price' => $salePrice * 0.7, 
            'sale_price' => $salePrice > 0 ? $salePrice : 99.90,
            'min_stock' => 5,
            'is_service' => false,
            'is_active' => true,
            'tax_type' => 'IGV',
            'tax_percentage' => 18,
            'image' => $imagePath
        ]);

        // Create Stock in Default Warehouse
        $warehouse = \App\Models\Warehouse::firstOrCreate(
            ['company_id' => $companyId],
            ['name' => 'Almacén Principal', 'address' => 'Principal', 'is_default' => true, 'is_active' => true]
        );

        // Check if Stock model exists and has fillable quantity
        // Assuming App\Models\Stock exists
        \App\Models\Stock::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => rand(10, 50),
        ]);

        $this->info("    + Imported: {$sku} - {$name}");
    }

    protected function downloadImage($url, $sku)
    {
        try {
            $contents = Http::get($url)->body();
            $filename = "products/import_{$sku}_" . time() . ".jpg";
            Storage::disk('public')->put($filename, $contents);
            // Return relative path suitable for database (often stored as full url or relative, depends on app)
            // Bravos appears to use relative paths like 'products/image.jpg' then prepends URL in frontend? 
            // Or full URL. Let's return full URL if we can, or just relative path.
            // Based on previous file upload code: payload.image = response.data.data.path;
            
            // Let's assume relative path relative to storage root, accessible via /storage/
            return $filename;
        } catch (\Exception $e) {
            $this->error("    ! Failed to download image: {$url}");
            return null;
        }
    }
}
