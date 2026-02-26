<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DispatchGuide extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'company_id',
        'client_id',
        'type',
        'series',
        'correlative',
        'issue_date',
        'transfer_start_date',
        'transfer_reason',
        'transfer_description',
        'origin_ubigeo',
        'origin_address',
        'destination_ubigeo',
        'destination_address',
        'transport_mode',
        'gross_weight',
        'vehicle_plate',
        'driver_document_type',
        'driver_document_number',
        'driver_license',
        'driver_name',
        'status',
        'sunat_response',
        'sunat_ticket',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'transfer_start_date' => 'date',
            'gross_weight' => 'decimal:4',
            'sunat_response' => 'array',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function getFullNumberAttribute(): string
    {
        return "{$this->series}-{$this->correlative}";
    }
}
