<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProductVariant extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'product_id',
        'sku',
        'barcode',
        'price',
        'cost',
        'stock',
        'image',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:4',
        'cost' => 'decimal:4',
        'stock' => 'decimal:4',
        'is_active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'variant_attribute_values', 'variant_id', 'attribute_value_id');
    }

    /**
     * Get the effective price (variant price or parent product price)
     */
    public function getEffectivePriceAttribute(): float
    {
        return $this->price ?? $this->product->sale_price;
    }

    /**
     * Get a display name for this variant based on its attribute values
     */
    public function getDisplayNameAttribute(): string
    {
        $values = $this->attributeValues->pluck('value')->toArray();
        return $this->product->name . ' - ' . implode(' / ', $values);
    }
}
