<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorePromotion extends Model
{
    use HasUuids;

    protected $fillable = [
        'store_id',
        'name',
        'description',
        'type',
        'value',
        'min_purchase',
        'badge_text',
        'badge_color',
        'applies_to',
        'category_ids',
        'product_ids',
        'brand_ids',
        'coupon_code',
        'usage_limit',
        'usage_count',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'category_ids' => 'array',
        'product_ids' => 'array',
        'brand_ids' => 'array',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'value' => 'decimal:2',
        'min_purchase' => 'decimal:2',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(VirtualStore::class, 'store_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->where(function ($q) {
                $q->whereNull('usage_limit')
                    ->orWhereRaw('usage_count < usage_limit');
            });
    }

    public function scopeByCoupon($query, string $code)
    {
        return $query->where('coupon_code', strtoupper($code));
    }

    public function incrementUsage(): void
    {
        $this->increment('usage_count');
    }

    public function isValidForAmount(float $amount): bool
    {
        if ($this->min_purchase && $amount < $this->min_purchase) {
            return false;
        }
        return true;
    }

    public function calculateDiscount(float $amount): float
    {
        if (!$this->isValidForAmount($amount)) {
            return 0;
        }

        return match ($this->type) {
            'percentage' => $amount * ($this->value / 100),
            'fixed' => min($this->value, $amount),
            'free_shipping' => 0, // Handled separately
            default => 0,
        };
    }
}
