<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethod extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'store_id',
        'type',
        'provider',
        'account_number',
        'account_name',
        'cci',
        'qr_path',
        'instructions',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Store this payment method belongs to
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(VirtualStore::class, 'store_id');
    }

    /**
     * Scope to get only active methods
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}