<?php

namespace App\Http\Controllers\Api\V1\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlanManagementController extends Controller
{
    /**
     * List all plans with statistics
     */
    public function index(Request $request): JsonResponse
    {
        $query = Plan::query()->withCount('subscriptions');

        // Filter by status
        if ($request->has('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $plans = $query->ordered()->get();

        // Add statistics
        $plans->each(function ($plan) {
            $plan->active_subscriptions_count = $plan->subscriptions()
                ->where('status', 'active')
                ->count();
            $plan->monthly_revenue = $plan->subscriptions()
                ->where('status', 'active')
                ->sum('amount');
        });

        return response()->json([
            'success' => true,
            'data' => $plans,
            'meta' => [
                'total_plans' => $plans->count(),
                'active_plans' => $plans->where('is_active', true)->count(),
            ],
        ]);
    }

    /**
     * Get a single plan with full details
     */
    public function show(string $id): JsonResponse
    {
        $plan = Plan::withCount('subscriptions')->findOrFail($id);

        // Get subscription statistics
        $stats = [
            'total_subscriptions' => $plan->subscriptions_count,
            'active_subscriptions' => $plan->subscriptions()->where('status', 'active')->count(),
            'cancelled_subscriptions' => $plan->subscriptions()->where('status', 'cancelled')->count(),
            'expired_subscriptions' => $plan->subscriptions()->where('status', 'expired')->count(),
            'monthly_revenue' => $plan->subscriptions()
                ->where('status', 'active')
                ->where('billing_cycle', 'monthly')
                ->sum('amount'),
            'yearly_revenue' => $plan->subscriptions()
                ->where('status', 'active')
                ->where('billing_cycle', 'yearly')
                ->sum('amount'),
        ];

        return response()->json([
            'success' => true,
            'data' => $plan,
            'stats' => $stats,
        ]);
    }

    /**
     * Create a new plan
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->validationRules());

        // Generate slug if not provided
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        // Ensure slug is unique
        $baseSlug = $validated['slug'];
        $counter = 1;
        while (Plan::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = $baseSlug . '-' . $counter++;
        }

        $plan = Plan::create($validated);

        return response()->json([
            'success' => true,
            'data' => $plan,
            'message' => 'Plan creado exitosamente',
        ], 201);
    }

    /**
     * Update an existing plan
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);

        $validated = $request->validate($this->validationRules($id));

        // If changing slug, ensure it's unique
        if (!empty($validated['slug']) && $validated['slug'] !== $plan->slug) {
            if (Plan::where('slug', $validated['slug'])->where('id', '!=', $id)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'El slug ya está en uso',
                ], 422);
            }
        }

        $plan->update($validated);

        return response()->json([
            'success' => true,
            'data' => $plan->fresh(),
            'message' => 'Plan actualizado exitosamente',
        ]);
    }

    /**
     * Delete a plan (soft delete if has subscriptions)
     */
    public function destroy(string $id): JsonResponse
    {
        $plan = Plan::withCount('subscriptions')->findOrFail($id);

        // Check if plan has active subscriptions
        $activeSubscriptions = $plan->subscriptions()->where('status', 'active')->count();
        
        if ($activeSubscriptions > 0) {
            return response()->json([
                'success' => false,
                'message' => "No se puede eliminar el plan porque tiene {$activeSubscriptions} suscripciones activas. Desactívalo primero.",
            ], 422);
        }

        // If plan has historical subscriptions, just deactivate
        if ($plan->subscriptions_count > 0) {
            $plan->update(['is_active' => false]);
            return response()->json([
                'success' => true,
                'message' => 'Plan desactivado (tiene historial de suscripciones)',
            ]);
        }

        // No subscriptions, safe to delete
        $plan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Plan eliminado exitosamente',
        ]);
    }

    /**
     * Toggle plan active status
     */
    public function toggleStatus(string $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);
        $plan->update(['is_active' => !$plan->is_active]);

