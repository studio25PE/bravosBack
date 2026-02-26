<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Creates tables for Virtual Store module
     */
    public function up(): void
    {
        // Store Themes (predefined templates)
        Schema::create('store_themes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('thumbnail')->nullable();
            $table->string('preview_url')->nullable();
            $table->json('default_colors')->nullable(); // {primary, secondary, background, text}
            $table->json('features')->nullable(); // ['slider', 'grid', 'sidebar']
            $table->boolean('is_premium')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Virtual Stores (one per company)
        Schema::create('virtual_stores', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->string('slug')->unique(); // URL: bravos.pe/tienda/{slug}
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->string('favicon')->nullable();
            $table->uuid('theme_id')->nullable();
            
            // Customization
            $table->string('primary_color', 7)->default('#3B82F6');
            $table->string('secondary_color', 7)->default('#10B981');
            $table->string('background_color', 7)->default('#FFFFFF');
            $table->string('text_color', 7)->default('#1F2937');
            $table->string('font_family')->default('Inter');
            
            // Contact info
            $table->string('whatsapp', 20)->nullable();
            $table->string('instagram')->nullable();
            $table->string('facebook')->nullable();
            $table->string('tiktok')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('ubigeo', 6)->nullable();
            
            // SEO
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('og_image')->nullable();
            $table->string('google_analytics_id')->nullable();
            $table->string('facebook_pixel_id')->nullable();
            
            // Store configuration
            $table->boolean('show_prices')->default(true);
            $table->boolean('show_stock')->default(false);
            $table->boolean('allow_cart')->default(true);
            $table->boolean('require_login')->default(false);
            $table->decimal('min_order_amount', 10, 2)->default(0);
            $table->text('terms_conditions')->nullable();
            $table->text('privacy_policy')->nullable();
            
            // Checkout configuration
            $table->boolean('checkout_require_address')->default(true);
            $table->boolean('checkout_require_document')->default(false);
            $table->json('payment_methods')->nullable(); // ['cash', 'transfer', 'yape', 'plin']
            $table->json('delivery_methods')->nullable(); // ['delivery', 'pickup']
            
            // Status
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('theme_id')->references('id')->on('store_themes')->onDelete('set null');
            $table->foreign('ubigeo')->references('id')->on('districts')->onDelete('set null');
        });

        // Store Banners/Sliders
        Schema::create('store_banners', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->string('title')->nullable();
            $table->string('subtitle')->nullable();
            $table->string('image_desktop');
            $table->string('image_mobile')->nullable();
            $table->string('link_url')->nullable();
            $table->string('button_text')->nullable();
            $table->string('button_color', 7)->nullable();
            $table->enum('position', ['hero', 'secondary', 'footer'])->default('hero');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
            
            $table->foreign('store_id')->references('id')->on('virtual_stores')->onDelete('cascade');
            $table->index(['store_id', 'is_active', 'position']);
        });

        // Store Promotions
        Schema::create('store_promotions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['percentage', 'fixed', 'bundle', 'flash', 'free_shipping'])->default('percentage');
            $table->decimal('value', 10, 2)->default(0); // discount amount or percentage
            $table->decimal('min_purchase', 10, 2)->nullable(); // minimum purchase to apply
            $table->string('badge_text', 50)->nullable(); // "20% OFF", "2x1"
            $table->string('badge_color', 7)->default('#EF4444');
            $table->enum('applies_to', ['all', 'category', 'products', 'brand'])->default('all');
            $table->json('category_ids')->nullable();
            $table->json('product_ids')->nullable();
            $table->json('brand_ids')->nullable();
            $table->string('coupon_code', 50)->nullable();
            $table->integer('usage_limit')->nullable();
            $table->integer('usage_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
            
            $table->foreign('store_id')->references('id')->on('virtual_stores')->onDelete('cascade');
            $table->index(['store_id', 'is_active']);
            $table->index('coupon_code');
        });

        // Store Customers (separate from main clients for online store)
        Schema::create('store_customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->uuid('client_id')->nullable(); // Link to main clients if exists
            
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 20);
            $table->string('document_type', 20)->nullable();
            $table->string('document_number', 20)->nullable();
            $table->string('password')->nullable(); // For login if enabled
            
            // Default address
            $table->text('address')->nullable();
            $table->string('address_reference')->nullable();
            $table->string('ubigeo', 6)->nullable();
            
            // Stats
            $table->integer('total_orders')->default(0);
            $table->decimal('total_spent', 12, 2)->default(0);
            $table->timestamp('last_order_at')->nullable();
            
            $table->boolean('accepts_marketing')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->foreign('store_id')->references('id')->on('virtual_stores')->onDelete('cascade');
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('set null');
            $table->foreign('ubigeo')->references('id')->on('districts')->onDelete('set null');
            
            $table->index(['store_id', 'email']);
            $table->index(['store_id', 'phone']);
        });

        // Store Orders
        Schema::create('store_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->uuid('customer_id')->nullable();
            $table->uuid('sale_id')->nullable(); // Link to main sales when converted
            
            $table->string('order_number', 20)->unique(); // ORD-0001
            
            // Customer data (denormalized for history)
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone', 20);
            $table->string('customer_document_type', 20)->nullable();
            $table->string('customer_document_number', 20)->nullable();
            
            // Shipping address
            $table->text('shipping_address')->nullable();
            $table->string('shipping_reference')->nullable();
            $table->string('shipping_ubigeo', 6)->nullable();
            $table->string('shipping_district')->nullable();
            $table->string('shipping_province')->nullable();
            $table->string('shipping_department')->nullable();
            
            // Delivery method
            $table->enum('delivery_method', ['delivery', 'pickup'])->default('delivery');
            $table->string('pickup_location')->nullable();
            $table->text('delivery_notes')->nullable();
            
            // Totals
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('shipping_cost', 10, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            
            // Promotion applied
            $table->uuid('promotion_id')->nullable();
            $table->string('coupon_code')->nullable();
            
            // Payment
            $table->enum('payment_status', ['pending', 'partial', 'paid', 'refunded'])->default('pending');
            $table->string('payment_method', 50)->nullable(); // cash, transfer, yape, plin, card
            $table->text('payment_proof')->nullable(); // Image URL for transfer proof
            $table->timestamp('paid_at')->nullable();
            
            // Order status
            $table->enum('status', [
                'pending',      // Esperando confirmación
                'confirmed',    // Confirmado por vendedor
                'preparing',    // En preparación
                'ready',        // Listo para envío/recojo
                'shipped',      // Enviado
                'delivered',    // Entregado
                'cancelled',    // Cancelado
                'refunded'      // Reembolsado
            ])->default('pending');
            
            // Timestamps for status changes
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('prepared_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            
            // Notes
            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable();
            
            // Source tracking
            $table->string('source', 50)->default('web'); // web, whatsapp, instagram
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('store_id')->references('id')->on('virtual_stores')->onDelete('cascade');
            $table->foreign('customer_id')->references('id')->on('store_customers')->onDelete('set null');
            $table->foreign('sale_id')->references('id')->on('sales')->onDelete('set null');
            $table->foreign('promotion_id')->references('id')->on('store_promotions')->onDelete('set null');
            
            $table->index(['store_id', 'status']);
            $table->index(['store_id', 'created_at']);
            $table->index('order_number');
        });

        // Store Order Items
        Schema::create('store_order_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->uuid('product_id')->nullable();
            $table->uuid('variant_id')->nullable();
            
            // Product data (denormalized)
            $table->string('product_name');
            $table->string('product_code', 50);
            $table->string('product_image')->nullable();
            $table->string('variant_name')->nullable();
            
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2);
            
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            $table->foreign('order_id')->references('id')->on('store_orders')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('set null');
            $table->foreign('variant_id')->references('id')->on('product_variants')->onDelete('set null');
        });

        // Add sale_channel to existing sales table
        Schema::table('sales', function (Blueprint $table) {
            $table->enum('sale_channel', ['pos', 'online', 'manual'])->default('pos')->after('status');
            $table->uuid('store_order_id')->nullable()->after('sale_channel');
            
            $table->foreign('store_order_id')->references('id')->on('store_orders')->onDelete('set null');
            $table->index('sale_channel');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['store_order_id']);
            $table->dropColumn(['sale_channel', 'store_order_id']);
        });
        
        Schema::dropIfExists('store_order_items');
        Schema::dropIfExists('store_orders');
        Schema::dropIfExists('store_customers');
        Schema::dropIfExists('store_promotions');
        Schema::dropIfExists('store_banners');
        Schema::dropIfExists('virtual_stores');
        Schema::dropIfExists('store_themes');
    }
};
