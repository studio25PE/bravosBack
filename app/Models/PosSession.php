<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PosSession extends Model
{
    use HasFactory, HasUuids;

    const STATUS_OPEN = 'open';
    const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'company_id',
        'user_id',
        'cash_register_id',
        'opening_amount',
        'closing_amount',
        'expected_amount',
        'difference',
        'total_sales',
        'total_cash',
        'total_card',
        'total_transfer',
        'total_yape_plin',
        'total_credit',
        'notes',
        'status',
        'opened_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'opening_amount' => 'decimal:2',
            'closing_amount' => 'decimal:2',
            'expected_amount' => 'decimal:2',
            'difference' => 'decimal:2',
            'total_sales' => 'decimal:2',
            'total_cash' => 'decimal:2',
            'total_card' => 'decimal:2',
            'total_transfer' => 'decimal:2',
            'total_yape_plin' => 'decimal:2',
            'total_credit' => 'decimal:2',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    // Relationships
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function cashRegister()
    {
        return $this->belongsTo(CashRegister::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function movements()
    {
        return $this->hasMany(CashMovement::class);
    }

    // Scopes
    public function scopeOpen($query)
    {
        return $query->where('status', self::STATUS_OPEN);
    }

    // Helpers
    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function calculateExpectedAmount(): float
    {
        $totalIn = $this->opening_amount + 
                   $this->total_cash + 
                   $this->movements()->where('type', 'income')->sum('amount');
        
        $totalOut = $this->movements()->where('type', 'expense')->sum('amount');
        
        return $totalIn - $totalOut;
    }

    public function close(float $closingAmount): void
    {
        $this->expected_amount = $this->calculateExpectedAmount();
        $this->closing_amount = $closingAmount;
        $this->difference = $closingAmount - $this->expected_amount;
        $this->status = self::STATUS_CLOSED;
        $this->closed_at = now();
        $this->save();
    }
}
