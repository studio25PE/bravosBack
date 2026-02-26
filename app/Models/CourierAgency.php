<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourierAgency extends Model
{
    use HasUuids;

    protected $fillable = [
        'provider_id',
        'external_id',
        'name',
        'address',
        'ubigeo',
        'district',
        'province',
        'department',
        'latitude',
        'longitude',
        'phone',
        'schedule',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'is_active' => 'boolean',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ShippingProvider::class, 'provider_id');
    }

    public function districtModel(): BelongsTo
    {
        return $this->belongsTo(District::class, 'ubigeo', 'id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByUbigeo($query, string $ubigeo)
    {
        return $query->where('ubigeo', $ubigeo);
    }

    public function scopeByDepartment($query, string $departmentId)
    {
        return $query->where('ubigeo', 'like', $departmentId . '%');
    }
}
