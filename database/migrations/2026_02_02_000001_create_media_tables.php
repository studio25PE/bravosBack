<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('uploaded_by')->nullable();
            $table->string('name'); // Original filename
            $table->string('file_name'); // Stored filename
            $table->string('mime_type');
            $table->string('disk')->default('public');
            $table->string('path'); // Full path in storage
            $table->unsignedBigInteger('size'); // Size in bytes
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt_text')->nullable();
            $table->string('collection')->default('default'); // products, avatars, documents, etc.
            $table->json('custom_properties')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('uploaded_by')->references('id')->on('users')->onDelete('set null');
            $table->index(['company_id', 'collection']);
            $table->index(['company_id', 'created_at']);
        });

        // Pivot table for products and media (many-to-many)
        Schema::create('media_product', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('media_id');
            $table->uuid('product_id');
            $table->unsignedInteger('order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->foreign('media_id')->references('id')->on('media')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->unique(['media_id', 'product_id']);
            $table->index(['product_id', 'order']);
        });

        // Add storage_limit_mb to plans table
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedInteger('storage_limit_mb')->default(100)->after('max_invoices_monthly');
        });

        // Track company storage usage
        Schema::create('company_storage', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id')->unique();
            $table->unsignedBigInteger('used_bytes')->default(0);
            $table->unsignedBigInteger('file_count')->default(0);
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_storage');
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('storage_limit_mb');
        });
        Schema::dropIfExists('media_product');
        Schema::dropIfExists('media');
    }
};
