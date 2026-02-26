<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreCustomer extends Model
{
    use HasUuids;

    protected $fillable = [
        'store_id',
        'client_id',
        'name',
        'email',
        'phone',
        'document_type',
        'document_number',
        'password',
        'address',
        'address_reference',
        'ubigeo',
        'total_orders',
        'total_spent',
        'last_order_at',
        'accepts_marketing',
        'is_active',
    ];

    protected $casts = [
        'accepts_marketing' => 'boolean',
        'is_active' => 'boolean',
        'total_spent' => 'decimal:2',
        'last_order_at' => 'datetime',
    ];

    protected $hidden = [
        'password',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(VirtualStore::class, 'store_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'ubigeo', 'id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(StoreOrder::class, 'customer_id');
    }

    public function updateStats(): void
    {
        $this->update([
            'total_orders' => $this->orders()->count(),
            'total_spent' => $this->orders()->where('payment_status', 'paid')->sum('total'),
            'last_order_at' => $this->orders()->latest()->value('created_at'),
        ]);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
