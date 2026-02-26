<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class ShippingProvider extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'company_id',
        'provider_type',
        'name',
        'code',
        'credentials',
        'environment',
        'is_active',
        'is_default',
        'supports_pickup',
        'supports_delivery',
        'supports_tracking',
        'supports_label',
        'markup_type',
        'markup_value',
        'coverage_ubigeos',
        'excluded_ubigeos',
        'webhook_secret',
        'sort_order',
    ];

    protected $casts = [
        'coverage_ubigeos' => 'array',
        'excluded_ubigeos' => 'array',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'supports_pickup' => 'boolean',
        'supports_delivery' => 'boolean',
        'supports_tracking' => 'boolean',
        'supports_label' => 'boolean',
        'markup_value' => 'decimal:2',
    ];

    protected $hidden = [
        'credentials',
        'webhook_secret',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'provider_id');
    }

    public function agencies(): HasMany
    {
        return $this->hasMany(CourierAgency::class, 'provider_id');
    }

    public function rates(): HasMany
    {
        return $this->hasMany(ShippingRate::class, 'provider_id');
    }

    // Encrypt credentials when setting
    public function setCredentialsAttribute($value)
    {
        if ($value) {
            $this->attributes['credentials'] = Crypt::encryptString(
                is_array($value) ? json_encode($value) : $value
            );
        } else {
            $this->attributes['credentials'] = null;
        }
    }

    // Decrypt credentials when getting
    public function getCredentialsAttribute($value)
    {
        if ($value) {
            try {
                return json_decode(Crypt::decryptString($value), true);
            } catch (\Exception $e) {
                return null;
            }
        }
        return null;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    public function supportsUbigeo(string $ubigeo): bool
    {
        // Check exclusions first
        if ($this->excluded_ubigeos && in_array($ubigeo, $this->excluded_ubigeos)) {
            return false;
        }

        // If no coverage restrictions, supports all
        if (!$this->coverage_ubigeos) {
            return true;
        }

        return in_array($ubigeo, $this->coverage_ubigeos);
    }

    public function applyMarkup(float $cost): float
    {
        return match ($this->markup_type) {
            'fixed' => $cost + $this->markup_value,
            'percentage' => $cost * (1 + $this->markup_value / 100),
            default => $cost,
        };
    }
}
