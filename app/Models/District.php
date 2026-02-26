<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class District extends Model
{
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'province_id',
        'department_id',
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the province that owns this district.
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'province_id', 'id');
    }

    /**
     * Get the department that owns this district.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    /**
     * Get the full location string.
     */
    public function getFullLocationAttribute(): string
    {
        return "{$this->department->name}, {$this->province->name}, {$this->name}";
    }

    /**
     * Get UBIGEO code (same as id).
     */
    public function getUbigeoAttribute(): string
    {
        return $this->id;
    }

    /**
     * Scope to only active districts.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by province.
     */
    public function scopeByProvince($query, string $provinceId)
    {
        return $query->where('province_id', $provinceId);
    }

    /**
     * Scope to filter by department.
     */
    public function scopeByDepartment($query, string $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    /**
     * Scope to search by name.
     */
    public function scopeSearch($query, string $search)
    {
        return $query->where('name', 'ILIKE', "%{$search}%");
    }
}
