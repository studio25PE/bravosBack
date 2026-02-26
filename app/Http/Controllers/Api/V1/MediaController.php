<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyStorage;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class MediaController extends Controller
{
    /**
     * List all media for the company
     */
    public function index(Request $request)
    {
        $company = $request->user()->companies()->first();
        
        $query = Media::where('company_id', $company->id)
            ->orderBy('created_at', 'desc');

        // Filter by collection
        if ($request->has('collection')) {
            $query->where('collection', $request->collection);
        }

        // Filter by type (images only)
        if ($request->boolean('images_only')) {
            $query->where('mime_type', 'like', 'image/%');
        }

        // Search by name
        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('alt_text', 'like', "%{$request->search}%");
            });
        }

        $media = $query->paginate($request->input('per_page', 24));

        return response()->json([
            'success' => true,
            'data' => $media,
        ]);
    }

    /**
     * Upload a file to the media library
     */
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpeg,png,jpg,gif,webp,pdf,doc,docx,xls,xlsx|max:10240', // 10MB max
            'collection' => 'nullable|string|in:products,categories,documents,avatars,default',
            'alt_text' => 'nullable|string|max:255',
        ]);

        $company = $request->user()->companies()->first();
        $file = $request->file('file');
        $collection = $request->input('collection', 'default');

        // Check storage limit
        $storage = CompanyStorage::getOrCreate($company->id);
        if (!$storage->hasAvailableSpace($file->getSize())) {
            return response()->json([
                'success' => false,
                'message' => 'Storage limit exceeded. Please upgrade your plan or delete some files.',
                'storage' => [
                    'used' => $storage->human_readable_size,
                    'limit' => $storage->getStorageLimitMb() . ' MB',
                    'percentage' => $storage->getUsagePercentage(),
                ],
            ], 422);
        }

        // Generate unique filename
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path = "media/{$company->id}/{$collection}/{$filename}";

        // Store file
        Storage::disk('public')->put($path, file_get_contents($file));

        // Get image dimensions if it's an image
        $width = null;
        $height = null;
        if (str_starts_with($file->getMimeType(), 'image/')) {
            try {
                $imageInfo = getimagesize($file->getPathname());
                if ($imageInfo) {
                    $width = $imageInfo[0];
                    $height = $imageInfo[1];
                }
            } catch (\Exception $e) {
                // Ignore dimension errors
            }
        }

        // Create media record
        $media = Media::create([
            'company_id' => $company->id,
            'uploaded_by' => $request->user()->id,
            'name' => $file->getClientOriginalName(),
            'file_name' => $filename,
            'mime_type' => $file->getMimeType(),
            'disk' => 'public',
            'path' => $path,
            'size' => $file->getSize(),
            'width' => $width,
            'height' => $height,
            'alt_text' => $request->input('alt_text'),
            'collection' => $collection,
        ]);

        // Update storage usage
        CompanyStorage::incrementUsage($company->id, $file->getSize());

        return response()->json([
            'success' => true,
            'data' => $media,
            'message' => 'File uploaded successfully',
        ]);
    }

    /**
     * Upload multiple files at once
     */
    public function uploadMultiple(Request $request)
    {
        $request->validate([
            'files' => 'required|array|min:1|max:10',
            'files.*' => 'required|file|mimes:jpeg,png,jpg,gif,webp,pdf,doc,docx,xls,xlsx|max:10240',
            'collection' => 'nullable|string|in:products,categories,documents,avatars,default',
        ]);

        $company = $request->user()->companies()->first();
        $collection = $request->input('collection', 'default');
        $storage = CompanyStorage::getOrCreate($company->id);

        $uploaded = [];
        $errors = [];
        $totalSize = 0;

        foreach ($request->file('files') as $index => $file) {
            $totalSize += $file->getSize();
        }

        // Check total storage limit
        if (!$storage->hasAvailableSpace($totalSize)) {
            return response()->json([
                'success' => false,
                'message' => 'Storage limit would be exceeded. Please upgrade your plan or delete some files.',
                'storage' => [
                    'used' => $storage->human_readable_size,
                    'limit' => $storage->getStorageLimitMb() . ' MB',
                    'percentage' => $storage->getUsagePercentage(),
                ],
            ], 422);
        }

        foreach ($request->file('files') as $index => $file) {
            try {
                $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
                $path = "media/{$company->id}/{$collection}/{$filename}";

                Storage::disk('public')->put($path, file_get_contents($file));

                $width = null;
                $height = null;
                if (str_starts_with($file->getMimeType(), 'image/')) {
                    try {
                        $imageInfo = getimagesize($file->getPathname());
                        if ($imageInfo) {
                            $width = $imageInfo[0];
                            $height = $imageInfo[1];
                        }
                    } catch (\Exception $e) {}
                }

                $media = Media::create([
                    'company_id' => $company->id,
                    'uploaded_by' => $request->user()->id,
                    'name' => $file->getClientOriginalName(),
                    'file_name' => $filename,
                    'mime_type' => $file->getMimeType(),
                    'disk' => 'public',
                    'path' => $path,
                    'size' => $file->getSize(),
                    'width' => $width,
                    'height' => $height,
                    'collection' => $collection,
                ]);

                CompanyStorage::incrementUsage($company->id, $file->getSize());
                $uploaded[] = $media;
            } catch (\Exception $e) {
                $errors[] = [
                    'file' => $file->getClientOriginalName(),
                    'error' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'success' => count($errors) === 0,
            'data' => $uploaded,
            'errors' => $errors,
            'message' => count($uploaded) . ' files uploaded successfully',
        ]);
    }

    /**
     * Get a single media item
     */
    public function show(Request $request, string $id)
    {
        $company = $request->user()->companies()->first();
        
        $media = Media::where('company_id', $company->id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $media,
        ]);
    }

    /**
     * Update media metadata
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'alt_text' => 'nullable|string|max:255',
            'name' => 'nullable|string|max:255',
        ]);

        $company = $request->user()->companies()->first();
        
        $media = Media::where('company_id', $company->id)
            ->findOrFail($id);

        $media->update($request->only(['alt_text', 'name']));

        return response()->json([
            'success' => true,
            'data' => $media,
            'message' => 'Media updated successfully',
        ]);
    }

    /**
     * Delete a media item
     */
    public function destroy(Request $request, string $id)
    {
        $company = $request->user()->companies()->first();
        
        $media = Media::where('company_id', $company->id)
            ->findOrFail($id);

        $size = $media->size;

        // Delete file from storage
        if (Storage::disk($media->disk)->exists($media->path)) {
            Storage::disk($media->disk)->delete($media->path);
        }

        // Detach from all products
        $media->products()->detach();

        // Delete record
        $media->forceDelete();

        // Update storage usage
        CompanyStorage::decrementUsage($company->id, $size);

        return response()->json([
            'success' => true,
            'message' => 'Media deleted successfully',
        ]);
    }

    /**
     * Delete multiple media items
     */
    public function destroyMultiple(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'uuid',
        ]);

        $company = $request->user()->companies()->first();
        $deleted = 0;
        $totalSize = 0;

        $mediaItems = Media::where('company_id', $company->id)
            ->whereIn('id', $request->ids)
            ->get();

        foreach ($mediaItems as $media) {
            $totalSize += $media->size;

            if (Storage::disk($media->disk)->exists($media->path)) {
                Storage::disk($media->disk)->delete($media->path);
            }

            $media->products()->detach();
            $media->forceDelete();
            $deleted++;
        }

        CompanyStorage::decrementUsage($company->id, $totalSize, $deleted);

        return response()->json([
            'success' => true,
            'message' => "{$deleted} files deleted successfully",
        ]);
    }

    /**
     * Get storage statistics
     */
    public function storageStats(Request $request)
    {
        $company = $request->user()->companies()->first();
        $storage = CompanyStorage::getOrCreate($company->id);

        $byCollection = Media::where('company_id', $company->id)
            ->selectRaw('collection, COUNT(*) as count, SUM(size) as total_size')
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

        return response()->json([
            'success' => true,
            'data' => [
                'used_bytes' => $storage->used_bytes,
                'used_readable' => $storage->human_readable_size,
                'used_mb' => $storage->used_mb,
                'limit_mb' => $storage->getStorageLimitMb(),
                'limit_bytes' => $storage->getStorageLimit(),
                'remaining_mb' => $storage->getRemainingMb(),
                'remaining_bytes' => $storage->getRemainingBytes(),
                'percentage' => $storage->getUsagePercentage(),
                'file_count' => $storage->file_count,
                'by_collection' => $byCollection,
            ],
        ]);
    }

    /**
     * Recalculate storage usage (admin function)
     */
    public function recalculateStorage(Request $request)
    {
        $company = $request->user()->companies()->first();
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
     * Upload a temporary file (for forms before save)
     */
    public function uploadTemp(Request $request)
    {
        $request->validate([
            'file' => 'required|file|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'type' => 'nullable|string|in:product,category,company,user'
        ]);

        $file = $request->file('file');
        $type = $request->input('type', 'product');
        
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs("temp/{$type}", $filename, 'public');
        
        if (!$path) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload file'
            ], 500);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'path' => $path,
                'url' => Storage::disk('public')->url($path),
                'filename' => $filename,
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
            ]
        ]);
    }

    /**
     * Delete a temporary file
     */
    public function deleteTemp(Request $request)
    {
        $request->validate([
            'path' => 'required|string'
        ]);

        $path = $request->input('path');
        
        if (!Str::startsWith($path, 'temp/')) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid path'
            ], 400);
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        return response()->json([
            'success' => true,
            'message' => 'File deleted'
        ]);
    }

    /**
     * Move temp file to permanent storage
     */
    public static function moveTempFile(string $tempPath, string $destinationFolder): ?string
    {
        if (!Storage::disk('public')->exists($tempPath)) {
            return null;
        }

        $filename = basename($tempPath);
        $newPath = "{$destinationFolder}/{$filename}";
        
        Storage::disk('public')->move($tempPath, $newPath);
        
        return $newPath;
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }
}
