<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the provinces for this department.
     */
    public function provinces(): HasMany
    {
        return $this->hasMany(Province::class, 'department_id', 'id');
    }

    /**
     * Get all districts for this department.
     */
    public function districts(): HasMany
    {
        return $this->hasMany(District::class, 'department_id', 'id');
    }

    /**
     * Scope to only active departments.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
