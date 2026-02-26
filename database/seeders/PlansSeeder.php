<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Plan;

class PlansSeeder extends Seeder
{
    public function run(): void
    {
        // Eliminar planes anteriores si existen
        Plan::whereIn('slug', ['emprendedor', 'empresarial', 'corporativo'])->delete();

        $plans = [
            // Plan Básico
            [
                'name' => 'Básico',
                'slug' => 'basico',
                'description' => 'Ideal para emprendedores y pequeños negocios que están comenzando. Incluye las funcionalidades esenciales para gestionar tu negocio.',
                // Pricing (en Soles)
                'price_monthly' => 49.00,
                'price_semiannual' => 249.00, // ~15% descuento
                'price_yearly' => 469.00, // ~20% descuento
                'currency' => 'PEN',
                'trial_days' => 14,
                // Limits
                'max_users' => 1,
                'max_products' => 100,
                'max_invoices_monthly' => 50,
                'max_sales_monthly' => 100,
                'max_clients' => 50,
                'max_suppliers' => 10,
                'max_warehouses' => 1,
                'max_branches' => 1,
                'max_pos_sessions' => 1,
                'storage_limit_mb' => 100,
                // Modules available
                'modules' => [
                    'pos',
                    'invoicing',
                    'inventory',
                    'clients',
                    'products',
                    'dashboard',
                ],
                // Feature flags
                'has_pos' => true,
                'has_invoicing' => true,
                'has_inventory' => true,
                'has_clients' => true,
                'has_suppliers' => false,
                'has_quotes' => false,
                'has_credit_notes' => false,
                'has_dispatch_guides' => false,
                'has_product_variants' => false,
                'has_multi_warehouse' => false,
                'has_multi_branch' => false,
                'has_reports_advanced' => false,
                'has_api_access' => false,
                'has_barcode_scanner' => true,
                'has_email_support' => true,
                'has_priority_support' => false,
                'has_whatsapp_integration' => false,
                'has_custom_branding' => false,
                // Display features list
                'features' => [
                    'Hasta 100 productos',
                    '50 facturas electrónicas/mes',
                    '100 ventas/mes',
                    '1 usuario',
                    'Punto de Venta (POS)',
                    'Facturación SUNAT',
                    'Control de inventario básico',
                    'Gestión de clientes',
                    'Escáner de código de barras',
                    'Soporte por email',
                ],
                'limits_display' => [
                    ['label' => 'Productos', 'value' => '100', 'icon' => 'package'],
                    ['label' => 'Facturas/mes', 'value' => '50', 'icon' => 'file-text'],
                    ['label' => 'Ventas/mes', 'value' => '100', 'icon' => 'shopping-cart'],
                    ['label' => 'Usuarios', 'value' => '1', 'icon' => 'user'],
                    ['label' => 'Almacenamiento', 'value' => '100 MB', 'icon' => 'hard-drive'],
                ],
                'is_active' => true,
                'is_popular' => false,
                'is_recommended' => false,
                'badge' => null,
                'badge_color' => null,
                'sort_order' => 1,
            ],

            // Plan Medio (Recomendado)
            [
                'name' => 'Medio',
                'slug' => 'medio',
                'description' => 'Perfecto para negocios en crecimiento que necesitan más capacidad y funcionalidades avanzadas. El más popular entre nuestros clientes.',
                // Pricing (en Soles)
                'price_monthly' => 99.00,
                'price_semiannual' => 499.00, // ~16% descuento
                'price_yearly' => 949.00, // ~20% descuento
                'currency' => 'PEN',
                'trial_days' => 14,
                // Limits
                'max_users' => 3,
                'max_products' => 500,
                'max_invoices_monthly' => 200,
                'max_sales_monthly' => 500,
                'max_clients' => 200,
                'max_suppliers' => 50,
                'max_warehouses' => 2,
                'max_branches' => 1,
                'max_pos_sessions' => 2,
                'storage_limit_mb' => 100,
                // Modules available
                'modules' => [
                    'pos',
                    'invoicing',
                    'inventory',
                    'clients',
                    'suppliers',
                    'products',
                    'quotes',
                    'credit_notes',
                    'dashboard',
                    'reports',
                ],
                // Feature flags
                'has_pos' => true,
                'has_invoicing' => true,
                'has_inventory' => true,
                'has_clients' => true,
                'has_suppliers' => true,
                'has_quotes' => true,
                'has_credit_notes' => true,
                'has_dispatch_guides' => false,
                'has_product_variants' => true,
                'has_multi_warehouse' => true,
                'has_multi_branch' => false,
                'has_reports_advanced' => false,
                'has_api_access' => false,
                'has_barcode_scanner' => true,
                'has_email_support' => true,
                'has_priority_support' => false,
                'has_whatsapp_integration' => true,
                'has_custom_branding' => false,
                // Display features list
                'features' => [
                    'Hasta 500 productos',
                    '200 facturas electrónicas/mes',
                    '500 ventas/mes',
                    '3 usuarios',
                    'Todo lo del plan Básico',
                    'Gestión de proveedores',
                    'Cotizaciones',
                    'Notas de crédito/débito',
                    'Variantes de productos (talla, color)',
                    'Multi-almacén (2 almacenes)',
                    'Integración WhatsApp',
                    'Reportes básicos',
                ],
                'limits_display' => [
                    ['label' => 'Productos', 'value' => '500', 'icon' => 'package'],
                    ['label' => 'Facturas/mes', 'value' => '200', 'icon' => 'file-text'],
                    ['label' => 'Ventas/mes', 'value' => '500', 'icon' => 'shopping-cart'],
                    ['label' => 'Usuarios', 'value' => '3', 'icon' => 'users'],
                    ['label' => 'Almacenes', 'value' => '2', 'icon' => 'warehouse'],
                    ['label' => 'Almacenamiento', 'value' => '100 MB', 'icon' => 'hard-drive'],
                ],
                'is_active' => true,
                'is_popular' => true,
                'is_recommended' => true,
                'badge' => 'Más Popular',
                'badge_color' => 'primary',
                'sort_order' => 2,
            ],

            // Plan Profesional
            [
                'name' => 'Profesional',
                'slug' => 'profesional',
                'description' => 'Para empresas establecidas que requieren todas las funcionalidades sin límites. Incluye soporte prioritario y acceso a API.',
                // Pricing (en Soles)
                'price_monthly' => 199.00,
                'price_semiannual' => 999.00, // ~16% descuento
                'price_yearly' => 1899.00, // ~20% descuento
                'currency' => 'PEN',
                'trial_days' => 14,
                // Limits (null = unlimited)
                'max_users' => 10,
                'max_products' => null, // Unlimited
                'max_invoices_monthly' => null, // Unlimited
                'max_sales_monthly' => null, // Unlimited
                'max_clients' => null, // Unlimited
                'max_suppliers' => null, // Unlimited
                'max_warehouses' => 5,
                'max_branches' => 3,
                'max_pos_sessions' => 5,
                'storage_limit_mb' => 100,
                // Modules available
                'modules' => [
                    'pos',
                    'invoicing',
                    'inventory',
                    'clients',
                    'suppliers',
                    'products',
                    'quotes',
                    'credit_notes',
                    'debit_notes',
                    'dispatch_guides',
                    'dashboard',
                    'reports',
                    'reports_advanced',
                    'api',
                ],
                // Feature flags
                'has_pos' => true,
                'has_invoicing' => true,
                'has_inventory' => true,
                'has_clients' => true,
                'has_suppliers' => true,
                'has_quotes' => true,
                'has_credit_notes' => true,
                'has_dispatch_guides' => true,
                'has_product_variants' => true,
                'has_multi_warehouse' => true,
                'has_multi_branch' => true,
                'has_reports_advanced' => true,
                'has_api_access' => true,
                'has_barcode_scanner' => true,
                'has_email_support' => true,
                'has_priority_support' => true,
                'has_whatsapp_integration' => true,
                'has_custom_branding' => true,
                // Display features list
                'features' => [
                    'Productos ilimitados',
                    'Facturas ilimitadas',
                    'Ventas ilimitadas',
                    'Clientes ilimitados',
                    '10 usuarios',
                    'Todo lo del plan Medio',
                    'Guías de remisión',
                    'Multi-sucursal (3 sucursales)',
                    'Multi-almacén (5 almacenes)',
                    'Reportes avanzados',
                    'Acceso API',
                    'Marca personalizada',
                    'Soporte prioritario',
                ],
                'limits_display' => [
                    ['label' => 'Productos', 'value' => 'Ilimitados', 'icon' => 'package'],
                    ['label' => 'Facturas/mes', 'value' => 'Ilimitadas', 'icon' => 'file-text'],
                    ['label' => 'Ventas/mes', 'value' => 'Ilimitadas', 'icon' => 'shopping-cart'],
                    ['label' => 'Usuarios', 'value' => '10', 'icon' => 'users'],
                    ['label' => 'Sucursales', 'value' => '3', 'icon' => 'building'],
                    ['label' => 'Almacenes', 'value' => '5', 'icon' => 'warehouse'],
                    ['label' => 'Almacenamiento', 'value' => '100 MB', 'icon' => 'hard-drive'],
                ],
                'is_active' => true,
                'is_popular' => false,
                'is_recommended' => false,
                'badge' => 'Pro',
                'badge_color' => 'warning',
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $planData) {
            Plan::updateOrCreate(
                ['slug' => $planData['slug']],
                $planData
            );
        }

        $this->command->info('✓ 3 planes creados/actualizados: Básico, Medio, Profesional');
    }
}
