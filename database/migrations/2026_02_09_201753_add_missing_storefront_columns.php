<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('virtual_stores', function (Blueprint $table) {
            if (!Schema::hasColumn('virtual_stores', 'custom_domain')) {
                $table->string('custom_domain')->nullable()->after('slug');
            }
            if (!Schema::hasColumn('virtual_stores', 'subdomain')) {
                $table->string('subdomain')->nullable()->after('slug');
            }
            if (!Schema::hasColumn('virtual_stores', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('description');
            }
            if (!Schema::hasColumn('virtual_stores', 'maintenance_mode')) {
                $table->boolean('maintenance_mode')->default(false)->after('is_active');
            }
            if (!Schema::hasColumn('virtual_stores', 'theme_config')) {
                $table->json('theme_config')->nullable();
            }
            if (!Schema::hasColumn('virtual_stores', 'shipping_config')) {
                $table->json('shipping_config')->nullable();
            }
            if (!Schema::hasColumn('virtual_stores', 'social_links')) {
                $table->json('social_links')->nullable();
            }
            if (!Schema::hasColumn('virtual_stores', 'seo_config')) {
                $table->json('seo_config')->nullable();
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'is_visible_in_store')) {
                $table->boolean('is_visible_in_store')->default(true);
            }
            if (!Schema::hasColumn('products', 'is_featured')) {
                $table->boolean('is_featured')->default(false);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('virtual_stores', function (Blueprint $table) {
            $table->dropColumn([
                'custom_domain',
                'subdomain',
                'is_active',
                'maintenance_mode',
                'theme_config',
                'shipping_config',
                'social_links',
                'seo_config'
            ]);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['is_visible_in_store', 'is_featured']);
        });
    }
};