        return response()->json([
            'success' => true,
            'data' => $plan->fresh(),
            'message' => $plan->is_active ? 'Plan activado' : 'Plan desactivado',
        ]);
    }

    /**
     * Duplicate a plan
     */
    public function duplicate(string $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);

        $newPlan = $plan->replicate();
        $newPlan->name = $plan->name . ' (Copia)';
        $newPlan->slug = $plan->slug . '-copy-' . time();
        $newPlan->is_active = false;
        $newPlan->is_popular = false;
        $newPlan->is_recommended = false;
        $newPlan->save();

        return response()->json([
            'success' => true,
            'data' => $newPlan,
            'message' => 'Plan duplicado exitosamente',
        ], 201);
    }

    /**
     * Reorder plans
     */
    public function reorder(Request $request): JsonResponse
    {
        $request->validate([
            'plans' => 'required|array',
            'plans.*.id' => 'required|uuid|exists:plans,id',
            'plans.*.sort_order' => 'required|integer|min:0',
        ]);

        foreach ($request->plans as $planData) {
            Plan::where('id', $planData['id'])->update([
                'sort_order' => $planData['sort_order'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Orden actualizado exitosamente',
        ]);
    }

    /**
     * Get available modules list
     */
    public function availableModules(): JsonResponse
    {
        $modules = [
            ['id' => 'pos', 'name' => 'Punto de Venta', 'description' => 'Sistema de punto de venta para ventas rápidas'],
            ['id' => 'invoicing', 'name' => 'Facturación', 'description' => 'Facturación electrónica SUNAT'],
            ['id' => 'inventory', 'name' => 'Inventario', 'description' => 'Control de stock y almacenes'],
            ['id' => 'clients', 'name' => 'Clientes', 'description' => 'Gestión de clientes'],
            ['id' => 'suppliers', 'name' => 'Proveedores', 'description' => 'Gestión de proveedores'],
            ['id' => 'products', 'name' => 'Productos', 'description' => 'Catálogo de productos'],
            ['id' => 'quotes', 'name' => 'Cotizaciones', 'description' => 'Creación y gestión de cotizaciones'],
            ['id' => 'credit_notes', 'name' => 'Notas de Crédito', 'description' => 'Emisión de notas de crédito'],
            ['id' => 'debit_notes', 'name' => 'Notas de Débito', 'description' => 'Emisión de notas de débito'],
            ['id' => 'dispatch_guides', 'name' => 'Guías de Remisión', 'description' => 'Guías de remisión electrónicas'],
            ['id' => 'dashboard', 'name' => 'Dashboard', 'description' => 'Panel de control y estadísticas'],
            ['id' => 'reports', 'name' => 'Reportes', 'description' => 'Reportes básicos'],
            ['id' => 'reports_advanced', 'name' => 'Reportes Avanzados', 'description' => 'Reportes avanzados y análisis'],
            ['id' => 'api', 'name' => 'Acceso API', 'description' => 'Acceso a la API REST'],
        ];

        return response()->json([
            'success' => true,
            'data' => $modules,
        ]);
    }

    /**
     * Get plan comparison data
     */
    public function comparison(): JsonResponse
    {
        $plans = Plan::active()->ordered()->get();

        $features = [
            'limits' => [
                ['key' => 'max_products', 'label' => 'Productos'],
                ['key' => 'max_invoices_monthly', 'label' => 'Facturas/mes'],
                ['key' => 'max_sales_monthly', 'label' => 'Ventas/mes'],
                ['key' => 'max_users', 'label' => 'Usuarios'],
                ['key' => 'max_clients', 'label' => 'Clientes'],
                ['key' => 'max_warehouses', 'label' => 'Almacenes'],
                ['key' => 'max_branches', 'label' => 'Sucursales'],
                ['key' => 'storage_limit_mb', 'label' => 'Almacenamiento (MB)'],
            ],
            'features' => [
                ['key' => 'has_pos', 'label' => 'Punto de Venta'],
                ['key' => 'has_invoicing', 'label' => 'Facturación SUNAT'],
                ['key' => 'has_inventory', 'label' => 'Control de Inventario'],
                ['key' => 'has_clients', 'label' => 'Gestión de Clientes'],
                ['key' => 'has_suppliers', 'label' => 'Gestión de Proveedores'],
                ['key' => 'has_quotes', 'label' => 'Cotizaciones'],
                ['key' => 'has_credit_notes', 'label' => 'Notas de Crédito/Débito'],
                ['key' => 'has_dispatch_guides', 'label' => 'Guías de Remisión'],
                ['key' => 'has_product_variants', 'label' => 'Variantes de Productos'],
                ['key' => 'has_multi_warehouse', 'label' => 'Multi-almacén'],
                ['key' => 'has_multi_branch', 'label' => 'Multi-sucursal'],
                ['key' => 'has_reports_advanced', 'label' => 'Reportes Avanzados'],
                ['key' => 'has_api_access', 'label' => 'Acceso API'],
                ['key' => 'has_whatsapp_integration', 'label' => 'Integración WhatsApp'],
                ['key' => 'has_custom_branding', 'label' => 'Marca Personalizada'],
                ['key' => 'has_priority_support', 'label' => 'Soporte Prioritario'],
            ],
        ];

        return response()->json([
            'success' => true,
            'plans' => $plans,
            'features' => $features,
        ]);
    }

    /**
     * Validation rules for plan creation/update
     */
    private function validationRules(?string $excludeId = null): array
    {
        return [
            'name' => 'required|string|max:255',
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('plans', 'slug')->ignore($excludeId),
            ],
            'description' => 'nullable|string',
            // Pricing
            'price_monthly' => 'required|numeric|min:0',
            'price_semiannual' => 'nullable|numeric|min:0',
            'price_yearly' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'trial_days' => 'nullable|integer|min:0',
            // Limits
            'max_users' => 'nullable|integer|min:1',
            'max_products' => 'nullable|integer|min:0',
            'max_invoices_monthly' => 'nullable|integer|min:0',
            'max_sales_monthly' => 'nullable|integer|min:0',
            'max_clients' => 'nullable|integer|min:0',
            'max_suppliers' => 'nullable|integer|min:0',
            'max_warehouses' => 'nullable|integer|min:1',
            'max_branches' => 'nullable|integer|min:1',
            'max_pos_sessions' => 'nullable|integer|min:1',
            'storage_limit_mb' => 'nullable|integer|min:1',
            // Modules & Features
            'modules' => 'nullable|array',
            'modules.*' => 'string',
            'features' => 'nullable|array',
            'features.*' => 'string',
            'limits_display' => 'nullable|array',
            // Feature flags
            'has_api_access' => 'nullable|boolean',
            'has_reports_advanced' => 'nullable|boolean',
            'has_multi_warehouse' => 'nullable|boolean',
            'has_multi_branch' => 'nullable|boolean',
            'has_pos' => 'nullable|boolean',
            'has_invoicing' => 'nullable|boolean',
            'has_inventory' => 'nullable|boolean',
            'has_clients' => 'nullable|boolean',
            'has_suppliers' => 'nullable|boolean',
            'has_quotes' => 'nullable|boolean',
            'has_credit_notes' => 'nullable|boolean',
            'has_dispatch_guides' => 'nullable|boolean',
            'has_product_variants' => 'nullable|boolean',
            'has_barcode_scanner' => 'nullable|boolean',
            'has_email_support' => 'nullable|boolean',
            'has_priority_support' => 'nullable|boolean',
            'has_whatsapp_integration' => 'nullable|boolean',
            'has_custom_branding' => 'nullable|boolean',
            // Display
            'is_active' => 'nullable|boolean',
            'is_popular' => 'nullable|boolean',
            'is_recommended' => 'nullable|boolean',
            'badge' => 'nullable|string|max:50',
            'badge_color' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer|min:0',
        ];
    }
}
