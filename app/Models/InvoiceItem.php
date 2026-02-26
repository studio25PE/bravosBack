<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'invoice_id',
        'product_id',
        'code',
        'description',
        'unit_code',
        'unit_name',
        'quantity',
        'unit_price',
        'discount_percentage',
        'discount_amount',
        'subtotal',
        'tax_type',
        'tax_percentage',
        'tax_amount',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'unit_price' => 'decimal:4',
            'discount_percentage' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax_percentage' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    // Relationships
    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Helpers
    public function calculateTotals(): void
    {
        $grossAmount = $this->quantity * $this->unit_price;
        
        // Calculate discount
        if ($this->discount_percentage > 0) {
            $this->discount_amount = $grossAmount * ($this->discount_percentage / 100);
        }
        
        $this->subtotal = $grossAmount - $this->discount_amount;
        
        // Calculate tax
        if ($this->tax_type === 'IGV') {
            $this->tax_amount = $this->subtotal * ($this->tax_percentage / 100);
        } else {
            $this->tax_amount = 0;
        }
        
        $this->total = $this->subtotal + $this->tax_amount;
    }
}
