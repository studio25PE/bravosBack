<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingRate extends Model
{
    use HasUuids;

    protected $fillable = [
        'company_id',
        'zone_id',
        'provider_id',
        'name',
        'description',
        'rate_type',
        'base_rate',
        'per_unit_rate',
        'min_weight',
        'max_weight',
        'min_order_amount',
        'max_order_amount',
        'free_shipping_min',
        'min_delivery_days',
        'max_delivery_days',
        'delivery_time_text',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'base_rate' => 'decimal:2',
        'per_unit_rate' => 'decimal:2',
        'min_weight' => 'decimal:2',
        'max_weight' => 'decimal:2',
        'min_order_amount' => 'decimal:2',
        'max_order_amount' => 'decimal:2',
        'free_shipping_min' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'zone_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ShippingProvider::class, 'provider_id');
    }

    public function calculateRate(float $weight, float $orderAmount, int $quantity = 1): float
    {
        // Check if free shipping applies
        if ($this->free_shipping_min && $orderAmount >= $this->free_shipping_min) {
            return 0;
        }

        return match ($this->rate_type) {
            'flat' => $this->base_rate,
            'weight' => $this->base_rate + ($weight * $this->per_unit_rate),
            'price' => $this->base_rate + ($orderAmount * $this->per_unit_rate / 100),
            'quantity' => $this->base_rate + ($quantity * $this->per_unit_rate),
            default => $this->base_rate,
        };
    }

    public function isValidForWeight(float $weight): bool
    {
        if ($this->min_weight && $weight < $this->min_weight) {
            return false;
        }
        if ($this->max_weight && $weight > $this->max_weight) {
            return false;
        }
        return true;
    }

    public function isValidForAmount(float $amount): bool
    {
        if ($this->min_order_amount && $amount < $this->min_order_amount) {
            return false;
        }
        if ($this->max_order_amount && $amount > $this->max_order_amount) {
            return false;
        }
        return true;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
