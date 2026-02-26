<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('parent_id')->nullable();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->unique(['company_id', 'slug']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('categories')->onDelete('set null');
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->unique(['company_id', 'slug']);
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->string('name');
            $table->string('code', 20)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->unique(['company_id', 'code']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('category_id')->nullable();
            $table->uuid('brand_id')->nullable();
            $table->string('code', 50);
            $table->string('barcode', 50)->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('unit_code', 10)->default('NIU'); // SUNAT unit code
            $table->string('unit_name', 50)->default('UNIDAD');
            $table->decimal('purchase_price', 12, 4)->default(0);
            $table->decimal('sale_price', 12, 4)->default(0);
            $table->decimal('wholesale_price', 12, 4)->nullable();
            $table->decimal('min_stock', 12, 4)->default(0);
            $table->boolean('is_service')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('tax_type', 20)->default('IGV'); // IGV, EXONERADO, INAFECTO
            $table->decimal('tax_percentage', 5, 2)->default(18);
            $table->string('image')->nullable();
            $table->string('sunat_code', 20)->nullable(); // Código producto SUNAT
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('set null');
            $table->foreign('brand_id')->references('id')->on('brands')->onDelete('set null');
            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'barcode']);
            $table->index(['company_id', 'name']);
            $table->index(['company_id', 'is_active']);
        });

        Schema::create('stocks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('product_id');
            $table->uuid('warehouse_id');
            $table->decimal('quantity', 12, 4)->default(0);
            $table->decimal('reserved', 12, 4)->default(0);
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->onDelete('cascade');
            $table->unique(['product_id', 'warehouse_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('product_id');
            $table->uuid('warehouse_id');
            $table->uuid('warehouse_destination_id')->nullable(); // For transfers
            $table->string('type', 20); // IN, OUT, TRANSFER, ADJUSTMENT
            $table->string('reason', 50); // PURCHASE, SALE, TRANSFER, ADJUSTMENT, INITIAL
            $table->decimal('quantity', 12, 4);
            $table->decimal('unit_cost', 12, 4)->nullable();
            $table->decimal('stock_before', 12, 4);
            $table->decimal('stock_after', 12, 4);
            $table->string('reference_type')->nullable(); // Invoice, Sale, etc
            $table->uuid('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->uuid('user_id');
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->onDelete('cascade');
            $table->foreign('warehouse_destination_id')->references('id')->on('warehouses')->onDelete('set null');
            $table->foreign('user_id')->references('id')->on('users');
            $table->index(['company_id', 'product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stocks');
        Schema::dropIfExists('products');
        Schema::dropIfExists('warehouses');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');
    }
};
