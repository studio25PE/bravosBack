<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'company_id',
        'client_id',
        'seller_id',
        'number',
        'issue_date',
        'validity_date',
        'currency',
        'subtotal',
        'tax_igv',
        'total',
        'notes',
        'terms',
        'status',
        'converted_to_invoice_id',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'validity_date' => 'date',
            'subtotal' => 'decimal:2',
            'tax_igv' => 'decimal:2',
            'total' => 'decimal:2',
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

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function convertedInvoice()
    {
        return $this->belongsTo(Invoice::class, 'converted_to_invoice_id');
    }
}
