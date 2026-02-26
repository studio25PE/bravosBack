<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shipment extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'company_id',
        'order_id',
        'provider_id',
        'provider_type',
        'tracking_number',
        'tracking_url',
        'label_url',
        'external_id',
        'origin_address',
        'origin_district',
        'origin_province',
        'origin_department',
        'origin_ubigeo',
        'origin_contact',
        'origin_phone',
        'destination_address',
        'destination_reference',
        'destination_district',
        'destination_province',
        'destination_department',
        'destination_ubigeo',
        'destination_contact',
        'destination_phone',
        'weight',
        'length',
        'width',
        'height',
        'declared_value',
        'package_description',
        'package_count',
        'service_type',
        'delivery_method',
        'pickup_agency_id',
        'pickup_agency_name',
        'pickup_agency_address',
        'shipping_cost',
        'insurance_cost',
        'additional_cost',
        'total_cost',
        'status',
        'status_history',
        'estimated_delivery_at',
        'picked_up_at',
        'delivered_at',
        'failed_at',
        'failure_reason',
        'pod_signature',
        'pod_photo',
        'pod_receiver_name',
        'pod_receiver_document',
        'notes',
        'raw_response',
    ];

    protected $casts = [
        'status_history' => 'array',
        'raw_response' => 'array',
        'weight' => 'decimal:2',
        'length' => 'decimal:2',
        'width' => 'decimal:2',
        'height' => 'decimal:2',
        'declared_value' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'insurance_cost' => 'decimal:2',
        'additional_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'estimated_delivery_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'delivered_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(StoreOrder::class, 'order_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ShippingProvider::class, 'provider_id');
    }

    public function addStatusHistory(string $status, string $description, ?string $location = null): void
    {
        $history = $this->status_history ?? [];
        $history[] = [
            'status' => $status,
            'description' => $description,
            'location' => $location,
            'timestamp' => now()->toISOString(),
        ];
        
        $this->update([
            'status' => $status,
            'status_history' => $history,
        ]);
    }

    public function getVolumetricWeight(): float
    {
        if (!$this->length || !$this->width || !$this->height) {
            return $this->weight;
        }
        
        // Volumetric weight formula (factor 5000 is standard)
        $volumetric = ($this->length * $this->width * $this->height) / 5000;
        
        return max($this->weight, $volumetric);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Pendiente',
            'label_created' => 'Etiqueta creada',
            'picked_up' => 'Recogido',
            'in_transit' => 'En tránsito',
            'out_for_delivery' => 'En reparto',
            'delivered' => 'Entregado',
            'failed' => 'Fallido',
            'returned' => 'Devuelto',
            'cancelled' => 'Cancelado',
            default => $this->status,
        };
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeInTransit($query)
    {
        return $query->whereIn('status', ['picked_up', 'in_transit', 'out_for_delivery']);
    }

    public function scopeDelivered($query)
    {
        return $query->where('status', 'delivered');
    }
}
