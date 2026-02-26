<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingZone extends Model
{
    use HasUuids;

    protected $fillable = [
        'company_id',
        'name',
        'description',
        'ubigeos',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'ubigeos' => 'array',
        'is_active' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function rates()
    {
        return $this->hasMany(ShippingRate::class, 'zone_id');
    }

    public function containsUbigeo(string $ubigeo): bool
    {
        return in_array($ubigeo, $this->ubigeos ?? []);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
