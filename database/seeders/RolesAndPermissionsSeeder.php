<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // Users
            'users.view', 'users.create', 'users.edit', 'users.delete',
            // Companies
            'companies.view', 'companies.create', 'companies.edit', 'companies.delete',
            // Clients
            'clients.view', 'clients.create', 'clients.edit', 'clients.delete',
            // Suppliers
            'suppliers.view', 'suppliers.create', 'suppliers.edit', 'suppliers.delete',
            // Products
            'products.view', 'products.create', 'products.edit', 'products.delete',
            // Inventory
            'inventory.view', 'inventory.manage', 'inventory.adjust',
            // Invoices
            'invoices.view', 'invoices.create', 'invoices.edit', 'invoices.cancel', 'invoices.send_sunat',
            // POS
            'pos.access', 'pos.open_session', 'pos.close_session', 'pos.adjust_prices',
            // Reports
            'reports.view', 'reports.export',
            // Settings
            'settings.view', 'settings.edit',
            // Accounting
            'accounting.view', 'accounting.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'api']);
        }

        // Create roles and assign permissions

        // SuperAdmin - Full access to SaaS platform
        $superAdmin = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'api']);
        $superAdmin->givePermissionTo(Permission::all());

        // Company Admin - Full access within company
        $companyAdmin = Role::firstOrCreate(['name' => 'company_admin', 'guard_name' => 'api']);
        $companyAdmin->givePermissionTo([
            'users.view', 'users.create', 'users.edit', 'users.delete',
            'clients.view', 'clients.create', 'clients.edit', 'clients.delete',
            'suppliers.view', 'suppliers.create', 'suppliers.edit', 'suppliers.delete',
            'products.view', 'products.create', 'products.edit', 'products.delete',
            'inventory.view', 'inventory.manage', 'inventory.adjust',
            'invoices.view', 'invoices.create', 'invoices.edit', 'invoices.cancel', 'invoices.send_sunat',
            'pos.access', 'pos.open_session', 'pos.close_session', 'pos.adjust_prices',
            'reports.view', 'reports.export',
            'settings.view', 'settings.edit',
            'accounting.view', 'accounting.manage',
        ]);

        // Seller/Cashier - POS and basic operations
        $seller = Role::firstOrCreate(['name' => 'seller', 'guard_name' => 'api']);
        $seller->givePermissionTo([
            'clients.view', 'clients.create',
            'products.view',
            'invoices.view', 'invoices.create',
            'pos.access', 'pos.open_session', 'pos.close_session',
        ]);

        // Accountant - Reports and accounting
        $accountant = Role::firstOrCreate(['name' => 'accountant', 'guard_name' => 'api']);
        $accountant->givePermissionTo([
            'clients.view',
            'suppliers.view',
            'products.view',
            'invoices.view',
            'reports.view', 'reports.export',
            'accounting.view', 'accounting.manage',
        ]);

        // Warehouse - Inventory management
        $warehouse = Role::firstOrCreate(['name' => 'warehouse', 'guard_name' => 'api']);
        $warehouse->givePermissionTo([
            'products.view', 'products.create', 'products.edit',
            'inventory.view', 'inventory.manage', 'inventory.adjust',
        ]);
    }
}
