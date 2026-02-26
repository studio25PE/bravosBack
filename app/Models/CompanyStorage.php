<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyStorage extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'company_storage';

    protected $fillable = [
        'company_id',
        'used_bytes',
        'file_count',
    ];

    protected function casts(): array
    {
        return [
            'used_bytes' => 'integer',
            'file_count' => 'integer',
        ];
    }

    protected $appends = ['used_mb', 'human_readable_size'];

    // Accessors
    public function getUsedMbAttribute(): float
    {
        return round($this->used_bytes / (1024 * 1024), 2);
    }

    public function getHumanReadableSizeAttribute(): string
    {
        $bytes = $this->used_bytes;
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    // Relationships
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    // Static helpers
    public static function getOrCreate(string $companyId): self
    {
        return self::firstOrCreate(
            ['company_id' => $companyId],
            ['used_bytes' => 0, 'file_count' => 0]
        );
    }

    public static function incrementUsage(string $companyId, int $bytes, int $fileCount = 1): void
    {
        $storage = self::getOrCreate($companyId);
        $storage->increment('used_bytes', $bytes);
        $storage->increment('file_count', $fileCount);
    }

    public static function decrementUsage(string $companyId, int $bytes, int $fileCount = 1): void
    {
        $storage = self::getOrCreate($companyId);
        
        // Ensure we don't go negative
        $newBytes = max(0, $storage->used_bytes - $bytes);
        $newCount = max(0, $storage->file_count - $fileCount);
        
        $storage->update([
            'used_bytes' => $newBytes,
            'file_count' => $newCount,
        ]);
    }

    public static function recalculate(string $companyId): self
    {
        $stats = Media::where('company_id', $companyId)
            ->selectRaw('COALESCE(SUM(size), 0) as total_bytes, COUNT(*) as file_count')
            ->first();

        $storage = self::getOrCreate($companyId);
        $storage->update([
            'used_bytes' => $stats->total_bytes ?? 0,
            'file_count' => $stats->file_count ?? 0,
        ]);

        return $storage;
    }

    public function getStorageLimit(): int
    {
        $plan = $this->company->getCurrentPlan();
        return $plan ? ($plan->storage_limit_mb * 1024 * 1024) : (100 * 1024 * 1024); // Default 100MB
    }

    public function getStorageLimitMb(): int
    {
        $plan = $this->company->getCurrentPlan();
        return $plan ? $plan->storage_limit_mb : 100;
    }

    public function getUsagePercentage(): float
    {
        $limit = $this->getStorageLimit();
        if ($limit <= 0) return 0;
        
        return round(($this->used_bytes / $limit) * 100, 2);
    }

    public function hasAvailableSpace(int $bytes): bool
    {
        return ($this->used_bytes + $bytes) <= $this->getStorageLimit();
    }

    public function getRemainingBytes(): int
    {
        return max(0, $this->getStorageLimit() - $this->used_bytes);
    }

    public function getRemainingMb(): float
    {
        return round($this->getRemainingBytes() / (1024 * 1024), 2);
    }
}
