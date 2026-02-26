<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'company_id',
        'category_id',
        'brand_id',
        'code',
        'barcode',
        'name',
        'description',
        'unit_code', // NIU, ZZ, etc (SUNAT codes)
        'unit_name',
        'purchase_price',
        'sale_price',
        'wholesale_price',
        'min_stock',
        'is_service',
        'is_active',
        'has_variants',
        'tax_type', // IGV, EXONERADO, INAFECTO
        'tax_percentage',
        'image',
        'sunat_code', // Código SUNAT del producto
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:4',
            'sale_price' => 'decimal:4',
            'wholesale_price' => 'decimal:4',
            'min_stock' => 'decimal:4',
            'is_service' => 'boolean',
            'is_active' => 'boolean',
            'has_variants' => 'boolean',
            'tax_percentage' => 'decimal:2',
            'tax_percentage' => 'decimal:2',
        ];
    }

    protected $appends = ['stock'];

    public function getStockAttribute()
    {
        return $this->total_stock; // Uses existing getTotalStockAttribute
    }

    public function getImageAttribute($value)
    {
        if (!$value) return null;
        if (str_starts_with($value, 'http')) return $value;
        return config('app.url') . '/storage/' . $value;
    }

    // Relationships
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function invoiceItems()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function media()
    {
        return $this->belongsToMany(Media::class, 'media_product')
            ->withPivot(['order', 'is_primary'])
            ->withTimestamps()
            ->orderByPivot('order');
    }

    // Alias for media to support storefront expected naming
    public function images()
    {
        return $this->media();
    }

    public function primaryImage()
    {
        return $this->belongsToMany(Media::class, 'media_product')
            ->withPivot(['order', 'is_primary'])
            ->wherePivot('is_primary', true)
            ->limit(1);
    }

    public function getPrimaryImageUrlAttribute(): ?string
    {
        $primary = $this->media()->wherePivot('is_primary', true)->first();
        return $primary?->url ?? $this->image;
    }
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('code', 'like', "%{$term}%")
              ->orWhere('barcode', 'like', "%{$term}%");
        });
    }

    public function scopeWithLowStock($query)
    {
        return $query->whereHas('stocks', function ($q) {
            $q->whereRaw('quantity <= products.min_stock');
        });
    }

    // Helpers
    public function getStockInWarehouse(?string $warehouseId = null): float
    {
        $query = $this->stocks();
        
        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return $query->sum('quantity');
    }

    public function getTotalStockAttribute(): float
    {
        return $this->stocks()->sum('quantity');
    }

    public function isLowStock(): bool
    {
        return $this->total_stock <= $this->min_stock;
    }

    public function getPriceWithTax(): float
    {
        if ($this->tax_type === 'IGV') {
            return $this->sale_price * (1 + $this->tax_percentage / 100);
        }
        return $this->sale_price;
    }
}
