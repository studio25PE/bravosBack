<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'name',
        'slug',
        'description',
        // Pricing
        'price_monthly',
        'price_semiannual',
        'price_yearly',
        'currency',
        'trial_days',
        // Limits
        'max_users',
        'max_products',
        'max_invoices_monthly',
        'max_sales_monthly',
        'max_clients',
        'max_suppliers',
        'max_warehouses',
        'max_branches',
        'max_pos_sessions',
        'storage_limit_mb',
        // Modules & Features
        'modules',
        'features',
        'limits_display',
        // Feature flags
        'has_api_access',
        'has_reports_advanced',
        'has_multi_warehouse',
        'has_multi_branch',
        'has_pos',
        'has_invoicing',
        'has_inventory',
        'has_clients',
        'has_suppliers',
        'has_quotes',
        'has_credit_notes',
        'has_dispatch_guides',
        'has_product_variants',
        'has_barcode_scanner',
        'has_email_support',
        'has_priority_support',
        'has_whatsapp_integration',
        'has_custom_branding',
        // Display
        'is_active',
        'is_popular',
        'is_recommended',
        'badge',
        'badge_color',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'decimal:2',
            'price_semiannual' => 'decimal:2',
            'price_yearly' => 'decimal:2',
            'trial_days' => 'integer',
            'max_users' => 'integer',
            'max_products' => 'integer',
            'max_invoices_monthly' => 'integer',
            'max_sales_monthly' => 'integer',
            'max_clients' => 'integer',
            'max_suppliers' => 'integer',
            'max_warehouses' => 'integer',
            'max_branches' => 'integer',
            'max_pos_sessions' => 'integer',
            'storage_limit_mb' => 'integer',
            'modules' => 'array',
            'features' => 'array',
            'limits_display' => 'array',
            'has_api_access' => 'boolean',
            'has_reports_advanced' => 'boolean',
            'has_multi_warehouse' => 'boolean',
            'has_multi_branch' => 'boolean',
            'has_pos' => 'boolean',
            'has_invoicing' => 'boolean',
            'has_inventory' => 'boolean',
            'has_clients' => 'boolean',
            'has_suppliers' => 'boolean',
            'has_quotes' => 'boolean',
            'has_credit_notes' => 'boolean',
            'has_dispatch_guides' => 'boolean',
            'has_product_variants' => 'boolean',
            'has_barcode_scanner' => 'boolean',
            'has_email_support' => 'boolean',
            'has_priority_support' => 'boolean',
            'has_whatsapp_integration' => 'boolean',
            'has_custom_branding' => 'boolean',
            'is_active' => 'boolean',
            'is_popular' => 'boolean',
            'is_recommended' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected $appends = ['yearly_savings', 'yearly_savings_percentage', 'semiannual_savings_percentage'];

    // Relationships
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    // Accessors
    public function getYearlySavingsAttribute(): float
    {
        $monthlyTotal = $this->price_monthly * 12;
        return $monthlyTotal - $this->price_yearly;
    }

    public function getYearlySavingsPercentageAttribute(): float
    {
        $monthlyTotal = $this->price_monthly * 12;
        if ($monthlyTotal == 0) {
            return 0;
        }
        return round((($monthlyTotal - $this->price_yearly) / $monthlyTotal) * 100, 0);
    }

    public function getSemiannualSavingsPercentageAttribute(): float
    {
        $monthlyTotal = $this->price_monthly * 6;
        if ($monthlyTotal == 0) {
            return 0;
        }
        return round((($monthlyTotal - $this->price_semiannual) / $monthlyTotal) * 100, 0);
    }

    // Helpers
    public function hasModule(string $module): bool
    {
        return in_array($module, $this->modules ?? []);
    }

    public function hasFeature(string $feature): bool
    {
        // Check feature flags first
        $flagName = 'has_' . $feature;
        if (isset($this->attributes[$flagName])) {
            return (bool) $this->attributes[$flagName];
        }
        
        // Check features array
        return in_array($feature, $this->features ?? []);
    }

    public function canCreateMoreProducts(int $currentCount): bool
    {
        if ($this->max_products === null) return true; // Unlimited
        return $currentCount < $this->max_products;
    }

    public function canCreateMoreInvoices(int $currentMonthCount): bool
    {
        if ($this->max_invoices_monthly === null) return true;
        return $currentMonthCount < $this->max_invoices_monthly;
    }

    public function canCreateMoreSales(int $currentMonthCount): bool
    {
        if ($this->max_sales_monthly === null) return true;
        return $currentMonthCount < $this->max_sales_monthly;
    }

    public function canAddMoreUsers(int $currentCount): bool
    {
        if ($this->max_users === null) return true;
        return $currentCount < $this->max_users;
    }

    public function canAddMoreWarehouses(int $currentCount): bool
    {
        if ($this->max_warehouses === null) return true;
        return $currentCount < $this->max_warehouses;
    }

    public function canAddMoreBranches(int $currentCount): bool
    {
        if ($this->max_branches === null) return true;
        return $currentCount < $this->max_branches;
    }

    public function canAddMoreClients(int $currentCount): bool
    {
        if ($this->max_clients === null) return true;
        return $currentCount < $this->max_clients;
    }

    public function getLimitStatus(string $type, int $current): array
    {
        $limits = [
            'products' => $this->max_products,
            'invoices' => $this->max_invoices_monthly,
            'sales' => $this->max_sales_monthly,
            'users' => $this->max_users,
            'warehouses' => $this->max_warehouses,
            'branches' => $this->max_branches,
            'clients' => $this->max_clients,
            'suppliers' => $this->max_suppliers,
        ];

        $limit = $limits[$type] ?? null;
        
        return [
            'current' => $current,
            'limit' => $limit,
            'unlimited' => $limit === null,
            'percentage' => $limit ? round(($current / $limit) * 100, 1) : 0,
            'remaining' => $limit ? max(0, $limit - $current) : null,
            'exceeded' => $limit ? $current >= $limit : false,
        ];
    }

    public function getAllFeatures(): array
    {
        $features = [];
        
        // Add limit-based features
        if ($this->max_products === null) {
            $features[] = 'Productos ilimitados';
        } else {
            $features[] = "Hasta {$this->max_products} productos";
        }

        if ($this->max_invoices_monthly === null) {
            $features[] = 'Facturas ilimitadas';
        } else {
            $features[] = "Hasta {$this->max_invoices_monthly} facturas/mes";
        }

        if ($this->max_sales_monthly === null) {
            $features[] = 'Ventas ilimitadas';
        } else {
            $features[] = "Hasta {$this->max_sales_monthly} ventas/mes";
        }

        $features[] = "{$this->max_users} " . ($this->max_users === 1 ? 'usuario' : 'usuarios');
        $features[] = "{$this->storage_limit_mb} MB de almacenamiento";

        // Add feature flags
        if ($this->has_pos) $features[] = 'Punto de Venta (POS)';
        if ($this->has_invoicing) $features[] = 'Facturación Electrónica SUNAT';
        if ($this->has_inventory) $features[] = 'Control de Inventario';
        if ($this->has_multi_warehouse) $features[] = 'Multi-almacén';
        if ($this->has_multi_branch) $features[] = 'Multi-sucursal';
        if ($this->has_quotes) $features[] = 'Cotizaciones';
        if ($this->has_credit_notes) $features[] = 'Notas de Crédito/Débito';
        if ($this->has_dispatch_guides) $features[] = 'Guías de Remisión';
        if ($this->has_product_variants) $features[] = 'Variantes de Productos';
        if ($this->has_reports_advanced) $features[] = 'Reportes Avanzados';
        if ($this->has_api_access) $features[] = 'Acceso API';
        if ($this->has_whatsapp_integration) $features[] = 'Integración WhatsApp';
        if ($this->has_custom_branding) $features[] = 'Marca Personalizada';
        if ($this->has_priority_support) $features[] = 'Soporte Prioritario';
        if ($this->has_email_support) $features[] = 'Soporte por Email';

        return $features;
    }
}
