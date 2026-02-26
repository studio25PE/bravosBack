<?php

namespace App\Http\Controllers\Api\V1\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyStorage;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StorageManagementController extends Controller
{
    /**
     * Get global storage statistics across all companies
     */
    public function index(Request $request): JsonResponse
    {
        $search = $request->get('search');
        $sortBy = $request->get('sort_by', 'percentage');
        $sortDir = $request->get('sort_dir', 'desc');
        $perPage = $request->get('per_page', 20);

        // Get all companies with their storage usage
        $query = Company::query()
            ->with(['subscription.plan', 'storage'])
            ->withCount('media');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('ruc', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $companies = $query->get();

        // Build storage summary for each company
        $storageSummaries = $companies->map(function ($company) {
            $storage = CompanyStorage::getOrCreate($company->id);
            $plan = $company->getCurrentPlan();
            
            $limitBytes = $plan ? ($plan->storage_limit_mb * 1024 * 1024) : (100 * 1024 * 1024);
            $percentage = $limitBytes > 0 ? round(($storage->used_bytes / $limitBytes) * 100, 2) : 0;
            
            return [
                'id' => $company->id,
                'name' => $company->name,
                'ruc' => $company->ruc,
                'plan' => $plan?->name ?? 'Sin Plan',
                'plan_id' => $plan?->id,
                'used_bytes' => $storage->used_bytes,
                'used_readable' => $storage->human_readable_size,
                'limit_bytes' => $limitBytes,
                'limit_readable' => $this->formatBytes($limitBytes),
                'file_count' => $storage->file_count,
                'percentage' => $percentage,
                'status' => $company->status,
                'created_at' => $company->created_at,
            ];
        });

        // Sort the collection
        if ($sortDir === 'asc') {
            $storageSummaries = $storageSummaries->sortBy($sortBy);
        } else {
            $storageSummaries = $storageSummaries->sortByDesc($sortBy);
        }

        // Calculate global totals
        $totalUsedBytes = $storageSummaries->sum('used_bytes');
        $totalLimitBytes = $storageSummaries->sum('limit_bytes');
        $totalFiles = $storageSummaries->sum('file_count');
        $companiesNearLimit = $storageSummaries->where('percentage', '>=', 80)->count();
        $companiesOverLimit = $storageSummaries->where('percentage', '>=', 100)->count();

        // Paginate manually
        $page = $request->get('page', 1);
        $paginatedItems = $storageSummaries->forPage($page, $perPage)->values();

        return response()->json([
            'success' => true,
            'data' => [
                'companies' => $paginatedItems,
                'pagination' => [
                    'current_page' => (int) $page,
                    'per_page' => (int) $perPage,
                    'total' => $storageSummaries->count(),
                    'last_page' => ceil($storageSummaries->count() / $perPage),
                ],
                'totals' => [
                    'used_bytes' => $totalUsedBytes,
                    'used_readable' => $this->formatBytes($totalUsedBytes),
                    'limit_bytes' => $totalLimitBytes,
                    'limit_readable' => $this->formatBytes($totalLimitBytes),
                    'file_count' => $totalFiles,
                    'companies_count' => $storageSummaries->count(),
                    'companies_near_limit' => $companiesNearLimit,
                    'companies_over_limit' => $companiesOverLimit,
                    'global_percentage' => $totalLimitBytes > 0 
                        ? round(($totalUsedBytes / $totalLimitBytes) * 100, 2) 
                        : 0,
                ],
            ],
        ]);
    }

    /**
     * Get detailed storage info for a specific company
     */
    public function show(string $companyId): JsonResponse
    {
        $company = Company::with(['subscription.plan', 'storage'])->findOrFail($companyId);
        $storage = CompanyStorage::getOrCreate($company->id);
        $plan = $company->getCurrentPlan();
        
        // Get usage by collection
        $byCollection = Media::where('company_id', $companyId)
            ->selectRaw('collection, COUNT(*) as count, COALESCE(SUM(size), 0) as total_size')
            ->groupBy('collection')
            ->get()
            ->map(function ($item) {
                return [
                    'collection' => $item->collection,
                    'count' => $item->count,
                    'size_bytes' => $item->total_size,
                    'size_readable' => $this->formatBytes($item->total_size),
                ];
            });

        // Get usage by mime type
        $byMimeType = Media::where('company_id', $companyId)
            ->selectRaw('mime_type, COUNT(*) as count, COALESCE(SUM(size), 0) as total_size')
            ->groupBy('mime_type')
            ->get()
            ->map(function ($item) {
                return [
                    'mime_type' => $item->mime_type,
                    'count' => $item->count,
                    'size_bytes' => $item->total_size,
                    'size_readable' => $this->formatBytes($item->total_size),
                ];
            });

        // Get recent uploads
        $recentUploads = Media::where('company_id', $companyId)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Get largest files
        $largestFiles = Media::where('company_id', $companyId)
            ->orderBy('size', 'desc')
            ->limit(10)
            ->get();

        $limitBytes = $plan ? ($plan->storage_limit_mb * 1024 * 1024) : (100 * 1024 * 1024);
        $percentage = $limitBytes > 0 ? round(($storage->used_bytes / $limitBytes) * 100, 2) : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'company' => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'ruc' => $company->ruc,
                ],
                'plan' => [
                    'id' => $plan?->id,
                    'name' => $plan?->name ?? 'Sin Plan',
                    'storage_limit_mb' => $plan?->storage_limit_mb ?? 100,
                ],
                'storage' => [
                    'used_bytes' => $storage->used_bytes,
                    'used_readable' => $storage->human_readable_size,
                    'used_mb' => $storage->used_mb,
                    'limit_bytes' => $limitBytes,
                    'limit_readable' => $this->formatBytes($limitBytes),
                    'remaining_bytes' => max(0, $limitBytes - $storage->used_bytes),
                    'remaining_readable' => $this->formatBytes(max(0, $limitBytes - $storage->used_bytes)),
                    'file_count' => $storage->file_count,
                    'percentage' => $percentage,
                ],
                'by_collection' => $byCollection,
                'by_mime_type' => $byMimeType,
                'recent_uploads' => $recentUploads,
                'largest_files' => $largestFiles,
            ],
        ]);
    }

    /**
     * Recalculate storage for a specific company
     */
    public function recalculate(string $companyId): JsonResponse
    {
        $company = Company::findOrFail($companyId);
        $storage = CompanyStorage::recalculate($company->id);

        return response()->json([
            'success' => true,
            'message' => 'Storage recalculated successfully',
            'data' => [
                'used_bytes' => $storage->used_bytes,
                'used_readable' => $storage->human_readable_size,
                'file_count' => $storage->file_count,
            ],
        ]);
    }

    /**
     * Recalculate storage for all companies
     */
    public function recalculateAll(): JsonResponse
    {
        $companies = Company::all();
        $results = [];

        foreach ($companies as $company) {
            $storage = CompanyStorage::recalculate($company->id);
            $results[] = [
                'company_id' => $company->id,
                'company_name' => $company->name,
                'used_bytes' => $storage->used_bytes,
                'file_count' => $storage->file_count,
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'All storage recalculated successfully',
            'data' => $results,
        ]);
    }

    /**
     * Format bytes to human readable string
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }
}
