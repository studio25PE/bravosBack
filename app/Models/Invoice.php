<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    // Document types
    const TYPE_FACTURA = '01';
    const TYPE_BOLETA = '03';
    const TYPE_NOTA_CREDITO = '07';
    const TYPE_NOTA_DEBITO = '08';

    // Status
    const STATUS_DRAFT = 'draft';
    const STATUS_PENDING = 'pending';
    const STATUS_SENT = 'sent';
    const STATUS_ACCEPTED = 'accepted';
    const STATUS_REJECTED = 'rejected';
    const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'company_id',
        'client_id',
        'seller_id',
        'document_type',
        'series',
        'correlative',
        'issue_date',
        'due_date',
        'currency',
        'exchange_rate',
        'operation_type',
        'subtotal',
        'tax_igv',
        'tax_isc',
        'tax_other',
        'total_discount',
        'total',
        'total_in_words',
        'status',
        'sunat_status',
        'sunat_response',
        'sunat_hash',
        'sunat_ticket',
        'cdr_description',
        'xml_path',
        'cdr_path',
        'pdf_path',
        'notes',
        'observation',
        'payment_method',
        'payment_terms',
        'sent_at',
        'accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'exchange_rate' => 'decimal:6',
            'subtotal' => 'decimal:2',
            'tax_igv' => 'decimal:2',
            'tax_isc' => 'decimal:2',
            'tax_other' => 'decimal:2',
            'total_discount' => 'decimal:2',
            'total' => 'decimal:2',
            'sunat_response' => 'array',
            'sent_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    // Relationships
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

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function creditNotes()
    {
        return $this->hasMany(CreditNote::class);
    }

    public function debitNotes()
    {
        return $this->hasMany(DebitNote::class);
    }

    public function payments()
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function sale()
    {
        return $this->hasOne(Sale::class);
    }

    // Scopes
    public function scopeFacturas($query)
    {
        return $query->where('document_type', self::TYPE_FACTURA);
    }

    public function scopeBoletas($query)
    {
        return $query->where('document_type', self::TYPE_BOLETA);
    }

    public function scopeAccepted($query)
    {
        return $query->where('status', self::STATUS_ACCEPTED);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    // Helpers
    public function getFullNumberAttribute(): string
    {
        return "{$this->series}-{$this->correlative}";
    }

    public function getDocumentTypeNameAttribute(): string
    {
        return match ($this->document_type) {
            self::TYPE_FACTURA => 'Factura Electrónica',
            self::TYPE_BOLETA => 'Boleta de Venta Electrónica',
            self::TYPE_NOTA_CREDITO => 'Nota de Crédito Electrónica',
            self::TYPE_NOTA_DEBITO => 'Nota de Débito Electrónica',
            default => 'Documento',
        };
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_PENDING]);
    }

    public function canCreateCreditNote(): bool
    {
        return $this->isAccepted() && !$this->is_fully_credited;
    }

    public function calculateTotals(): void
    {
        $subtotal = 0;
        $taxIgv = 0;
        $totalDiscount = 0;

        foreach ($this->items as $item) {
            $subtotal += $item->subtotal;
            $taxIgv += $item->tax_amount;
            $totalDiscount += $item->discount_amount;
        }

        $this->subtotal = $subtotal;
        $this->tax_igv = $taxIgv;
        $this->total_discount = $totalDiscount;
        $this->total = $subtotal + $taxIgv;
    }
}
