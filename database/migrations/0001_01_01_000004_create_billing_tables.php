<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_series', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->string('document_type', 2); // 01, 03, 07, 08, 09
            $table->string('series', 4); // F001, B001, etc
            $table->integer('current_correlative')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->unique(['company_id', 'document_type', 'series']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('client_id')->nullable();
            $table->uuid('seller_id')->nullable();
            $table->string('document_type', 2); // 01=Factura, 03=Boleta, 07=NC, 08=ND
            $table->string('series', 4);
            $table->integer('correlative');
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->string('currency', 3)->default('PEN');
            $table->decimal('exchange_rate', 10, 6)->default(1);
            $table->string('operation_type', 4)->default('0101');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_igv', 12, 2)->default(0);
            $table->decimal('tax_isc', 12, 2)->default(0);
            $table->decimal('tax_other', 12, 2)->default(0);
            $table->decimal('total_discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->text('total_in_words')->nullable();
            $table->string('status', 20)->default('draft'); // draft, pending, sent, accepted, rejected, cancelled
            $table->string('sunat_status', 50)->nullable();
            $table->jsonb('sunat_response')->nullable();
            $table->string('sunat_hash')->nullable();
            $table->string('sunat_ticket')->nullable();
            $table->text('cdr_description')->nullable();
            $table->string('xml_path')->nullable();
            $table->string('cdr_path')->nullable();
            $table->string('pdf_path')->nullable();
            $table->text('notes')->nullable();
            $table->text('observation')->nullable();
            $table->string('payment_method', 50)->nullable();
            $table->string('payment_terms')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('set null');
            $table->foreign('seller_id')->references('id')->on('users')->onDelete('set null');
            $table->unique(['company_id', 'document_type', 'series', 'correlative']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'issue_date']);
            $table->index(['company_id', 'client_id']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('invoice_id');
            $table->uuid('product_id')->nullable();
            $table->string('code', 50);
            $table->text('description');
            $table->string('unit_code', 10)->default('NIU');
            $table->string('unit_name', 50)->default('UNIDAD');
            $table->decimal('quantity', 12, 4);
            $table->decimal('unit_price', 12, 4);
            $table->decimal('discount_percentage', 5, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2);
            $table->string('tax_type', 20)->default('IGV');
            $table->decimal('tax_percentage', 5, 2)->default(18);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->timestamps();

            $table->foreign('invoice_id')->references('id')->on('invoices')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('set null');
        });

        Schema::create('credit_notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('invoice_id'); // Reference to original invoice
            $table->uuid('client_id')->nullable();
            $table->string('series', 4);
            $table->integer('correlative');
            $table->date('issue_date');
            $table->string('currency', 3)->default('PEN');
            $table->string('reason_code', 2); // 01=Anulación, 02=Anulación por error, etc
            $table->text('reason_description');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_igv', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('status', 20)->default('draft');
            $table->jsonb('sunat_response')->nullable();
            $table->string('sunat_hash')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('invoice_id')->references('id')->on('invoices')->onDelete('cascade');
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('set null');
        });

        Schema::create('debit_notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('invoice_id');
            $table->uuid('client_id')->nullable();
            $table->string('series', 4);
            $table->integer('correlative');
            $table->date('issue_date');
            $table->string('currency', 3)->default('PEN');
            $table->string('reason_code', 2);
            $table->text('reason_description');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_igv', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('status', 20)->default('draft');
            $table->jsonb('sunat_response')->nullable();
            $table->string('sunat_hash')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('invoice_id')->references('id')->on('invoices')->onDelete('cascade');
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('set null');
        });

        Schema::create('dispatch_guides', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('client_id')->nullable();
            $table->string('type', 20); // REMITENTE, TRANSPORTISTA
            $table->string('series', 4);
            $table->integer('correlative');
            $table->date('issue_date');
            $table->date('transfer_start_date');
            $table->string('transfer_reason', 2);
            $table->text('transfer_description')->nullable();
            // Origin
            $table->string('origin_ubigeo', 6);
            $table->text('origin_address');
            // Destination
            $table->string('destination_ubigeo', 6);
            $table->text('destination_address');
            // Transport
            $table->string('transport_mode', 2); // 01=Publico, 02=Privado
            $table->decimal('gross_weight', 12, 4)->nullable();
            $table->string('vehicle_plate', 20)->nullable();
            $table->string('driver_document_type', 2)->nullable();
            $table->string('driver_document_number', 20)->nullable();
            $table->string('driver_license', 20)->nullable();
            $table->string('driver_name')->nullable();
            // Status
            $table->string('status', 20)->default('draft');
            $table->jsonb('sunat_response')->nullable();
            $table->string('sunat_ticket')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('set null');
        });

        Schema::create('quotations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('client_id')->nullable();
            $table->uuid('seller_id')->nullable();
            $table->string('number', 20);
            $table->date('issue_date');
            $table->date('validity_date')->nullable();
            $table->string('currency', 3)->default('PEN');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_igv', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->text('terms')->nullable();
            $table->string('status', 20)->default('draft'); // draft, sent, accepted, rejected, converted
            $table->uuid('converted_to_invoice_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('set null');
            $table->foreign('seller_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('converted_to_invoice_id')->references('id')->on('invoices')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotations');
        Schema::dropIfExists('dispatch_guides');
        Schema::dropIfExists('debit_notes');
        Schema::dropIfExists('credit_notes');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('document_series');
    }
};
