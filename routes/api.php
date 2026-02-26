<?php

use Illuminate\Support\Facades\Route;

// Ubigeo Routes (Public - no auth required for location selectors)
Route::prefix('ubigeo')->group(function () {
    Route::get('/departments', [\App\Http\Controllers\Api\UbigeoController::class, 'departments']);
    Route::get('/provinces', [\App\Http\Controllers\Api\UbigeoController::class, 'provinces']);
    Route::get('/districts', [\App\Http\Controllers\Api\UbigeoController::class, 'districts']);
    Route::get('/search', [\App\Http\Controllers\Api\UbigeoController::class, 'search']);
    Route::get('/all', [\App\Http\Controllers\Api\UbigeoController::class, 'all']);
    Route::get('/{ubigeo}', [\App\Http\Controllers\Api\UbigeoController::class, 'show']);
});

// Broadcasting Auth (Global API Route)
Broadcast::routes(['middleware' => ['auth:sanctum']]);

// API V1 Routes

// Broadcast Routes for API (Sanctum Auth)
Broadcast::routes(['middleware' => ['auth:sanctum']]);

Route::prefix('v1')->group(function () {
    
    // Public routes
    Route::post('/auth/login', [\App\Http\Controllers\Api\V1\Auth\AuthController::class, 'login']);
    Route::post('/auth/register', [\App\Http\Controllers\Api\V1\Auth\AuthController::class, 'register']);
    Route::post('/auth/forgot-password', [\App\Http\Controllers\Api\V1\Auth\AuthController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [\App\Http\Controllers\Api\V1\Auth\AuthController::class, 'resetPassword']);
    
    // Validation endpoints (public for registration)
    Route::post('/validation/ruc', [\App\Http\Controllers\Api\V1\Validation\ValidationController::class, 'validateRuc']);
    Route::post('/validation/dni', [\App\Http\Controllers\Api\V1\Validation\ValidationController::class, 'validateDni']);
    
    // Protected routes
    Route::middleware(['auth:sanctum'])->group(function () {
        
        // Auth
        Route::post('/auth/logout', [\App\Http\Controllers\Api\V1\Auth\AuthController::class, 'logout']);
        Route::get('/auth/me', [\App\Http\Controllers\Api\V1\Auth\AuthController::class, 'me']);
        Route::put('/auth/profile', [\App\Http\Controllers\Api\V1\Auth\AuthController::class, 'updateProfile']);
        Route::put('/auth/password', [\App\Http\Controllers\Api\V1\Auth\AuthController::class, 'updatePassword']);
        
        // Notifications
        Route::prefix('notifications')->group(function () {
            Route::get('/', [\App\Http\Controllers\Api\V1\NotificationController::class, 'index']);
            Route::get('/unread', [\App\Http\Controllers\Api\V1\NotificationController::class, 'unread']);
            Route::get('/unread-count', [\App\Http\Controllers\Api\V1\NotificationController::class, 'unreadCount']);
            Route::post('/mark-all-read', [\App\Http\Controllers\Api\V1\NotificationController::class, 'markAllAsRead']);
            Route::post('/{id}/mark-read', [\App\Http\Controllers\Api\V1\NotificationController::class, 'markAsRead']);
            Route::delete('/clear-read', [\App\Http\Controllers\Api\V1\NotificationController::class, 'clearRead']);
            Route::delete('/{id}', [\App\Http\Controllers\Api\V1\NotificationController::class, 'destroy']);
        });
        
        // Companies
        Route::apiResource('companies', \App\Http\Controllers\Api\V1\Companies\CompanyController::class);
        Route::post('/companies/{company}/switch', [\App\Http\Controllers\Api\V1\Companies\CompanyController::class, 'switch']);
                // Dashboard
        Route::get('/dashboard/stats', [\App\Http\Controllers\Api\V1\Dashboard\DashboardController::class, 'getStats']);

        // Media uploads (immediate upload)
        Route::post('/media/upload', [\App\Http\Controllers\Api\V1\MediaController::class, 'uploadTemp']);
        Route::delete('/media/delete', [\App\Http\Controllers\Api\V1\MediaController::class, 'deleteTemp']);

        // Company Routes
        Route::middleware(['company.member'])->prefix('companies/{company}')->group(function () {
            
            // Users & Employees
            Route::apiResource('users', \App\Http\Controllers\Api\V1\Companies\UserController::class);
            Route::post('/users/{user}/toggle-status', [\App\Http\Controllers\Api\V1\Companies\UserController::class, 'toggleStatus']);
            
            // Clients
            Route::apiResource('clients', \App\Http\Controllers\Api\V1\Client\ClientController::class);
            Route::apiResource('client-categories', \App\Http\Controllers\Api\V1\Client\ClientCategoryController::class);
            Route::apiResource('client-labels', \App\Http\Controllers\Api\V1\Client\ClientLabelController::class);
            // Route::get('/clients/{client}/history', [\App\Http\Controllers\Api\V1\Companies\ClientController::class, 'purchaseHistory']);
            
            // Suppliers
            Route::apiResource('suppliers', \App\Http\Controllers\Api\V1\Companies\SupplierController::class);
            
            // Products & Inventory
            Route::apiResource('products', \App\Http\Controllers\Api\V1\Inventory\ProductController::class);
            Route::apiResource('categories', \App\Http\Controllers\Api\V1\Inventory\CategoryController::class);
            Route::apiResource('brands', \App\Http\Controllers\Api\V1\Inventory\BrandController::class);
            
            // Sedes & Almacenes
            Route::apiResource('branches', \App\Http\Controllers\Api\V1\Companies\BranchController::class);
            Route::apiResource('warehouses', \App\Http\Controllers\Api\V1\Inventory\WarehouseController::class);
            
            Route::apiResource('stock-movements', \App\Http\Controllers\Api\V1\Inventory\StockMovementController::class)->only(['index', 'store', 'show']);
            Route::get('/inventory/kardex', [\App\Http\Controllers\Api\V1\Inventory\InventoryController::class, 'kardex']);
            Route::get('/inventory/alerts', [\App\Http\Controllers\Api\V1\Inventory\InventoryController::class, 'stockAlerts']);
            Route::get('/inventory/stats', [\App\Http\Controllers\Api\V1\Inventory\InventoryController::class, 'stats']);
            
            // Product Attributes (for variations)
            Route::apiResource('attributes', \App\Http\Controllers\Api\V1\Inventory\AttributeController::class);
            Route::post('/attributes/{attribute}/values', [\App\Http\Controllers\Api\V1\Inventory\AttributeController::class, 'addValue']);
            Route::put('/attributes/{attribute}/values/{value}', [\App\Http\Controllers\Api\V1\Inventory\AttributeController::class, 'updateValue']);
            Route::delete('/attributes/{attribute}/values/{value}', [\App\Http\Controllers\Api\V1\Inventory\AttributeController::class, 'deleteValue']);
            
            // Category Attributes
            Route::post('/categories/{category}/attributes', [\App\Http\Controllers\Api\V1\Inventory\CategoryController::class, 'syncAttributes']);
            Route::get('/categories/{category}/attributes', [\App\Http\Controllers\Api\V1\Inventory\CategoryController::class, 'getAttributes']);
            
            // Product Variants
            Route::get('/products/{product}/variants', [\App\Http\Controllers\Api\V1\Inventory\ProductVariantController::class, 'index']);
            Route::post('/products/{product}/variants', [\App\Http\Controllers\Api\V1\Inventory\ProductVariantController::class, 'store']);
            Route::post('/products/{product}/variants/bulk', [\App\Http\Controllers\Api\V1\Inventory\ProductVariantController::class, 'bulkCreate']);
            Route::put('/products/{product}/variants/{variant}', [\App\Http\Controllers\Api\V1\Inventory\ProductVariantController::class, 'update']);
            Route::delete('/products/{product}/variants/{variant}', [\App\Http\Controllers\Api\V1\Inventory\ProductVariantController::class, 'destroy']);
            
            // Billing - Invoices
            Route::apiResource('invoices', \App\Http\Controllers\Api\V1\Billing\InvoiceController::class);
            Route::post('/invoices/{invoice}/send-sunat', [\App\Http\Controllers\Api\V1\Billing\InvoiceController::class, 'sendToSunat']);
            Route::post('/invoices/{invoice}/send-email', [\App\Http\Controllers\Api\V1\Billing\InvoiceController::class, 'sendEmail']);
            Route::post('/invoices/{invoice}/send-whatsapp', [\App\Http\Controllers\Api\V1\Billing\InvoiceController::class, 'sendWhatsapp']);
            Route::get('/invoices/{invoice}/pdf', [\App\Http\Controllers\Api\V1\Billing\InvoiceController::class, 'downloadPdf']);
            Route::get('/invoices/{invoice}/xml', [\App\Http\Controllers\Api\V1\Billing\InvoiceController::class, 'downloadXml']);
            Route::get('/invoices/{invoice}/cdr', [\App\Http\Controllers\Api\V1\Billing\InvoiceController::class, 'downloadCdr']);
            
            // Credit/Debit Notes
            Route::apiResource('credit-notes', \App\Http\Controllers\Api\V1\Billing\CreditNoteController::class);
            Route::apiResource('debit-notes', \App\Http\Controllers\Api\V1\Billing\DebitNoteController::class);
            
            // Dispatch Guides
            Route::apiResource('dispatch-guides', \App\Http\Controllers\Api\V1\Billing\DispatchGuideController::class);
            
            // Quotations
            Route::apiResource('quotations', \App\Http\Controllers\Api\V1\Billing\QuotationController::class);
            Route::post('/quotations/{quotation}/convert', [\App\Http\Controllers\Api\V1\Billing\QuotationController::class, 'convertToInvoice']);
            
            // POS
            Route::prefix('pos')->group(function () {
                Route::get('/session', [\App\Http\Controllers\Api\V1\POS\POSController::class, 'currentSession']);
                Route::post('/open-session', [\App\Http\Controllers\Api\V1\POS\POSController::class, 'openSession']);
                Route::post('/close-session', [\App\Http\Controllers\Api\V1\POS\POSController::class, 'closeSession']);
                Route::post('/sale', [\App\Http\Controllers\Api\V1\POS\POSController::class, 'createSale']);
                Route::get('/products', [\App\Http\Controllers\Api\V1\POS\POSController::class, 'searchProducts']);
                Route::get('/frequent-products', [\App\Http\Controllers\Api\V1\POS\POSController::class, 'frequentProducts']);
                Route::post('/movement', [\App\Http\Controllers\Api\V1\POS\POSController::class, 'registerMovement']);
                Route::get('/summary', [\App\Http\Controllers\Api\V1\POS\POSController::class, 'sessionSummary']);
            });
            
            // Cash Registers
            Route::apiResource('cash-registers', \App\Http\Controllers\Api\V1\POS\CashRegisterController::class);
            
            // Sales History
            Route::prefix('sales')->group(function () {
                Route::get('/', [\App\Http\Controllers\Api\V1\Sales\SaleController::class, 'index']);
                Route::get('/stats', [\App\Http\Controllers\Api\V1\Sales\SaleController::class, 'stats']);
                Route::get('/export', [\App\Http\Controllers\Api\V1\Sales\SaleController::class, 'export']);
                Route::get('/{sale}', [\App\Http\Controllers\Api\V1\Sales\SaleController::class, 'show']);
                Route::put('/{sale}', [\App\Http\Controllers\Api\V1\Sales\SaleController::class, 'update']);
                Route::delete('/{sale}', [\App\Http\Controllers\Api\V1\Sales\SaleController::class, 'destroy']);
            });
            
            // Accounting
            Route::prefix('accounting')->group(function () {
                Route::get('/receivables', [\App\Http\Controllers\Api\V1\Accounting\AccountingController::class, 'receivables']);
                Route::get('/payables', [\App\Http\Controllers\Api\V1\Accounting\AccountingController::class, 'payables']);
                Route::post('/receivables/{receivable}/payment', [\App\Http\Controllers\Api\V1\Accounting\AccountingController::class, 'registerPayment']);
                Route::get('/cash-flow', [\App\Http\Controllers\Api\V1\Accounting\AccountingController::class, 'cashFlow']);
            });
            
            // Reports
            Route::prefix('reports')->group(function () {
                Route::get('/sales', [\App\Http\Controllers\Api\V1\Reports\ReportController::class, 'sales']);
                Route::get('/sales/by-product', [\App\Http\Controllers\Api\V1\Reports\ReportController::class, 'salesByProduct']);
                Route::get('/sales/by-client', [\App\Http\Controllers\Api\V1\Reports\ReportController::class, 'salesByClient']);
                Route::get('/sales/by-seller', [\App\Http\Controllers\Api\V1\Reports\ReportController::class, 'salesBySeller']);
                Route::get('/inventory', [\App\Http\Controllers\Api\V1\Reports\ReportController::class, 'inventory']);
                Route::get('/profitability', [\App\Http\Controllers\Api\V1\Reports\ReportController::class, 'profitability']);
                Route::get('/sunat/sales-register', [\App\Http\Controllers\Api\V1\Reports\ReportController::class, 'sunatSalesRegister']);
                Route::get('/sunat/purchases-register', [\App\Http\Controllers\Api\V1\Reports\ReportController::class, 'sunatPurchasesRegister']);
            });
            
            // Dashboard
            Route::get('/dashboard', [\App\Http\Controllers\Api\V1\Reports\DashboardController::class, 'index']);
            Route::get('/dashboard/stats', [\App\Http\Controllers\Api\V1\Reports\DashboardController::class, 'stats']);
            
            // SUNAT Configuration
            Route::get('/sunat/config', [\App\Http\Controllers\Api\V1\Billing\SunatConfigController::class, 'show']);
            Route::put('/sunat/config', [\App\Http\Controllers\Api\V1\Billing\SunatConfigController::class, 'update']);
            Route::post('/sunat/test-connection', [\App\Http\Controllers\Api\V1\Billing\SunatConfigController::class, 'testConnection']);
            
            // Series Management
            Route::apiResource('document-series', \App\Http\Controllers\Api\V1\Billing\DocumentSeriesController::class);

            // Media Library
            Route::prefix('media')->group(function () {
                Route::get('/', [\App\Http\Controllers\Api\V1\MediaController::class, 'index']);
                Route::post('/upload', [\App\Http\Controllers\Api\V1\MediaController::class, 'upload']);
                Route::post('/upload-multiple', [\App\Http\Controllers\Api\V1\MediaController::class, 'uploadMultiple']);
                Route::get('/storage-stats', [\App\Http\Controllers\Api\V1\MediaController::class, 'storageStats']);
                Route::post('/recalculate-storage', [\App\Http\Controllers\Api\V1\MediaController::class, 'recalculateStorage']);
                Route::delete('/bulk-delete', [\App\Http\Controllers\Api\V1\MediaController::class, 'destroyMultiple']);
                Route::get('/{media}', [\App\Http\Controllers\Api\V1\MediaController::class, 'show']);
                Route::put('/{media}', [\App\Http\Controllers\Api\V1\MediaController::class, 'update']);
                Route::delete('/{media}', [\App\Http\Controllers\Api\V1\MediaController::class, 'destroy']);
            });

            // =============================================
            // VIRTUAL STORE MODULE
            // =============================================
            Route::prefix('virtual-store')->group(function () {
                
                // Store Settings
                Route::get('/settings', [\App\Http\Controllers\Api\VirtualStore\StoreSettingsController::class, 'show']);
                Route::put('/settings', [\App\Http\Controllers\Api\VirtualStore\StoreSettingsController::class, 'update']);
                Route::post('/settings/logo', [\App\Http\Controllers\Api\VirtualStore\StoreSettingsController::class, 'uploadLogo']);
                Route::post('/settings/favicon', [\App\Http\Controllers\Api\VirtualStore\StoreSettingsController::class, 'uploadFavicon']);
                Route::get('/settings/preview-url', [\App\Http\Controllers\Api\VirtualStore\StoreSettingsController::class, 'getPreviewUrl']);
                
                // Themes
                Route::put('/themes/customize', [\App\Http\Controllers\Api\VirtualStore\StoreSettingsController::class, 'customizeTheme']);
                
                // Banners
                Route::apiResource('banners', \App\Http\Controllers\Api\VirtualStore\StoreBannerController::class);
                Route::post('/banners/reorder', [\App\Http\Controllers\Api\VirtualStore\StoreBannerController::class, 'reorder']);
                Route::post('/banners/{banner}/toggle', [\App\Http\Controllers\Api\VirtualStore\StoreBannerController::class, 'toggle']);
                
                // Promotions
                Route::apiResource('promotions', \App\Http\Controllers\Api\VirtualStore\StorePromotionController::class);
                Route::post('/promotions/{promotion}/toggle', [\App\Http\Controllers\Api\VirtualStore\StorePromotionController::class, 'toggle']);
                Route::get('/promotions/{promotion}/stats', [\App\Http\Controllers\Api\VirtualStore\StorePromotionController::class, 'stats']);

                // Payment Methods
                Route::apiResource('payment-methods', \App\Http\Controllers\Api\VirtualStore\PaymentMethodController::class);
                Route::post('/payment-methods/reorder', [\App\Http\Controllers\Api\VirtualStore\PaymentMethodController::class, 'reorder']);
                Route::post('/payment-methods/{payment_method}/toggle', [\App\Http\Controllers\Api\VirtualStore\PaymentMethodController::class, 'toggle']);
                
                // Store Orders (Online Orders)
                Route::prefix('orders')->group(function () {
                    Route::get('/', [\App\Http\Controllers\Api\VirtualStore\StoreOrderController::class, 'index']);
                    Route::get('/stats', [\App\Http\Controllers\Api\VirtualStore\StoreOrderController::class, 'stats']);
                    Route::get('/export', [\App\Http\Controllers\Api\VirtualStore\StoreOrderController::class, 'export']);
                    Route::get('/{order}', [\App\Http\Controllers\Api\VirtualStore\StoreOrderController::class, 'show']);
                    Route::put('/{order}/status', [\App\Http\Controllers\Api\VirtualStore\StoreOrderController::class, 'updateStatus']);
                    Route::post('/{order}/confirm', [\App\Http\Controllers\Api\VirtualStore\StoreOrderController::class, 'confirm']);
                    Route::post('/{order}/cancel', [\App\Http\Controllers\Api\VirtualStore\StoreOrderController::class, 'cancel']);
                    Route::post('/{order}/refund', [\App\Http\Controllers\Api\VirtualStore\StoreOrderController::class, 'refund']);
                    Route::post('/{order}/notes', [\App\Http\Controllers\Api\VirtualStore\StoreOrderController::class, 'addNote']);
                });
                
                // Store Customers (Online Customers)
                Route::prefix('customers')->group(function () {
                    Route::get('/', [\App\Http\Controllers\Api\VirtualStore\StoreCustomerController::class, 'index']);
                    Route::get('/{customer}', [\App\Http\Controllers\Api\VirtualStore\StoreCustomerController::class, 'show']);
                    Route::get('/{customer}/orders', [\App\Http\Controllers\Api\VirtualStore\StoreCustomerController::class, 'orders']);
                    Route::put('/{customer}', [\App\Http\Controllers\Api\VirtualStore\StoreCustomerController::class, 'update']);
                    Route::delete('/{customer}', [\App\Http\Controllers\Api\VirtualStore\StoreCustomerController::class, 'destroy']);
                });
                
                // Dashboard/Analytics for Virtual Store
                Route::get('/dashboard', [\App\Http\Controllers\Api\VirtualStore\StoreOrderController::class, 'dashboard']);
            });

            // =============================================
            // SHIPPING MODULE
            // =============================================
            Route::prefix('shipping')->group(function () {
                
                // Shipping Providers (Couriers)
                Route::apiResource('providers', \App\Http\Controllers\Api\Shipping\ShippingProviderController::class);
                Route::post('/providers/{provider}/toggle', [\App\Http\Controllers\Api\Shipping\ShippingProviderController::class, 'toggle']);
                Route::post('/providers/{provider}/test-connection', [\App\Http\Controllers\Api\Shipping\ShippingProviderController::class, 'testConnection']);
                
                // Shipping Zones
                Route::apiResource('zones', \App\Http\Controllers\Api\Shipping\ShippingZoneController::class);
                Route::post('/zones/{zone}/districts', [\App\Http\Controllers\Api\Shipping\ShippingZoneController::class, 'syncDistricts']);
                
                // Shipping Rates
                Route::apiResource('rates', \App\Http\Controllers\Api\Shipping\ShippingRateController::class);
                Route::post('/rates/calculate', [\App\Http\Controllers\Api\Shipping\ShippingRateController::class, 'calculate']);
                
                // Courier Agencies (Pickup/Delivery points)
                Route::apiResource('agencies', \App\Http\Controllers\Api\Shipping\CourierAgencyController::class);
                Route::get('/agencies/by-provider/{provider}', [\App\Http\Controllers\Api\Shipping\CourierAgencyController::class, 'byProvider']);
                Route::get('/agencies/by-district/{district}', [\App\Http\Controllers\Api\Shipping\CourierAgencyController::class, 'byDistrict']);
                
                // Shipments
                Route::prefix('shipments')->group(function () {
                    Route::get('/', [\App\Http\Controllers\Api\Shipping\ShipmentController::class, 'index']);
                    Route::get('/stats', [\App\Http\Controllers\Api\Shipping\ShipmentController::class, 'stats']);
                    Route::post('/', [\App\Http\Controllers\Api\Shipping\ShipmentController::class, 'store']);
                    Route::get('/{shipment}', [\App\Http\Controllers\Api\Shipping\ShipmentController::class, 'show']);
                    Route::put('/{shipment}', [\App\Http\Controllers\Api\Shipping\ShipmentController::class, 'update']);
                    Route::delete('/{shipment}', [\App\Http\Controllers\Api\Shipping\ShipmentController::class, 'destroy']);
                    
                    // Shipping Actions
                    Route::post('/{shipment}/generate-label', [\App\Http\Controllers\Api\Shipping\ShipmentController::class, 'generateLabel']);
                    Route::get('/{shipment}/tracking', [\App\Http\Controllers\Api\Shipping\ShipmentController::class, 'getTracking']);
                    Route::post('/{shipment}/request-pickup', [\App\Http\Controllers\Api\Shipping\ShipmentController::class, 'requestPickup']);
                    Route::post('/{shipment}/cancel', [\App\Http\Controllers\Api\Shipping\ShipmentController::class, 'cancel']);
                    Route::get('/{shipment}/label-pdf', [\App\Http\Controllers\Api\Shipping\ShipmentController::class, 'downloadLabel']);
                });
                
                // Bulk Operations
                Route::post('/bulk/generate-labels', [\App\Http\Controllers\Api\Shipping\ShipmentController::class, 'bulkGenerateLabels']);
                Route::post('/bulk/request-pickup', [\App\Http\Controllers\Api\Shipping\ShipmentController::class, 'bulkRequestPickup']);
            });
        });
        
        // Subscriptions (for company admins)
        Route::prefix('subscriptions')->group(function () {
            Route::get('/plans', [\App\Http\Controllers\Api\V1\Subscriptions\PlanController::class, 'index']);
            Route::get('/plans/{plan}', [\App\Http\Controllers\Api\V1\Subscriptions\PlanController::class, 'show']);
            Route::get('/current', [\App\Http\Controllers\Api\V1\Subscriptions\SubscriptionController::class, 'current']);
            Route::post('/subscribe', [\App\Http\Controllers\Api\V1\Subscriptions\SubscriptionController::class, 'subscribe']);
            Route::post('/cancel', [\App\Http\Controllers\Api\V1\Subscriptions\SubscriptionController::class, 'cancel']);
            Route::get('/invoices', [\App\Http\Controllers\Api\V1\Subscriptions\SubscriptionController::class, 'billingHistory']);
        });
    });
    
    // SuperAdmin Routes
    Route::middleware(['auth:sanctum', 'role:superadmin'])->prefix('admin')->group(function () {
        
        // Companies Management
        Route::apiResource('companies', \App\Http\Controllers\Api\V1\SuperAdmin\CompanyManagementController::class);
        Route::post('/companies/{company}/toggle-status', [\App\Http\Controllers\Api\V1\SuperAdmin\CompanyManagementController::class, 'toggleStatus']);
        
        // Users Management
        Route::apiResource('users', \App\Http\Controllers\Api\V1\SuperAdmin\UserManagementController::class);
        
        // Plans Management
        Route::apiResource('plans', \App\Http\Controllers\Api\V1\SuperAdmin\PlanManagementController::class);
        Route::post('/plans/{plan}/toggle-status', [\App\Http\Controllers\Api\V1\SuperAdmin\PlanManagementController::class, 'toggleStatus']);
        Route::post('/plans/{plan}/duplicate', [\App\Http\Controllers\Api\V1\SuperAdmin\PlanManagementController::class, 'duplicate']);
        Route::post('/plans/reorder', [\App\Http\Controllers\Api\V1\SuperAdmin\PlanManagementController::class, 'reorder']);
        Route::get('/plans-modules', [\App\Http\Controllers\Api\V1\SuperAdmin\PlanManagementController::class, 'availableModules']);
        Route::get('/plans-comparison', [\App\Http\Controllers\Api\V1\SuperAdmin\PlanManagementController::class, 'comparison']);
        
        // Modules Management
        Route::apiResource('modules', \App\Http\Controllers\Api\V1\SuperAdmin\ModuleManagementController::class);
        
        // Analytics
        Route::prefix('analytics')->group(function () {
            Route::get('/overview', [\App\Http\Controllers\Api\V1\SuperAdmin\AnalyticsController::class, 'overview']);
            Route::get('/revenue', [\App\Http\Controllers\Api\V1\SuperAdmin\AnalyticsController::class, 'revenue']);
            Route::get('/growth', [\App\Http\Controllers\Api\V1\SuperAdmin\AnalyticsController::class, 'growth']);
            Route::get('/usage', [\App\Http\Controllers\Api\V1\SuperAdmin\AnalyticsController::class, 'usage']);
        });
        
        // System Settings
        Route::get('/settings', [\App\Http\Controllers\Api\V1\SuperAdmin\SettingsController::class, 'index']);
        Route::put('/settings', [\App\Http\Controllers\Api\V1\SuperAdmin\SettingsController::class, 'update']);
        
        // Audit Logs
        Route::get('/audit-logs', [\App\Http\Controllers\Api\V1\SuperAdmin\AuditLogController::class, 'index']);
        
        // Storage Management
        Route::prefix('storage')->group(function () {
            Route::get('/', [\App\Http\Controllers\Api\V1\SuperAdmin\StorageManagementController::class, 'index']);
            Route::get('/{company}', [\App\Http\Controllers\Api\V1\SuperAdmin\StorageManagementController::class, 'show']);
            Route::post('/{company}/recalculate', [\App\Http\Controllers\Api\V1\SuperAdmin\StorageManagementController::class, 'recalculate']);
            Route::post('/recalculate-all', [\App\Http\Controllers\Api\V1\SuperAdmin\StorageManagementController::class, 'recalculateAll']);
        });
    });
});

    // Debug Seeder Route
    Route::get('/debug/seed', function () {
        try {
            // Increase time limit for seeding
            set_time_limit(300);
            
            // Run the specific seeder
            \Illuminate\Support\Facades\Artisan::call('db:seed', [
                '--class' => 'Database\\Seeders\\DemoDataSeeder',
                '--force' => true
            ]);
            
            return response()->json([
                'message' => 'Demo data seeded successfully',
                'output' => \Illuminate\Support\Facades\Artisan::output()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ], 500);
        }
    });
// Health Check
Route::get('/health', function () {
    return response()->json([
        'status' => 'healthy',
        'timestamp' => now()->toISOString(),
        'version' => config('app.version', '1.0.0'),
    ]);
});

// =============================================
// PUBLIC STOREFRONT API
// =============================================
Route::prefix('store/{storeSlug}')->group(function () {
    // Store info
    Route::get('/', [\App\Http\Controllers\Public\StorefrontController::class, 'getStore']);
    Route::get('/homepage', [\App\Http\Controllers\Public\StorefrontController::class, 'getHomepage']);
    
    // Catalog
    Route::get('/categories', [\App\Http\Controllers\Public\StorefrontController::class, 'getCategories']);
    Route::get('/products', [\App\Http\Controllers\Public\StorefrontController::class, 'getProducts']);
    Route::get('/products/{product}', [\App\Http\Controllers\Public\StorefrontController::class, 'getProduct']);
    Route::get('/search', [\App\Http\Controllers\Public\StorefrontController::class, 'searchProducts']);
    
    // Promotions
    Route::post('/validate-promo', [\App\Http\Controllers\Public\StorefrontController::class, 'validatePromoCode']);
    
    // Checkout
    Route::post('/cart/calculate', [\App\Http\Controllers\Public\CheckoutController::class, 'calculateCart']);
    Route::get('/shipping-methods', [\App\Http\Controllers\Public\CheckoutController::class, 'getShippingMethods']);
    Route::post('/shipping-rates', [\App\Http\Controllers\Public\CheckoutController::class, 'getShippingRates']);
    Route::get('/payment-methods', [\App\Http\Controllers\Public\CheckoutController::class, 'getPaymentMethods']);
    Route::post('/checkout', [\App\Http\Controllers\Public\CheckoutController::class, 'createOrder']);
    
    // Order tracking
    Route::get('/orders/{orderNumber}/status', [\App\Http\Controllers\Public\CheckoutController::class, 'getOrderStatus']);
    Route::post('/orders/{orderNumber}/payment-proof', [\App\Http\Controllers\Public\CheckoutController::class, 'uploadPaymentProof']);
});

// =============================================
// STOREFRONT AUTHENTICATION
// =============================================
Route::prefix('auth/store')->group(function () {
    Route::post('/register', [\App\Http\Controllers\Public\StorefrontAuthController::class, 'register']);
    Route::post('/login', [\App\Http\Controllers\Public\StorefrontAuthController::class, 'login']);
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [\App\Http\Controllers\Public\StorefrontAuthController::class, 'me']);
        Route::get('/{storeSlug}/orders', [\App\Http\Controllers\Public\StorefrontAuthController::class, 'myOrders']);
        Route::post('/logout', [\App\Http\Controllers\Public\StorefrontAuthController::class, 'logout']);
    });
});

