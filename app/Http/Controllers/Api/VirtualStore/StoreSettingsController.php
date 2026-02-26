<?php

namespace App\Http\Controllers\Api\VirtualStore;

use App\Http\Controllers\Controller;
use App\Models\VirtualStore;
use App\Models\StoreTheme;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreSettingsController extends Controller
{
    /**
     * Get store settings for current company.
     */
    public function show(Request $request): JsonResponse
    {
        $companyId = $request->route('company');
        
        $store = VirtualStore::with(['district.province.department'])
            ->where('company_id', $companyId)
            ->first();

        if (!$store) {
            // Auto-create default store if missing
            $company = \App\Models\Company::find($companyId);
            if ($company) {
                // Generate slug from company name
                $slug = Str::slug($company->name);
                // Ensure uniqueness
                $originalSlug = $slug;
                $count = 1;
                while (VirtualStore::where('slug', $slug)->exists()) {
                    $slug = $originalSlug . '-' . $count;
                    $count++;
                }

                $store = VirtualStore::create([
                    'company_id' => $companyId,
                    'name' => $company->name,
                    'slug' => $slug,
                    'is_published' => false,
                    'primary_color' => '#3B82F6',
                    'secondary_color' => '#10B981',
                ]);
            } else {
                 return response()->json([
                    'data' => null,
                    'message' => 'Company not found'
                ], 404);
            }
        }

        return response()->json([
            'data' => $store
        ]);
    }

    /**
     * Create or update store settings.
     */
    public function update(Request $request): JsonResponse
    {
        $companyId = $request->route('company');

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('virtual_stores')->where(function ($query) use ($companyId) {
                    return $query->where('company_id', '!=', $companyId);
                }),
            ],
            'subdomain' => [
                'nullable',
                'string',
                'max:50',
                'regex:/^[a-z0-9-]+$/',
            ],
            'description' => 'nullable|string|max:500',
            'logo' => 'nullable|string|max:255',
            'favicon' => 'nullable|string|max:255',
            'theme_config' => 'nullable|array',
            'shipping_config' => 'nullable|array',
            'custom_domain' => 'nullable|string|max:100|unique:virtual_stores,custom_domain,' . $companyId . ',company_id',
            'primary_color' => 'nullable|string|max:7',
            'secondary_color' => 'nullable|string|max:7',
            'background_color' => 'nullable|string|max:7',
            'text_color' => 'nullable|string|max:7',
            'font_family' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:20',
            'instagram' => 'nullable|string|max:100',
            'facebook' => 'nullable|string|max:100',
            'tiktok' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:100',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'ubigeo' => 'nullable|string|size:6|exists:districts,id',
            'meta_title' => 'nullable|string|max:60',
            'meta_description' => 'nullable|string|max:160',
            'og_image' => 'nullable|string|max:255',
            'google_analytics_id' => 'nullable|string|max:50',
            'facebook_pixel_id' => 'nullable|string|max:50',
            'show_prices' => 'boolean',
            'show_stock' => 'boolean',
            'allow_cart' => 'boolean',
            'require_login' => 'boolean',
            'min_order_amount' => 'nullable|numeric|min:0',
            'terms_conditions' => 'nullable|string',
            'privacy_policy' => 'nullable|string',
            'checkout_require_address' => 'boolean',
            'checkout_require_document' => 'boolean',
            'payment_methods' => 'nullable|array',
            'delivery_methods' => 'nullable|array',
            'is_published' => 'boolean',
        ]);

        $store = VirtualStore::updateOrCreate(
            ['company_id' => $companyId],
            array_merge($validated, [
                'published_at' => $validated['is_published'] ?? false ? now() : null,
            ])
        );

        return response()->json([
            'data' => $store->fresh(['district.province.department']),
            'message' => 'Store settings saved successfully'
        ]);
    }

    /**
     * Customize theme settings.
     */
    public function customizeTheme(Request $request): JsonResponse
    {
        $companyId = $request->route('company');
        
        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();
        
        $validated = $request->validate([
            'config' => 'required|array',
        ]);
        
        $store->update([
            'theme_config' => $validated['config']
        ]);

        return response()->json([
            'message' => 'Theme settings updated successfully',
            'store' => $store
        ]);
    }

    /**
     * Toggle store publish status.
     */
    public function togglePublish(Request $request): JsonResponse
    {
        $companyId = $request->route('company');
        
        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();
        
        $store->update([
            'is_published' => !$store->is_published,
            'published_at' => !$store->is_published ? now() : null,
        ]);

        return response()->json([
            'data' => $store,
            'message' => $store->is_published ? 'Store published' : 'Store unpublished'
        ]);
    }

    /**
     * Check if slug is available.
     */
    public function checkSlug(Request $request): JsonResponse
    {
        $slug = $request->get('slug');
        $companyId = $request->route('company');

        $exists = VirtualStore::where('slug', $slug)
            ->where('company_id', '!=', $companyId)
            ->exists();

        return response()->json([
            'available' => !$exists,
            'slug' => $slug,
        ]);
    }

    /**
     * Upload store logo.
     */
    public function uploadLogo(Request $request): JsonResponse
    {
        $companyId = $request->route('company');
        
        $request->validate([
            'logo' => 'required|image|max:2048', // Max 2MB
        ]);
        
        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();
        
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('public/stores/' . $companyId . '/logos');
            // Convert to public URL (remove public/)
            $url = str_replace('public/', 'storage/', $path);
            $fullUrl = asset($url);
            
            $store->update(['logo' => $fullUrl]);
            
            return response()->json([
                'url' => $fullUrl,
                'message' => 'Logo uploaded successfully'
            ]);
        }
        
        return response()->json(['message' => 'No file uploaded'], 400);
    }

    /**
     * Upload store favicon.
     */
    public function uploadFavicon(Request $request): JsonResponse
    {
        $companyId = $request->route('company');
        
        $request->validate([
            'favicon' => 'required|image|max:1024', // Max 1MB
        ]);
        
        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();
        
        if ($request->hasFile('favicon')) {
            $path = $request->file('favicon')->store('public/stores/' . $companyId . '/favicons');
            $url = str_replace('public/', 'storage/', $path);
            $fullUrl = asset($url);
            
            $store->update(['favicon' => $fullUrl]);
            
            return response()->json([
                'url' => $fullUrl,
                'message' => 'Favicon uploaded successfully'
            ]);
        }
        
        return response()->json(['message' => 'No file uploaded'], 400);
    }

    /**
     * Get preview URL.
     */
    public function getPreviewUrl(Request $request): JsonResponse
    {
        $companyId = $request->route('company');
        $store = VirtualStore::where('company_id', $companyId)->first();
        
        if (!$store) {
            return response()->json(['url' => null]);
        }
        
        // For development/local environment
        // Assuming Storefront runs on port 3001
        $baseUrl = config('app.storefront_url', 'http://localhost:3001');
        $url = "{$baseUrl}/tienda/{$store->subdomain}";
            
        return response()->json(['url' => $url]);
    }
}
