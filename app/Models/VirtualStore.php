<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VirtualStore extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'company_id',
        'slug',
        'custom_domain',
        'subdomain',
        'is_active',
        'maintenance_mode',
        'name',
        'description',
        'logo',
        'favicon',
        'primary_color',
        'secondary_color',
        'background_color',
        'text_color',
        'font_family',
        'theme_config',
        'shipping_config',
        'social_links',
        'seo_config',
        'layout_config',
        'whatsapp',
        'instagram',
        'facebook',
        'tiktok',
        'email',
        'phone',
        'address',
        'ubigeo',
        'meta_title',
        'meta_description',
        'og_image',
        'google_analytics_id',
        'facebook_pixel_id',
        'show_prices',
        'show_stock',
        'allow_cart',
        'require_login',
        'min_order_amount',
        'terms_conditions',
        'privacy_policy',
        'checkout_require_address',
        'checkout_require_document',
        'payment_methods',
        'delivery_methods',
        'is_published',
        'published_at',
    ];

    protected $casts = [
        'payment_methods' => 'array',
        'delivery_methods' => 'array',
        'layout_config' => 'array',
        'theme_config' => 'array',
        'shipping_config' => 'array',
        'social_links' => 'array',
        'seo_config' => 'array',
        'show_prices' => 'boolean',
        'show_stock' => 'boolean',
        'allow_cart' => 'boolean',
        'require_login' => 'boolean',
        'checkout_require_address' => 'boolean',
        'checkout_require_document' => 'boolean',
        'is_published' => 'boolean',
        'is_active' => 'boolean',
        'maintenance_mode' => 'boolean',
        'published_at' => 'datetime',
        'min_order_amount' => 'decimal:2',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'ubigeo', 'id');
    }

    public function banners(): HasMany
    {
        return $this->hasMany(StoreBanner::class, 'store_id');
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(StorePromotion::class, 'store_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(StoreCustomer::class, 'store_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(StoreOrder::class, 'store_id');
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo) return null;
        if (str_starts_with($this->logo, 'http')) return $this->logo;
        return asset($this->logo);
    }

    public function getFaviconUrlAttribute(): ?string
    {
        if (!$this->favicon) return null;
        if (str_starts_with($this->favicon, 'http')) return $this->favicon;
        return asset($this->favicon);
    }

    public function getUrlAttribute(): string
    {
        return config('app.url') . '/tienda/' . $this->slug;
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }
}
