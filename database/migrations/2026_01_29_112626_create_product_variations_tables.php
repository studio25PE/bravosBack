<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Attributes table - defines attribute types like "Color", "Talla", "Material"
        Schema::create('attributes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->string('name'); // e.g., "Color", "Talla"
            $table->string('slug'); // e.g., "color", "talla"
            $table->enum('type', ['text', 'color', 'number'])->default('text');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->unique(['company_id', 'slug']);
        });

        // Attribute values - the actual options for each attribute
        Schema::create('attribute_values', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('attribute_id');
            $table->string('value'); // e.g., "Rojo", "XL", "Algodón"
            $table->string('color_code', 10)->nullable(); // Hex code for color type (e.g., #FF0000)
            $table->string('image')->nullable(); // Optional image for value
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('attribute_id')->references('id')->on('attributes')->onDelete('cascade');
            $table->unique(['attribute_id', 'value']);
        });

        // Category-Attribute pivot - which attributes apply to which categories
        Schema::create('category_attributes', function (Blueprint $table) {
            $table->uuid('category_id');
            $table->uuid('attribute_id');
            $table->boolean('is_required')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
            $table->foreign('attribute_id')->references('id')->on('attributes')->onDelete('cascade');
            $table->primary(['category_id', 'attribute_id']);
        });

        // Product variants - individual SKUs with specific attribute combinations
        Schema::create('product_variants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('product_id');
            $table->string('sku', 50);
            $table->string('barcode', 50)->nullable();
            $table->decimal('price', 12, 4)->nullable(); // Override price (null = use parent)
            $table->decimal('cost', 12, 4)->nullable(); // Override cost
            $table->decimal('stock', 12, 4)->default(0);
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->unique(['product_id', 'sku']);
        });

        // Variant-AttributeValue pivot - which attribute values define each variant
        Schema::create('variant_attribute_values', function (Blueprint $table) {
            $table->uuid('variant_id');
            $table->uuid('attribute_value_id');

            $table->foreign('variant_id')->references('id')->on('product_variants')->onDelete('cascade');
            $table->foreign('attribute_value_id')->references('id')->on('attribute_values')->onDelete('cascade');
            $table->primary(['variant_id', 'attribute_value_id']);
        });

        // Add has_variants column to products table
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('has_variants')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('has_variants');
        });
        Schema::dropIfExists('variant_attribute_values');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('category_attributes');
        Schema::dropIfExists('attribute_values');
        Schema::dropIfExists('attributes');
    }
};
