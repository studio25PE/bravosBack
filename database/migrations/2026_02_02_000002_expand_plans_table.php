<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            // Pricing options
            $table->decimal('price_semiannual', 10, 2)->default(0)->after('price_monthly');
            
            // Sales and transaction limits
            $table->unsignedInteger('max_sales_monthly')->nullable()->after('max_invoices_monthly');
            $table->unsignedInteger('max_clients')->nullable()->after('max_sales_monthly');
            $table->unsignedInteger('max_suppliers')->nullable()->after('max_clients');
            $table->unsignedInteger('max_branches')->default(1)->after('max_warehouses');
            $table->unsignedInteger('max_pos_sessions')->default(1)->after('max_branches');
            
            // Feature flags
            $table->boolean('has_api_access')->default(false)->after('is_popular');
            $table->boolean('has_reports_advanced')->default(false)->after('has_api_access');
            $table->boolean('has_multi_warehouse')->default(false)->after('has_reports_advanced');
            $table->boolean('has_multi_branch')->default(false)->after('has_multi_warehouse');
            $table->boolean('has_pos')->default(true)->after('has_multi_branch');
            $table->boolean('has_invoicing')->default(true)->after('has_pos');
            $table->boolean('has_inventory')->default(true)->after('has_invoicing');
            $table->boolean('has_clients')->default(true)->after('has_inventory');
            $table->boolean('has_suppliers')->default(false)->after('has_clients');
            $table->boolean('has_quotes')->default(false)->after('has_suppliers');
            $table->boolean('has_credit_notes')->default(false)->after('has_quotes');
            $table->boolean('has_dispatch_guides')->default(false)->after('has_credit_notes');
            $table->boolean('has_product_variants')->default(false)->after('has_dispatch_guides');
            $table->boolean('has_barcode_scanner')->default(true)->after('has_product_variants');
            $table->boolean('has_email_support')->default(true)->after('has_barcode_scanner');
            $table->boolean('has_priority_support')->default(false)->after('has_email_support');
            $table->boolean('has_whatsapp_integration')->default(false)->after('has_priority_support');
            $table->boolean('has_custom_branding')->default(false)->after('has_whatsapp_integration');
            
            // Limits description (for display)
            $table->json('limits_display')->nullable()->after('features');
            
            // Badge/label for plan cards
            $table->string('badge')->nullable()->after('is_popular');
            $table->string('badge_color')->nullable()->after('badge');
            
            // For highlighting recommended plan
            $table->boolean('is_recommended')->default(false)->after('is_popular');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn([
                'price_semiannual',
                'max_sales_monthly',
                'max_clients',
                'max_suppliers',
                'max_branches',
                'max_pos_sessions',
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
                'limits_display',
                'badge',
                'badge_color',
                'is_recommended',
            ]);
        });
    }
};
