<?php

namespace App\Http\Controllers\Api\VirtualStore;

use App\Http\Controllers\Controller;
use App\Models\StoreBanner;
use App\Models\VirtualStore;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StoreBannerController extends Controller
{
    /**
     * List banners for the store.
     */
    public function index(Request $request): JsonResponse
    {
        $companyId = $request->route('company');
        
        $store = VirtualStore::where('company_id', $companyId)->first();
        
        if (!$store) {
            return response()->json(['data' => []]);
        }

        $banners = StoreBanner::where('store_id', $store->id)
            ->orderBy('sort_order')
            ->get();

        return response()->json(['data' => $banners]);
    }

    /**
     * Create a new banner.
     */
    public function store(Request $request): JsonResponse
    {
        $companyId = $request->route('company');
        
        $validated = $request->validate([
            'title' => 'nullable|string|max:100',
            'subtitle' => 'nullable|string|max:200',
            'image_desktop' => 'required|string|max:255',
            'image_mobile' => 'nullable|string|max:255',
            'link_url' => 'nullable|string|max:255',
            'button_text' => 'nullable|string|max:50',
            'button_color' => 'nullable|string|max:7',
            'position' => 'nullable|in:hero,secondary,footer',
            'is_active' => 'boolean',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
        ]);

        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();
        
        $maxOrder = StoreBanner::where('store_id', $store->id)->max('sort_order') ?? 0;

        $banner = StoreBanner::create(array_merge($validated, [
            'store_id' => $store->id,
            'sort_order' => $maxOrder + 1,
        ]));

        return response()->json([
            'data' => $banner,
            'message' => 'Banner created successfully'
        ], 201);
    }

    /**
     * Update a banner.
     */
    public function update(Request $request, string $bannerId): JsonResponse
    {
        $companyId = $request->route('company');
        
        $validated = $request->validate([
            'title' => 'nullable|string|max:100',
            'subtitle' => 'nullable|string|max:200',
            'image_desktop' => 'required|string|max:255',
            'image_mobile' => 'nullable|string|max:255',
            'link_url' => 'nullable|string|max:255',
            'button_text' => 'nullable|string|max:50',
            'button_color' => 'nullable|string|max:7',
            'position' => 'nullable|in:hero,secondary,footer',
            'is_active' => 'boolean',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
        ]);

        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();
        
        $banner = StoreBanner::where('store_id', $store->id)->findOrFail($bannerId);
        $banner->update($validated);

        return response()->json([
            'data' => $banner,
            'message' => 'Banner updated successfully'
        ]);
    }

    /**
     * Delete a banner.
     */
    public function destroy(Request $request, string $bannerId): JsonResponse
    {
        $companyId = $request->route('company');
        
        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();
        
        $banner = StoreBanner::where('store_id', $store->id)->findOrFail($bannerId);
        $banner->delete();

        return response()->json([
            'message' => 'Banner deleted successfully'
        ]);
    }

    /**
     * Reorder banners.
     */
    public function reorder(Request $request): JsonResponse
    {
        $companyId = $request->route('company');
        
        $validated = $request->validate([
            'banners' => 'required|array',
            'banners.*.id' => 'required|uuid',
            'banners.*.sort_order' => 'required|integer|min:0',
        ]);

        $store = VirtualStore::where('company_id', $companyId)->firstOrFail();

        foreach ($validated['banners'] as $item) {
            StoreBanner::where('store_id', $store->id)
                ->where('id', $item['id'])
                ->update(['sort_order' => $item['sort_order']]);
        }

        return response()->json([
            'message' => 'Banners reordered successfully'
        ]);
    }
}
