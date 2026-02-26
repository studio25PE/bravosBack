<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'media';

    protected $fillable = [
        'company_id',
        'uploaded_by',
        'name',
        'file_name',
        'mime_type',
        'disk',
        'path',
        'size',
        'width',
        'height',
        'alt_text',
        'collection',
        'custom_properties',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'custom_properties' => 'array',
        ];
    }

    protected $appends = ['url', 'thumbnail_url', 'human_readable_size'];

    // Accessors
    public function getUrlAttribute(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        // For now, return the same URL. Could implement thumbnail generation later
        return $this->url;
    }

    public function getHumanReadableSizeAttribute(): string
    {
        $bytes = $this->size;
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    public function getIsImageAttribute(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function getExtensionAttribute(): string
    {
        return pathinfo($this->file_name, PATHINFO_EXTENSION);
    }

    // Relationships
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'media_product')
            ->withPivot(['order', 'is_primary'])
            ->withTimestamps()
            ->orderByPivot('order');
    }

    // Scopes
    public function scopeForCompany($query, string $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeInCollection($query, string $collection)
    {
        return $query->where('collection', $collection);
    }

    public function scopeImages($query)
    {
        return $query->where('mime_type', 'like', 'image/%');
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('alt_text', 'like', "%{$term}%");
        });
    }

    // Helpers
    public function delete(): bool
    {
        // Delete the actual file from storage
        if (Storage::disk($this->disk)->exists($this->path)) {
            Storage::disk($this->disk)->delete($this->path);
        }

        // Update company storage usage
        if ($this->company_id) {
            CompanyStorage::decrementUsage($this->company_id, $this->size);
        }

        return parent::delete();
    }

    public function forceDelete(): bool
    {
        // Delete the actual file from storage
        if (Storage::disk($this->disk)->exists($this->path)) {
            Storage::disk($this->disk)->delete($this->path);
        }

        return parent::forceDelete();
    }

    public static function createFromUpload(
        string $companyId,
        string $path,
        string $originalName,
        string $mimeType,
        int $size,
        ?string $uploadedBy = null,
        string $collection = 'default',
        string $disk = 'public',
        ?int $width = null,
        ?int $height = null
    ): self {
        $media = self::create([
            'company_id' => $companyId,
            'uploaded_by' => $uploadedBy,
            'name' => $originalName,
            'file_name' => basename($path),
            'mime_type' => $mimeType,
            'disk' => $disk,
            'path' => $path,
            'size' => $size,
            'width' => $width,
            'height' => $height,
            'collection' => $collection,
        ]);

        // Update company storage usage
        CompanyStorage::incrementUsage($companyId, $size);

        return $media;
    }
}
