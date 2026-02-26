<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'company_id',
        'document_type',
        'document_number',
        'name',
        'trade_name',
        'email',
        'phone',
        'mobile',
        'address',
        'ubigeo',
        'department',
        'province',
        'district',
        'website',
        'contact_person',
        'contact_phone',
        'contact_email',
        'payment_terms',
        'credit_limit',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'credit_limit' => 'decimal:2',
    ];

    /**
     * Get the company
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get full name (trade name or name)
     */
    public function getFullNameAttribute(): string
    {
        return $this->trade_name ?? $this->name;
    }
}
