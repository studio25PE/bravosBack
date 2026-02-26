<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // For SQLite, we need to recreate the table to change column nullability
        // First, let's check if we're using SQLite
        $driver = Schema::getConnection()->getDriverName();
        
        if ($driver === 'sqlite') {
            // SQLite doesn't support modifying columns, so we use a workaround
            // We'll use raw SQL to modify the columns
            DB::statement('PRAGMA foreign_keys = OFF');
            
            // Create temporary table with correct structure
            DB::statement('
                CREATE TABLE plans_new (
                    id VARCHAR(36) PRIMARY KEY,
                    name VARCHAR(255) NOT NULL,
                    slug VARCHAR(255) UNIQUE NOT NULL,
                    description TEXT,
                    price_monthly DECIMAL(10, 2) DEFAULT 0,
                    price_semiannual DECIMAL(10, 2) DEFAULT 0,
                    price_yearly DECIMAL(10, 2) DEFAULT 0,
                    currency VARCHAR(3) DEFAULT "PEN",
                    trial_days INTEGER DEFAULT 14,
                    max_users INTEGER,
                    max_products INTEGER,
                    max_invoices_monthly INTEGER,
                    max_sales_monthly INTEGER,
                    max_clients INTEGER,
                    max_suppliers INTEGER,
                    max_warehouses INTEGER,
                    max_branches INTEGER DEFAULT 1,
                    max_pos_sessions INTEGER DEFAULT 1,
                    storage_limit_mb INTEGER DEFAULT 100,
                    modules TEXT,
                    features TEXT,
                    limits_display TEXT,
                    has_api_access BOOLEAN DEFAULT 0,
                    has_reports_advanced BOOLEAN DEFAULT 0,
                    has_multi_warehouse BOOLEAN DEFAULT 0,
                    has_multi_branch BOOLEAN DEFAULT 0,
                    has_pos BOOLEAN DEFAULT 1,
                    has_invoicing BOOLEAN DEFAULT 1,
                    has_inventory BOOLEAN DEFAULT 1,
                    has_clients BOOLEAN DEFAULT 1,
                    has_suppliers BOOLEAN DEFAULT 0,
                    has_quotes BOOLEAN DEFAULT 0,
                    has_credit_notes BOOLEAN DEFAULT 0,
                    has_dispatch_guides BOOLEAN DEFAULT 0,
                    has_product_variants BOOLEAN DEFAULT 0,
                    has_barcode_scanner BOOLEAN DEFAULT 1,
                    has_email_support BOOLEAN DEFAULT 1,
                    has_priority_support BOOLEAN DEFAULT 0,
                    has_whatsapp_integration BOOLEAN DEFAULT 0,
                    has_custom_branding BOOLEAN DEFAULT 0,
                    is_active BOOLEAN DEFAULT 1,
                    is_popular BOOLEAN DEFAULT 0,
                    is_recommended BOOLEAN DEFAULT 0,
                    badge VARCHAR(255),
                    badge_color VARCHAR(255),
                    sort_order INTEGER DEFAULT 0,
                    created_at TIMESTAMP,
                    updated_at TIMESTAMP
                )
            ');
            
            // Copy data from old table
            DB::statement('
                INSERT INTO plans_new (id, name, slug, description, price_monthly, price_yearly, currency, 
                    trial_days, max_users, max_products, max_invoices_monthly, max_warehouses, 
                    modules, features, is_active, is_popular, sort_order, created_at, updated_at,
                    price_semiannual, max_branches, max_pos_sessions, storage_limit_mb, limits_display,
                    has_api_access, has_reports_advanced, has_multi_warehouse, has_multi_branch,
                    has_pos, has_invoicing, has_inventory, has_clients, has_suppliers, has_quotes,
                    has_credit_notes, has_dispatch_guides, has_product_variants, has_barcode_scanner,
                    has_email_support, has_priority_support, has_whatsapp_integration, has_custom_branding,
                    is_recommended, badge, badge_color)
                SELECT id, name, slug, description, price_monthly, price_yearly, currency, 
                    trial_days, max_users, max_products, max_invoices_monthly, max_warehouses, 
                    modules, features, is_active, is_popular, sort_order, created_at, updated_at,
                    COALESCE(price_semiannual, 0), COALESCE(max_branches, 1), COALESCE(max_pos_sessions, 1), 
                    COALESCE(storage_limit_mb, 100), limits_display,
                    COALESCE(has_api_access, 0), COALESCE(has_reports_advanced, 0), COALESCE(has_multi_warehouse, 0), 
                    COALESCE(has_multi_branch, 0), COALESCE(has_pos, 1), COALESCE(has_invoicing, 1), 
                    COALESCE(has_inventory, 1), COALESCE(has_clients, 1), COALESCE(has_suppliers, 0), 
                    COALESCE(has_quotes, 0), COALESCE(has_credit_notes, 0), COALESCE(has_dispatch_guides, 0), 
                    COALESCE(has_product_variants, 0), COALESCE(has_barcode_scanner, 1), COALESCE(has_email_support, 1), 
                    COALESCE(has_priority_support, 0), COALESCE(has_whatsapp_integration, 0), COALESCE(has_custom_branding, 0),
                    COALESCE(is_recommended, 0), badge, badge_color
                FROM plans
            ');
            
            // Drop old table
            DB::statement('DROP TABLE plans');
            
            // Rename new table
            DB::statement('ALTER TABLE plans_new RENAME TO plans');
            
            DB::statement('PRAGMA foreign_keys = ON');
        } else {
            // For MySQL/PostgreSQL, we can modify columns directly
            Schema::table('plans', function (Blueprint $table) {
                $table->unsignedInteger('max_products')->nullable()->change();
                $table->unsignedInteger('max_invoices_monthly')->nullable()->change();
                $table->unsignedInteger('max_users')->nullable()->change();
                $table->unsignedInteger('max_warehouses')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // This migration is not easily reversible for SQLite
    }
};
