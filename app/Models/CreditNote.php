<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CreditNote extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'company_id',
        'invoice_id',
        'client_id',
        'series',
        'correlative',
        'issue_date',
        'currency',
        'reason_code',
        'reason_description',
        'subtotal',
        'tax_igv',
        'total',
        'status',
        'sunat_response',
        'sunat_hash',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'subtotal' => 'decimal:2',
            'tax_igv' => 'decimal:2',
            'total' => 'decimal:2',
            'sunat_response' => 'array',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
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
