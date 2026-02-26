<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'company_id',
        'client_category_id',
        'document_type', // RUC, DNI, CE, PASAPORTE
        'document_number',
        'name',
        'trade_name',
        'address',
        'ubigeo',
        'department',
        'province',
        'district',
        'email',
        'phone',
        'credit_limit',
        'credit_days',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'credit_limit' => 'decimal:2',
            'credit_days' => 'integer',
        ];
    }

    // Relationships
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function category()
    {
        return $this->belongsTo(ClientCategory::class, 'client_category_id');
    }

    public function labels()
    {
        return $this->belongsToMany(ClientLabel::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function quotations()
    {
        return $this->hasMany(Quotation::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function receivables()
    {
        return $this->hasMany(Receivable::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch($query, ?string $term)
    {
        if (empty($term)) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('document_number', 'like', "%{$term}%")
              ->orWhere('trade_name', 'like', "%{$term}%");
        });
    }

    // Helpers
    public function getFullDocumentAttribute(): string
    {
        return "{$this->document_type}: {$this->document_number}";
    }

    public function getTotalDebtAttribute(): float
    {
        return $this->receivables()
            ->where('status', 'pending')
            ->sum('pending_amount');
    }

    public function hasAvailableCredit(): bool
    {
        if (!$this->credit_limit) {
            return false;
        }
        return $this->total_debt < $this->credit_limit;
    }
}
