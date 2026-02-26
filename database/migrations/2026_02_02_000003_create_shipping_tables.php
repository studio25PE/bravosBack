<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Creates tables for Shipping/Courier integration module
     */
    public function up(): void
    {
        // Shipping Providers (configured couriers per company)
        Schema::create('shipping_providers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            
            // Provider type
            $table->enum('provider_type', ['olva', 'shalom', '99minutos', 'chazki', 'manual'])->default('manual');
            $table->string('name'); // Display name: "Olva Courier", "Mi Courier Propio"
            $table->string('code', 50); // Internal code
            
            // API Credentials (encrypted)
            $table->text('credentials')->nullable(); // JSON encrypted: {client_id, client_secret, api_key, etc}
            $table->enum('environment', ['sandbox', 'production'])->default('sandbox');
            
            // Configuration
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->boolean('supports_pickup')->default(false); // Pickup at agency
            $table->boolean('supports_delivery')->default(true); // Home delivery
            $table->boolean('supports_tracking')->default(true);
            $table->boolean('supports_label')->default(true);
            
            // Pricing markup
            $table->enum('markup_type', ['none', 'fixed', 'percentage'])->default('none');
            $table->decimal('markup_value', 10, 2)->default(0);
            
            // Coverage restrictions
            $table->json('coverage_ubigeos')->nullable(); // List of supported ubigeos, null = all
            $table->json('excluded_ubigeos')->nullable(); // Excluded ubigeos
            
            // Webhook configuration
            $table->string('webhook_secret')->nullable();
            
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->index(['company_id', 'is_active']);
        });

        // Shipping Zones (for custom rates)
        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('ubigeos'); // List of ubigeo codes in this zone
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });

        // Shipping Rates (custom rates per zone)
        Schema::create('shipping_rates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('zone_id')->nullable();
            $table->uuid('provider_id')->nullable();
            
            $table->string('name');
            $table->text('description')->nullable();
            
            // Rate type
            $table->enum('rate_type', ['flat', 'weight', 'price', 'quantity'])->default('flat');
            $table->decimal('base_rate', 10, 2)->default(0);
            $table->decimal('per_unit_rate', 10, 2)->default(0); // per kg, per item, etc
            
            // Conditions
            $table->decimal('min_weight', 10, 2)->nullable();
            $table->decimal('max_weight', 10, 2)->nullable();
            $table->decimal('min_order_amount', 10, 2)->nullable();
            $table->decimal('max_order_amount', 10, 2)->nullable();
            
            // Free shipping threshold
            $table->decimal('free_shipping_min', 10, 2)->nullable();
            
            // Delivery time
            $table->integer('min_delivery_days')->nullable();
            $table->integer('max_delivery_days')->nullable();
            $table->string('delivery_time_text')->nullable(); // "2-3 días hábiles"
            
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('zone_id')->references('id')->on('shipping_zones')->onDelete('cascade');
            $table->foreign('provider_id')->references('id')->on('shipping_providers')->onDelete('cascade');
        });

        // Shipments (actual shipments created)
        Schema::create('shipments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('order_id'); // store_order_id
            $table->uuid('provider_id');
            
            // Provider info
            $table->string('provider_type', 50);
            $table->string('tracking_number')->nullable();
            $table->string('tracking_url')->nullable();
            $table->string('label_url')->nullable(); // PDF label
            $table->string('external_id')->nullable(); // ID in courier's system
            
            // Origin address
            $table->text('origin_address');
            $table->string('origin_district');
            $table->string('origin_province');
            $table->string('origin_department');
            $table->string('origin_ubigeo', 6);
            $table->string('origin_contact');
            $table->string('origin_phone', 20);
            
            // Destination address
            $table->text('destination_address');
            $table->string('destination_reference')->nullable();
            $table->string('destination_district');
            $table->string('destination_province');
            $table->string('destination_department');
            $table->string('destination_ubigeo', 6);
            $table->string('destination_contact');
            $table->string('destination_phone', 20);
            
            // Package details
            $table->decimal('weight', 10, 2)->default(0); // kg
            $table->decimal('length', 10, 2)->nullable(); // cm
            $table->decimal('width', 10, 2)->nullable(); // cm
            $table->decimal('height', 10, 2)->nullable(); // cm
            $table->decimal('declared_value', 12, 2)->nullable();
            $table->text('package_description')->nullable();
            $table->integer('package_count')->default(1);
            
            // Service type
            $table->enum('service_type', ['standard', 'express', 'same_day', 'next_day'])->default('standard');
            $table->enum('delivery_method', ['delivery', 'pickup_agency'])->default('delivery');
            $table->string('pickup_agency_id')->nullable();
            $table->string('pickup_agency_name')->nullable();
            $table->string('pickup_agency_address')->nullable();
            
            // Costs
            $table->decimal('shipping_cost', 10, 2)->default(0);
            $table->decimal('insurance_cost', 10, 2)->default(0);
            $table->decimal('additional_cost', 10, 2)->default(0);
            $table->decimal('total_cost', 10, 2)->default(0);
            
            // Status
            $table->enum('status', [
                'pending',          // Pendiente de crear
                'label_created',    // Etiqueta generada
                'picked_up',        // Recogido
                'in_transit',       // En tránsito
                'out_for_delivery', // En reparto
                'delivered',        // Entregado
                'failed',           // Fallido
                'returned',         // Devuelto
                'cancelled'         // Cancelado
            ])->default('pending');
            
            // Status history (JSON array)
            $table->json('status_history')->nullable();
            
            // Timestamps
            $table->timestamp('estimated_delivery_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->string('failure_reason')->nullable();
            
            // Proof of delivery
            $table->string('pod_signature')->nullable();
            $table->string('pod_photo')->nullable();
            $table->string('pod_receiver_name')->nullable();
            $table->string('pod_receiver_document')->nullable();
            
            $table->text('notes')->nullable();
            $table->json('raw_response')->nullable(); // Last API response from courier
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('order_id')->references('id')->on('store_orders')->onDelete('cascade');
            $table->foreign('provider_id')->references('id')->on('shipping_providers')->onDelete('cascade');
            
            $table->index(['company_id', 'status']);
            $table->index('tracking_number');
            $table->index(['order_id']);
        });

        // Courier Agencies (for Shalom and others with pickup points)
        Schema::create('courier_agencies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('provider_id');
            
            $table->string('external_id'); // ID in courier's system
            $table->string('name');
            $table->text('address');
            $table->string('ubigeo', 6);
            $table->string('district');
            $table->string('province');
            $table->string('department');
            
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            
            $table->string('phone', 20)->nullable();
            $table->string('schedule')->nullable(); // "Lun-Vie 9am-6pm"
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->foreign('provider_id')->references('id')->on('shipping_providers')->onDelete('cascade');
            $table->index(['provider_id', 'ubigeo']);
            $table->index(['provider_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courier_agencies');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('shipping_rates');
        Schema::dropIfExists('shipping_zones');
        Schema::dropIfExists('shipping_providers');
    }
};
